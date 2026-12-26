<?php

namespace App\Console\Commands;

use App\Services\IntegrationSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class CheckInstallation extends Command
{
    protected $signature = 'consultease:check';
    protected $description = 'Check local runtime and database readiness without changing data';

    public function handle(): int
    {
        try {
            $this->laravel->make('encrypter');
        } catch (\Throwable $e) {
            $this->error('Check APP_KEY and the cipher. Preserve the original key for an existing installation.');
            return 1;
        }

        $directories = ['compiled views' => config('view.compiled')];
        if (config('session.driver') === 'file') {
            $directories['sessions'] = config('session.files');
        }
        if (config('cache.default') === 'file') {
            $directories['cache'] = config('cache.stores.file.path');
        }
        foreach ($directories as $name => $path) {
            if (!$path || !is_dir($path) || !is_writable($path)) {
                $this->error("Check the directory for $name. It must exist and be writable.");
                return 1;
            }
        }

        try {
            $migrator = $this->laravel->make('migrator');
            $files = $migrator->getMigrationFiles(database_path('migrations'));
            $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];
            $pending = array_diff(array_keys($files), $ran);
            if ($pending) {
                $this->error(count($pending).' database migrations pending. Review php artisan migrate:status and the setup steps in README.md.');
                return 1;
            }

            // Also catch partial imports with an up-to-date migration history.
            $required = [
                'webuser' => ['email', 'usertype', 'suspended', 'session_version', 'google_id', 'google_2fa_enabled'],
                'student' => ['sid', 'semail', 'spassword', 'course_id'],
                'faculty' => ['facid', 'facemail', 'facpassword', 'subject'],
                'admin' => ['aemail', 'apassword'],
                'college_settings' => ['setting', 'enabled'],
                'schedule' => ['scheduleid', 'facid', 'scheduledate', 'scheduletime'],
                'appointment' => ['appoid', 'pid', 'scheduleid', 'status', 'proposed_schedule'],
                'web_notifications' => ['id', 'user_id', 'user_type', 'is_read'],
                'notification_delivery' => ['notification_id', 'event_key', 'state'],
            ];
            foreach ($required as $table => $columns) {
                if (!Schema::hasColumns($table, $columns)) {
                    $this->error("Incomplete $table schema. Check the database against the migrations.");
                    return 1;
                }
            }
        } catch (\Throwable $e) {
            // Driver errors can include the connection details.
            $this->error('Cannot inspect the database. Check the PDO driver, database location and connection settings.');
            return 1;
        }

        if (config('app.notifications_bundle') && !is_file(public_path('build/notifications.js'))) {
            $this->warn('Using the Blade notification drawer. Run npm --prefix frontend run build for the React drawer.');
        }
        if (!is_dir(public_path('storage'))) {
            $this->warn('Public profile storage is missing. Check php artisan storage:link.');
        }
        if (!IntegrationSettings::googleConfigured()) {
            $this->warn('Google verification is unavailable. Accounts requiring it cannot sign in.');
        }
        if (!IntegrationSettings::emailConfigured()) {
            $this->warn('EmailJS is unavailable. In-app alerts work and email stays queued.');
        }

        $this->info('ConsultEase runtime and database checks passed.');
        return 0;
    }
}
