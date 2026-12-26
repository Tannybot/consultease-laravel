<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\ConsultEaseTestCase;

class InstallationTest extends ConsultEaseTestCase
{
    public function test_readiness_accepts_a_current_installation(): void
    {
        config(['services.google.client_id' => false]);
        Http::fake();
        $this->artisan('consultease:check')
            ->expectsOutput('Google verification is unavailable. Accounts requiring it cannot sign in.')
            ->expectsOutput('EmailJS is unavailable. In-app alerts work and email stays queued.')
            ->assertExitCode(0);
        Http::assertNothingSent();
    }

    public function test_check_rejects_invalid_runtime_directories(): void
    {
        config(['session.driver' => 'file', 'session.files' => __FILE__]);
        $this->artisan('consultease:check')
            ->expectsOutput('Check the directory for sessions. It must exist and be writable.')
            ->assertExitCode(1);
    }

    public function test_missing_role_table_blocks_startup_despite_a_current_migration_history(): void
    {
        Schema::rename('admin', 'missing_admin');
        $this->artisan('consultease:check')
            ->expectsOutput('Incomplete admin schema. Check the database against the migrations.')
            ->assertExitCode(1);
    }

    public function test_check_reports_pending_migrations_without_running_them(): void
    {
        $last = DB::table('migrations')->max('id');
        DB::table('migrations')->where('id', '>', $last - 3)->delete();
        $before = DB::table('migrations')->count();

        $this->artisan('consultease:check')
            ->expectsOutput('3 database migrations pending. Review php artisan migrate:status and the setup steps in README.md.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('migrations', $before);
    }

    public function test_check_rejects_an_incomplete_import_even_when_history_is_current(): void
    {
        Schema::rename('college_settings', 'missing_settings');
        $this->artisan('consultease:check')->assertExitCode(1);
        $this->assertFalse(Schema::hasTable('college_settings'));
    }
}
