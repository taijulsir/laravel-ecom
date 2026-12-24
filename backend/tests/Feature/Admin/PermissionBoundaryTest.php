<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReportExport;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;

class PermissionBoundaryTest extends AdminTestCase
{
    public static function endpoints(): array
    {
        return [
            ['get', 'dashboard', Permission::DashboardView],
            ['get', 'categories', Permission::CategoriesView],
            ['post', 'categories', Permission::CategoriesCreate],
            ['patch', 'categories/{category}', Permission::CategoriesUpdate],
            ['delete', 'categories/{category}', Permission::CategoriesDelete],
            ['get', 'products', Permission::ProductsView],
            ['get', 'products/{product}', Permission::ProductsView],
            ['post', 'products', Permission::ProductsCreate],
            ['patch', 'products/{product}', Permission::ProductsUpdate],
            ['delete', 'products/{product}', Permission::ProductsDelete],
            ['post', 'products/{product}/images', Permission::ProductImagesManage],
            ['get', 'customers', Permission::CustomersView],
            ['get', 'customers/{customer}', Permission::CustomersView],
            ['patch', 'customers/{customer}', Permission::CustomersUpdate],
            ['patch', 'customers/{customer}/status', Permission::CustomersDeactivate, ['is_active' => false]],
            ['get', 'orders', Permission::OrdersView],
            ['get', 'orders/{order}', Permission::OrdersView],
            ['get', 'orders/{order}/invoice', Permission::OrdersView],
            ['patch', 'orders/{order}/status', Permission::OrdersUpdateStatus, ['status' => 'confirmed']],
            ['patch', 'orders/{order}/status', Permission::OrdersCancel, ['status' => 'cancelled']],
            ['get', 'permissions', Permission::RolesView],
            ['get', 'roles', Permission::RolesView],
            ['post', 'roles', Permission::RolesManage],
            ['patch', 'roles/{role}', Permission::RolesManage],
            ['delete', 'roles/{role}', Permission::RolesManage],
            ['get', 'users', Permission::RolesAssign],
            ['put', 'users/{customer}/roles', Permission::RolesAssign, ['roles' => []]],
            ['get', 'reports', Permission::ReportsView],
            ['post', 'reports', Permission::ReportsGenerate],
            ['get', 'reports/{report}/download', Permission::ReportsDownload],
            ['get', 'audit-logs', Permission::AuditLogsView],
        ];
    }

    #[DataProvider('endpoints')]
    public function test_each_endpoint_requires_its_own_permission(string $method, string $path, Permission $permission, array $body = []): void
    {
        $url = '/api/v1/admin/'.strtr($path, $this->identifiers());
        $others = [];

        foreach (Permission::cases() as $case) {
            if ($case !== $permission && $case !== Permission::AdminAccess) {
                $others[] = $case;
            }
        }

        $this->actingAs($this->userWith(...$others))->json($method, $url, $body)->assertForbidden();

        // Downloading also needs ownership of the report and access to its data.
        $allowed = $this->userWith($permission);

        if ($permission === Permission::ReportsDownload) {
            $allowed->givePermissionTo(Permission::OrdersView->value);
        }

        ReportExport::query()->update(['user_id' => $allowed->id]);

        $status = $this->actingAs($allowed)->json($method, $url, $body)->getStatusCode();

        $this->assertNotSame(403, $status);
        $this->assertLessThan(500, $status);
    }

    public function test_guests_and_customers_cannot_reach_the_admin_api(): void
    {
        $this->getJson('/api/v1/admin/products')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/v1/admin/products')->assertForbidden();
    }

    public function test_deactivated_staff_cannot_reach_the_admin_api(): void
    {
        $staff = $this->userWith(Permission::ProductsView);
        $staff->forceFill(['is_active' => false])->save();

        $this->actingAs($staff->refresh())->getJson('/api/v1/admin/products')->assertForbidden();
    }

    private function identifiers(): array
    {
        $report = new ReportExport(['type' => 'orders']);
        $report->user()->associate(User::factory()->create());
        $report->save();

        return [
            '{category}' => Category::factory()->create()->id,
            '{product}' => Product::factory()->create()->id,
            '{customer}' => User::factory()->create()->id,
            '{order}' => Order::factory()->create()->id,
            '{role}' => (int) Role::create(['name' => 'Empty', 'guard_name' => 'web'])->getKey(),
            '{report}' => $report->id,
        ];
    }
}
