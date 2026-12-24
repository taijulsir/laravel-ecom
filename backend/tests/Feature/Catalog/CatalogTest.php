<?php

namespace Tests\Feature\Catalog;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_products_in_active_categories_are_public(): void
    {
        $visible = Product::factory()->create();
        $draft = Product::factory()->draft()->create();
        $hidden = Product::factory()->for(Category::factory()->state(['is_active' => false]))->create();

        $this->getJson('/api/v1/products')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id)->assertJsonPath('meta.per_page', 12)
            ->assertJsonMissingPath('data.0.low_stock_threshold');
        $this->getJson("/api/v1/products/{$visible->slug}")->assertOk()->assertJsonPath('data.sku', $visible->sku);
        $this->getJson("/api/v1/products/{$draft->slug}")->assertNotFound();
        $this->getJson("/api/v1/products/{$hidden->slug}")->assertNotFound();
        $this->getJson('/api/v1/categories')->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => $draft->category_id, 'products_count' => 0]);
    }

    public function test_filters_and_sorting(): void
    {
        $books = Category::factory()->create(['slug' => 'books']);
        $cheap = Product::factory()->for($books)->create(['price_cents' => 100, 'name' => 'Zebra', 'stock' => 0]);
        $mid = Product::factory()->for($books)->create(['price_cents' => 500, 'name' => 'Apple']);
        $dear = Product::factory()->create(['price_cents' => 900, 'name' => 'Mango']);

        $this->assertSame([$cheap->id, $mid->id, $dear->id], $this->productIds('sort=price_asc'));
        $this->assertSame([$dear->id, $mid->id, $cheap->id], $this->productIds('sort=price_desc'));
        $this->assertSame([$mid->id, $dear->id, $cheap->id], $this->productIds('sort=name'));
        $this->assertSame([$mid->id, $cheap->id], $this->productIds('category=books&sort=name'));
        $this->assertSame([$mid->id], $this->productIds('min_price_cents=200&max_price_cents=500'));
        $this->assertSame([$mid->id], $this->productIds('category=books&in_stock=1'));
    }

    public function test_parameters_are_allowlisted_and_bounded(): void
    {
        $this->getJson('/api/v1/products?per_page=49&sort=stock&min_price_cents=10&max_price_cents=5&page=0&q='.str_repeat('a', 101))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'sort', 'max_price_cents', 'page', 'q']);
        $this->getJson('/api/v1/products?q[]=x')->assertUnprocessable();

        $links = $this->getJson('/api/v1/products?per_page=1&injected=abc')->assertOk()->json('links.first');
        $this->assertStringNotContainsString('injected', (string) $links);
    }

    public function test_cached_responses_are_invalidated_by_admin_changes(): void
    {
        $admin = $this->staff(Role::SuperAdmin);
        $product = Product::factory()->create(['price_cents' => 1000]);
        $this->getJson('/api/v1/products')->assertJsonPath('data.0.price_cents', 1000);
        $this->getJson("/api/v1/products/{$product->slug}")->assertJsonPath('data.price_cents', 1000);

        Product::query()->whereKey($product->id)->update(['price_cents' => 1]);
        $this->getJson('/api/v1/products')->assertJsonPath('data.0.price_cents', 1000);

        $this->actingAs($admin)->patchJson("/api/v1/admin/products/{$product->id}", ['price_cents' => 2000])->assertOk();
        $this->getJson('/api/v1/products')->assertJsonPath('data.0.price_cents', 2000);
        $this->getJson("/api/v1/products/{$product->slug}")->assertJsonPath('data.price_cents', 2000);

        $this->actingAs($admin)->deleteJson("/api/v1/admin/products/{$product->id}")->assertNoContent();
        $this->getJson('/api/v1/products')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/products/{$product->slug}")->assertNotFound();
    }

    public function test_listing_query_count_does_not_grow_with_the_number_of_products(): void
    {
        Product::factory()->create();
        $single = $this->countQueries('/api/v1/products?per_page=48');
        Product::factory()->count(5)->create();

        $this->assertSame($single, $this->countQueries('/api/v1/products?per_page=47'));
        $this->assertLessThanOrEqual(4, $single);
    }

    private function productIds(string $query): array
    {
        return $this->getJson("/api/v1/products?{$query}")->assertOk()->json('data.*.id');
    }

    private function countQueries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
