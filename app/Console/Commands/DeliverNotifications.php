<?php

namespace App\Console\Commands;

use App\Models\Auth\WebNotification;
use App\Services\RoleSession;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class DeliverNotifications extends Command
{
    protected $signature = 'notifications:deliver';
    protected $description = 'Deliver committed ConsultEase alerts through EmailJS';

    public function handle()
    {
        $config = config('services.emailjs');
        if (empty($config['user_id']) || empty($config['service_id']) || empty($config['template_id'])) {
            $this->warn('EmailJS is not configured. Alerts remain queued.');
            return 0;
        }
        $ids = DB::table('notification_delivery')->where('state', 'queued')
            ->orderBy('notification_id')->limit(40)->pluck('notification_id');
        $attempted = false;
        foreach ($ids as $id) {
            $row = DB::table('notification_delivery')->where('notification_id', $id);
            if (!(clone $row)->where('state', 'queued')->update(['state' => 'sending', 'updated_at' => now()])) {
                continue;
            }
            $notice = WebNotification::find($id);
            $recipient = null;
            if ($notice && !str_starts_with($notice->user_id, 'retired:')) {
                $key = $row->value('event_key');
                $role = $notice->user_type;
                $target = substr($key, strrpos($key, '.') + 1);
                $email = match ($role) {
                    'student' => DB::table('student')->where('sid', $target)->value('semail'),
                    'faculty' => DB::table('faculty')->where('facid', $target)->value('facemail'),
                    'admin' => DB::table('admin')->pluck('aemail')->first(fn ($v) => hash('sha256', $v) === $target),
                };
                if ($email && WebNotification::ownerKey($email) === $notice->user_id && RoleSession::find($email, $role[0])) {
                    $recipient = $email;
                }
            }
            $state = 'skipped';
            if ($recipient) {
                if ($attempted) {
                    sleep(1);
                }
                $attempted = true;
                try {
                    $response = Http::timeout(8)->withoutRedirecting()->post('https://api.emailjs.com/api/v1.0/email/send',
                        array_filter($config) + ['template_params' => [
                            'to_email' => $recipient,
                            'subject' => str_starts_with($notice->title, 'Appointment') ? $notice->title : 'ConsultEase update',
                            'message' => 'Sign in to ConsultEase to review your notifications.',
                        ]]);
                    $state = $response->successful() ? 'sent' : 'failed';
                } catch (\Throwable $exception) {
                    // Ambiguous provider responses need reconciliation before retrying.
                    $state = 'failed';
                }
            }
            $row->update(['state' => $state, 'updated_at' => now()]);
        }

        return 0;
    }
}
