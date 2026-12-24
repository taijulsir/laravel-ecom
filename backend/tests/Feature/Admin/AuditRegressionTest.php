<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\TestCase;

class AuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_id_shaped_role_name_cannot_grant_another_role(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $superAdminId = RoleModel::findByName(Role::SuperAdmin->value, 'web')->id;
        $name = str_pad((string) $superAdminId, 26, '0', STR_PAD_LEFT);

        $delegate = User::factory()->create()->givePermissionTo(Permission::AdminAccess->value, Permission::RolesAssign->value)->refresh();
        $target = User::factory()->create();
        RoleModel::create(['name' => $name, 'guard_name' => 'web']);

        $this->actingAs($delegate)->putJson("/api/v1/admin/users/{$target->id}/roles", ['roles' => [$name]])->assertOk();

        $this->assertSame([$name], $target->fresh()->getRoleNames()->all());
    }

    public function test_reseeding_keeps_role_permissions_edited_by_an_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $role = RoleModel::findByName(Role::OrderManager->value, 'web');
        $role->revokePermissionTo(Permission::ReportsDownload->value);

        $this->seed(RolePermissionSeeder::class);

        $this->assertFalse($role->fresh()->hasPermissionTo(Permission::ReportsDownload->value));
    }

    public function test_a_stale_stock_edit_is_rejected(): void
    {
        $admin = $this->staff(Role::SuperAdmin);
        $product = Product::factory()->create(['stock' => 7]);

        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/products/{$product->id}", ['stock' => 15, 'expected_stock' => 10])
            ->assertConflict();

        $this->assertSame(7, $product->fresh()->stock);
    }
}
