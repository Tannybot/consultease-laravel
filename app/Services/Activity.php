<?php

namespace App\Services;

use App\Models\Auth\WebNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class Activity
{
    public static function ref(Model $actor): string
    {
        return $actor->getTable() === 'admin'
            ? hash_hmac('sha256', $actor->getKey(), config('app.key'))
            : (string) $actor->getKey();
    }

    public static function audit(Model $actor, string $event, ?int $record = null): void
    {
        DB::table('audit_events')->insert([
            'actor' => $actor->getTable(), 'actor_ref' => self::ref($actor),
            'event' => $event, 'record_id' => $record, 'created_at' => now(),
        ]);
    }

    // Call within the transaction that changes the domain record. Only fixed labels
    // and opaque references belong here. Email content is separately allowlisted.
    public static function notify(string $role, $id, string $title, string $message, string $key): void
    {
        [$pk, $mail] = [
            'faculty' => ['facid', 'facemail'], 'student' => ['sid', 'semail'], 'admin' => ['aemail', 'aemail'],
        ][$role];
        $email = DB::table($role)->where($pk, $id)->lockForUpdate()->value($mail);
        if (!$email || !RoleSession::find($email, $role[0])) {
            return;
        }
        $key .= '.'.$role.'.'.($role === 'admin' ? hash('sha256', $email) : $id);
        if (DB::table('notification_delivery')->where('event_key', $key)->exists()) {
            return;
        }
        $notice = WebNotification::create([
            'user_type' => $role, 'user_id' => WebNotification::ownerKey($email),
            'title' => $title, 'message' => $message, 'is_read' => false,
        ]);
        DB::table('notification_delivery')->insert([
            'notification_id' => $notice->id, 'event_key' => $key, 'state' => 'queued', 'updated_at' => now(),
        ]);
    }
}
