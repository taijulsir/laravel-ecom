<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Product;

class CategoryManagementTest extends AdminTestCase
{
    public function test_categories_are_created_updated_and_audited_and_refresh_the_public_list(): void
    {
        $manager = $this->staff(Role::CatalogManager);
        $this->getJson('/api/v1/categories')->assertJsonCount(0, 'data');

        $id = $this->actingAs($manager)->postJson('/api/v1/admin/categories', ['name' => 'Garden Tools'])
            ->assertCreated()->assertJsonPath('data.slug', 'garden-tools')->assertJsonPath('data.is_active', true)->json('data.id');
        $this->getJson('/api/v1/categories')->assertJsonCount(1, 'data');

        $this->actingAs($manager)->postJson('/api/v1/admin/categories', ['name' => 'Garden Tools'])->assertUnprocessable();
        $this->actingAs($manager)->patchJson("/api/v1/admin/categories/{$id}", ['is_active' => false])->assertOk();
        $this->getJson('/api/v1/categories')->assertJsonCount(0, 'data');
        $this->actingAs($manager)->getJson('/api/v1/admin/categories?q=garden')->assertJsonCount(1, 'data');
        $this->actingAs($manager)->getJson('/api/v1/admin/categories?q=%25')->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('audit_logs', ['action' => 'category.updated', 'subject_id' => $id]);
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $manager = $this->staff(Role::CatalogManager);
        $product = Product::factory()->create();

        $this->actingAs($manager)->deleteJson("/api/v1/admin/categories/{$product->category_id}")
            ->assertConflict()->assertJsonPath('code', 'conflict');

        $product->delete();
        $this->actingAs($manager)->deleteJson("/api/v1/admin/categories/{$product->category_id}")->assertNoContent();
        $this->assertDatabaseEmpty('categories');
    }
}
