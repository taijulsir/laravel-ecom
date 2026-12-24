<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Jobs\NotifyLowStock;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

class ProductManagementTest extends AdminTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public static function guardedFields(): array
    {
        return [
            'price' => [['price_cents' => 100], Permission::ProductsUpdatePrice],
            'stock' => [['stock' => 1], Permission::ProductsUpdateStock],
            'threshold' => [['low_stock_threshold' => 1], Permission::ProductsUpdateStock],
            'status' => [['status' => 'draft'], Permission::ProductsPublish],
            'name' => [['name' => 'Renamed'], Permission::ProductsUpdate],
        ];
    }

    #[DataProvider('guardedFields')]
    public function test_each_field_requires_its_own_permission(array $payload, Permission $permission): void
    {
        Queue::fake();
        $product = Product::factory()->create();
        $url = "/api/v1/admin/products/{$product->id}";
        $others = [];

        foreach ([Permission::ProductsUpdate, Permission::ProductsPublish, Permission::ProductsUpdatePrice, Permission::ProductsUpdateStock] as $case) {
            if ($case !== $permission) {
                $others[] = $case;
            }
        }

        $this->actingAs($this->userWith(...$others))->patchJson($url, $payload)->assertForbidden();
        $this->actingAs($this->userWith($permission))->patchJson($url, $payload)->assertOk();
    }

    public function test_one_forbidden_field_rejects_the_whole_request(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);

        $this->actingAs($this->userWith(Permission::ProductsUpdate))
            ->patchJson("/api/v1/admin/products/{$product->id}", ['name' => 'Renamed', 'price_cents' => 1])
            ->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => $product->name, 'price_cents' => 1000]);
    }

    public function test_catalog_manager_creates_drafts_but_cannot_price_them(): void
    {
        $manager = $this->staff(Role::CatalogManager);
        $payload = ['category_id' => Category::factory()->create()->id, 'name' => 'Desk Lamp', 'sku' => 'LAMP-1', 'description' => 'Bright.'];

        $this->actingAs($manager)->postJson('/api/v1/admin/products', [...$payload, 'price_cents' => 900])->assertForbidden();
        $this->actingAs($manager)->postJson('/api/v1/admin/products', [...$payload, 'status' => 'published'])
            ->assertUnprocessable()->assertJsonValidationErrors('price_cents');
        $this->actingAs($manager)->postJson('/api/v1/admin/products', [...$payload, 'slug' => 'forced', 'low_stock_notified_at' => now()])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'desk-lamp')
            ->assertJsonPath('data.price_cents', 0)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.low_stock_threshold', 5);

        $this->assertDatabaseHas('audit_logs', ['action' => 'product.created', 'user_id' => $manager->id]);
    }

    public function test_input_is_validated_and_slugs_stay_unique(): void
    {
        $admin = $this->staff(Role::SuperAdmin);
        $existing = Product::factory()->create(['name' => 'Lamp', 'slug' => 'lamp', 'sku' => 'A-1']);
        $payload = ['category_id' => $existing->category_id, 'name' => 'Lamp', 'sku' => 'A-2', 'description' => 'Second.'];

        $this->actingAs($admin)->postJson('/api/v1/admin/products', [...$payload, 'sku' => 'A-1', 'stock' => -1])
            ->assertUnprocessable()->assertJsonValidationErrors(['sku', 'stock']);
        $this->actingAs($admin)->postJson('/api/v1/admin/products', $payload)->assertCreated()->assertJsonPath('data.slug', 'lamp-2');
        $this->actingAs($admin)->patchJson("/api/v1/admin/products/{$existing->id}", ['price_cents' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('price_cents');
    }

    public function test_stock_changes_drive_the_low_stock_notification_state(): void
    {
        Queue::fake();
        $product = Product::factory()->create(['stock' => 50, 'low_stock_threshold' => 5]);
        $user = $this->userWith(Permission::ProductsUpdateStock);

        $this->actingAs($user)->patchJson("/api/v1/admin/products/{$product->id}", ['stock' => 5])->assertOk();
        Queue::assertPushed(NotifyLowStock::class, 1);

        $product->forceFill(['stock' => 5, 'low_stock_notified_at' => now()])->save();
        $this->actingAs($user)->patchJson("/api/v1/admin/products/{$product->id}", ['stock' => 6])->assertOk();

        $this->assertNull($product->fresh()?->low_stock_notified_at);
        Queue::assertPushed(NotifyLowStock::class, 1);
    }

    public function test_images_are_checked_by_content_and_removed_with_their_records(): void
    {
        Storage::fake('public');
        $user = $this->userWith(Permission::ProductImagesManage, Permission::ProductsDelete);
        $product = Product::factory()->create();
        $url = "/api/v1/admin/products/{$product->id}/images";

        $disguised = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($disguised, '<?php echo 1;');

        foreach ([
            new UploadedFile($disguised, 'shell.png', 'image/png', null, true),
            UploadedFile::fake()->createWithContent('shell.php', base64_decode(self::PNG)),
        ] as $hostile) {
            $this->actingAs($user)->postJson($url, ['image' => $hostile])->assertUnprocessable()->assertJsonValidationErrors('image');
        }

        $this->actingAs($user)->postJson($url, ['image' => UploadedFile::fake()->createWithContent('big.png', base64_decode(self::PNG).str_repeat('0', 2100 * 1024))])
            ->assertUnprocessable()->assertJsonValidationErrors('image');

        foreach (['../../first.png', 'second.png'] as $name) {
            $this->actingAs($user)->postJson($url, ['image' => UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG))])
                ->assertCreated();
        }

        [$first, $second] = $product->images()->get();
        $this->assertMatchesRegularExpression("#^products/{$product->id}/\w{40}\.png$#", $first->path);
        $this->assertSame([1, 2], [(int) $first->position, (int) $second->position]);

        $other = Product::factory()->create();
        $this->actingAs($user)->deleteJson("/api/v1/admin/products/{$other->id}/images/{$first->id}")->assertNotFound();

        $this->actingAs($user)->deleteJson("{$url}/{$first->id}")->assertNoContent();
        Storage::disk('public')->assertMissing($first->path);

        $this->actingAs($user)->deleteJson("/api/v1/admin/products/{$product->id}")->assertNoContent();
        Storage::disk('public')->assertMissing($second->path);
        $this->assertDatabaseEmpty('product_images');
    }

    public function test_listing_filters_by_status_and_category_with_bounded_pages(): void
    {
        $draft = Product::factory()->draft()->create();
        Product::factory()->count(2)->create();
        $user = $this->userWith(Permission::ProductsView);

        $this->actingAs($user)->getJson("/api/v1/admin/products?status=draft&category_id={$draft->category_id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $draft->id);
        $this->actingAs($user)->getJson('/api/v1/admin/products?per_page=101&sort=id&status=gone')
            ->assertUnprocessable()->assertJsonValidationErrors(['per_page', 'sort', 'status']);
    }
}
