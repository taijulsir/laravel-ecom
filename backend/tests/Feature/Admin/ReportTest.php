<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Jobs\GenerateReport;
use App\Models\Order;
use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ReportTest extends AdminTestCase
{
    public function test_a_report_is_queued_generated_with_neutralised_cells_and_downloaded(): void
    {
        Storage::fake('local');
        $manager = $this->staff(Role::OrderManager);
        User::factory()->create(['name' => '=HYPERLINK("http://evil")', 'phone' => '@cmd', 'email' => 'x@example.com']);

        Queue::fake();
        $id = $this->actingAs($manager)->postJson('/api/v1/admin/reports', ['type' => 'customers'])
            ->assertAccepted()->assertJsonPath('data.status', 'pending')->json('data.id');
        Queue::assertPushed(GenerateReport::class, fn (GenerateReport $job) => $job->reportId === $id);

        $this->actingAs($manager)->getJson("/api/v1/admin/reports/{$id}/download")->assertConflict();

        (new GenerateReport($id))->handle();

        $this->actingAs($manager)->getJson('/api/v1/admin/reports')
            ->assertJsonPath('data.0.status', 'completed')->assertJsonPath('data.0.row_count', 1);
        $content = $this->actingAs($manager)->get("/api/v1/admin/reports/{$id}/download")->assertOk()->streamedContent();

        $this->assertStringContainsString("\"'=HYPERLINK", $content);
        $this->assertStringContainsString("'@cmd", $content);
    }

    public function test_order_reports_respect_the_date_range(): void
    {
        Storage::fake('local');
        $manager = $this->staff(Role::OrderManager);
        $inside = Order::factory()->create(['created_at' => '2026-03-31 23:00:00']);
        $outside = Order::factory()->create(['created_at' => '2026-04-01 00:00:00']);

        $this->actingAs($manager)->postJson('/api/v1/admin/reports', ['type' => 'orders', 'from' => '2026-04-01', 'to' => '2026-03-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->actingAs($manager)->postJson('/api/v1/admin/reports', ['type' => 'orders', 'from' => '2026-03-31', 'to' => '2026-03-31'])
            ->assertAccepted();

        $content = (string) Storage::disk('local')->get(ReportExport::query()->sole()->path);
        $this->assertStringContainsString($inside->number, $content);
        $this->assertStringNotContainsString($outside->number, $content);
    }

    public function test_reports_are_private_to_their_owner_and_super_admins(): void
    {
        Storage::fake('local');
        $manager = $this->staff(Role::OrderManager);
        $this->actingAs($manager)->postJson('/api/v1/admin/reports', ['type' => 'orders'])->assertAccepted();
        $url = '/api/v1/admin/reports/'.ReportExport::query()->sole()->id.'/download';

        $peer = $this->userWith(Permission::ReportsView, Permission::ReportsDownload, Permission::OrdersView);
        $this->actingAs($peer)->getJson('/api/v1/admin/reports')->assertJsonCount(0, 'data');
        $this->actingAs($peer)->getJson($url)->assertForbidden();

        $admin = $this->staff(Role::SuperAdmin);
        $this->actingAs($admin)->getJson('/api/v1/admin/reports')->assertJsonCount(1, 'data');
        $this->actingAs($admin)->get($url)->assertOk();

        $manager->syncRoles([]);
        $manager->givePermissionTo(Permission::AdminAccess->value, Permission::ReportsDownload->value);
        $this->actingAs($manager->refresh())->getJson($url)->assertForbidden();
    }

    public function test_generating_a_report_requires_view_access_to_its_data(): void
    {
        $user = $this->userWith(Permission::ReportsGenerate, Permission::OrdersView);

        $this->actingAs($user)->postJson('/api/v1/admin/reports', ['type' => 'customers'])->assertForbidden();
        $this->assertDatabaseCount('report_exports', 0);
    }

    public function test_a_failed_job_marks_the_report_failed(): void
    {
        $report = new ReportExport(['type' => 'orders']);
        $report->user()->associate(User::factory()->create());
        $report->save();

        (new GenerateReport($report->id))->failed(new RuntimeException('disk full'));

        $this->assertSame(ReportStatus::Failed, $report->fresh()?->status);
    }
}
