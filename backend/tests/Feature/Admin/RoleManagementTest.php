<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Spatie\Permission\Models\Role as RoleModel;

class RoleManagementTest extends AdminTestCase
{
    public function test_an_actor_can_only_grant_permissions_they_hold(): void
    {
        $actor = $this->userWith(Permission::RolesView, Permission::RolesManage, Permission::ProductsView);

        $this->actingAs($actor)->postJson('/api/v1/admin/roles', ['name' => 'Sneaky', 'permissions' => ['products.update-price']])
            ->assertForbidden();
        $this->actingAs($actor)->postJson('/api/v1/admin/roles', ['name' => 'Bad', 'permissions' => ['root']])->assertUnprocessable();

        $id = $this->actingAs($actor)->postJson('/api/v1/admin/roles', ['name' => 'Viewer', 'permissions' => ['products.view']])
            ->assertCreated()->assertJsonPath('data.is_system', false)->json('data.id');

        $this->actingAs($actor)->patchJson("/api/v1/admin/roles/{$id}", ['permissions' => ['products.view', 'orders.cancel']])
            ->assertForbidden();
        $this->assertSame(['products.view'], RoleModel::findById($id, 'web')->permissions->pluck('name')->all());

        $this->actingAs($actor)->getJson('/api/v1/admin/roles')->assertOk()->assertJsonFragment(['name' => 'Viewer', 'users_count' => 0]);
        $this->actingAs($actor)->deleteJson("/api/v1/admin/roles/{$id}")->assertNoContent();
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.deleted', 'user_id' => $actor->id]);
    }

    public function test_stronger_held_and_system_roles_are_protected(): void
    {
        $admin = $this->staff(Role::SuperAdmin);
        $actor = $this->userWith(Permission::RolesManage, Permission::ProductsView);
        $strong = RoleModel::create(['name' => 'Strong', 'guard_name' => 'web'])->givePermissionTo('orders.cancel');
        $held = RoleModel::create(['name' => 'Held', 'guard_name' => 'web']);
        $actor->assignRole($held);

        $this->actingAs($actor)->patchJson("/api/v1/admin/roles/{$strong->getKey()}", ['permissions' => []])->assertForbidden();
        $this->actingAs($actor)->deleteJson("/api/v1/admin/roles/{$strong->getKey()}")->assertForbidden();
        $this->actingAs($actor)->patchJson("/api/v1/admin/roles/{$held->getKey()}", ['permissions' => ['products.view']])->assertForbidden();
        $this->actingAs($actor)->deleteJson("/api/v1/admin/roles/{$held->getKey()}")->assertForbidden();

        $other = $this->userWith(...Permission::cases());
        $superId = RoleModel::findByName(Role::SuperAdmin->value, 'web')->getKey();
        $supportId = RoleModel::findByName(Role::Support->value, 'web')->getKey();

        $this->actingAs($other)->patchJson("/api/v1/admin/roles/{$superId}", ['permissions' => []])->assertForbidden();
        $this->actingAs($other)->patchJson("/api/v1/admin/roles/{$supportId}", ['name' => 'Renamed'])->assertForbidden();
        $this->actingAs($other)->deleteJson("/api/v1/admin/roles/{$supportId}")->assertForbidden();
        $this->actingAs($admin)->deleteJson("/api/v1/admin/roles/{$superId}")->assertForbidden();
    }

    public function test_role_assignment_cannot_be_used_to_escalate(): void
    {
        $admin = $this->staff(Role::SuperAdmin);
        $actor = $this->userWith(Permission::RolesAssign, Permission::OrdersView, Permission::CustomersView);
        $target = User::factory()->create();

        $this->actingAs($actor)->putJson("/api/v1/admin/users/{$actor->id}/roles", ['roles' => [Role::Support->value]])->assertForbidden();
        $this->actingAs($actor)->putJson("/api/v1/admin/users/{$target->id}/roles", ['roles' => [Role::SuperAdmin->value]])->assertForbidden();
        $this->actingAs($actor)->putJson("/api/v1/admin/users/{$admin->id}/roles", ['roles' => []])->assertForbidden();
        $this->actingAs($actor)->putJson("/api/v1/admin/users/{$target->id}/roles", ['roles' => ['Nope']])->assertUnprocessable();
        $this->assertTrue($admin->fresh()?->hasRole(Role::SuperAdmin->value));

        $this->actingAs($actor)->putJson("/api/v1/admin/users/{$target->id}/roles", ['roles' => [Role::Support->value]])
            ->assertOk()->assertJsonPath('data.roles', [Role::Support->value]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.roles_updated', 'subject_id' => $target->id]);
    }
}
