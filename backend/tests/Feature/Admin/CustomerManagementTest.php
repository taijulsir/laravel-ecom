<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Order;
use App\Models\User;

class CustomerManagementTest extends AdminTestCase
{
    public function test_staff_accounts_are_invisible_and_untouchable_through_customer_endpoints(): void
    {
        $actor = $this->userWith(Permission::CustomersView, Permission::CustomersUpdate, Permission::CustomersDeactivate);
        $admin = $this->staff(Role::SuperAdmin);
        $customer = User::factory()->create();
        Order::factory()->for($customer)->create();

        $this->actingAs($actor)->getJson('/api/v1/admin/customers')
            ->assertOk()->assertJsonPath('meta.total', 2)->assertJsonMissing(['email' => $admin->email]);
        $this->actingAs($actor)->getJson("/api/v1/admin/customers/{$customer->id}")
            ->assertJsonPath('data.orders_count', 1)->assertJsonCount(1, 'data.recent_orders');
        $this->actingAs($actor)->getJson("/api/v1/admin/customers/{$admin->id}")->assertNotFound();
        $this->actingAs($actor)->patchJson("/api/v1/admin/customers/{$admin->id}", ['name' => 'Owned'])->assertNotFound();
        $this->actingAs($actor)->patchJson("/api/v1/admin/customers/{$admin->id}/status", ['is_active' => false])->assertNotFound();
        $this->assertTrue($admin->fresh()?->is_active);
    }

    public function test_updates_ignore_protected_attributes_and_deactivation_is_audited(): void
    {
        $actor = $this->userWith(Permission::CustomersUpdate, Permission::CustomersDeactivate);
        $customer = User::factory()->create();

        $this->actingAs($actor)->patchJson("/api/v1/admin/customers/{$customer->id}", [
            'name' => 'New Name', 'email' => 'taken@example.com', 'is_active' => false, 'password' => 'another-pass1',
        ])->assertOk();

        $fresh = $customer->fresh();
        $this->assertSame(['New Name', $customer->email, true, $customer->password], [$fresh?->name, $fresh?->email, $fresh?->is_active, $fresh?->password]);

        $this->actingAs($actor)->patchJson("/api/v1/admin/customers/{$customer->id}/status", ['is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.status_updated', 'subject_id' => $customer->id]);
    }
}
