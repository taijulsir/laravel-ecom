<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    protected function userWith(Permission ...$permissions): User
    {
        return User::factory()->create()->givePermissionTo(array_column([Permission::AdminAccess, ...$permissions], 'value'));
    }
}
