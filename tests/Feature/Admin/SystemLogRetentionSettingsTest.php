<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SystemLogRetentionSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function migrateFreshUsing(): array
    {
        // The historical production-data import is PostgreSQL-only and must
        // not run in an isolated SQLite feature test.
        return [
            '--realpath' => true,
            '--path' => array_values(array_filter(glob(database_path('migrations/*.php')),
                fn ($path) => ! str_contains($path, 'seed_initial_production_data'))),
        ];
    }

    public function test_admin_settings_default_system_log_retention_to_thirty_days(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->get(route('admin.settings'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/Index')
                ->where('settings.system_log_retention_days', '30'));
    }
}
