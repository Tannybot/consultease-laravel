<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Concerns
{
    public const STATUS = ['submitted','in_progress','awaiting_student','referred','resolved','closed','reopened'];

    public static function visible(Model $actor)
    {
        $query = DB::table('concerns');
        return match ($actor->getTable()) {
            'student' => $query->where('sid', $actor->getKey()),
            'faculty' => $query->where('facid', $actor->getKey())->where('confidential', false)->whereNull('dean_ref'),
            'admin' => $query->where('dean_ref', Activity::ref($actor)),
        };
    }

    private static function dean()
    {
        $email = config('college.dean');
        if (!$email) {
            $admins = DB::table('admin')->limit(2)->pluck('aemail');
            $email = $admins->count() === 1 ? $admins->first() : null;
        }
        $dean = $email ? RoleSession::find($email, 'a', true) : null;
        if (!$dean) {
            throw ValidationException::withMessages(['channel' => 'The Dean channel is unavailable. Contact administration.']);
        }

        return $dean;
    }

    public static function actions(string $role, $case): array
    {
        if ($role === 'student') {
            $actions = match ($case->status) {
                'resolved' => ['close' => 'closed', 'reopen' => 'reopened'],
                'awaiting_student' => ['reply' => 'in_progress'],
                'submitted', 'in_progress', 'reopened', 'referred' => ['reply' => $case->status],
                default => [],
            };
            if (!$case->dean_ref && in_array($case->status, ['submitted', 'in_progress', 'awaiting_student'])) {
                $actions['escalate'] = 'referred';
            }
            return $actions;
        }

        $actions = match ($case->status) {
            'submitted', 'reopened' => ['start' => 'in_progress'],
            'referred' => ['start' => 'in_progress', 'resolve' => 'resolved'],
            'in_progress' => ['reply' => 'in_progress', 'ask' => 'awaiting_student', 'resolve' => 'resolved'],
            'awaiting_student' => ['resume' => 'in_progress'],
            default => [],
        };
        if ($role === 'faculty' && in_array($case->status, ['submitted', 'in_progress', 'awaiting_student'])) {
            $actions['refer'] = 'referred';
        }

        return $actions;
    }

    public static function submit(Model $student, array $data): int
    {
        return DB::transaction(function () use ($student, $data) {
            $private = $data['channel'] === 'dean';
            $dean = $private ? self::dean() : null;
            $facid = $private ? null : $data['facid'];
            if (!$private) {
                $email = DB::table('faculty')->where('facid', $facid)->lockForUpdate()->value('facemail');
                abort_unless($email && RoleSession::find($email, 'f'), 404);
            }
            $booking = $private ? null : ($data['appoid'] ?? null);
            if ($booking) {
                $owned = DB::table('appointment as a')->join('schedule as s', 's.scheduleid', '=', 'a.scheduleid')
                    ->where('pid', $student->sid)->where('facid', $facid)->where('appoid', $booking)->lockForUpdate()->first();
                abort_unless($owned, 404);
            }
            $id = DB::table('concerns')->insertGetId([
                'sid' => $student->sid, 'facid' => $facid, 'appoid' => $booking, 'confidential' => $private,
                'dean_ref' => $dean ? Activity::ref($dean) : null, 'category' => $data['category'],
                'status' => 'submitted', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($file = $data['attachment'] ?? null) {
                DB::table('concern_files')->insert([
                    'concern_id' => $id, 'mime' => $file->getMimeType(),
                    'payload' => Crypt::encryptString(base64_encode(file_get_contents($file->getRealPath()))),
                ]);
            }
            self::entry($student, DB::table('concerns')->find($id), 'submit', $data['body'], $dean);

            return $id;
        }, 3);
    }

    public static function update(Model $actor, array $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            $case = self::visible($actor)->lockForUpdate()->find($data['id']);
            abort_unless($case, 404);
            $action = $data['action'];
            $next = self::actions($actor->getTable(), $case)[$action] ?? null;
            abort_unless($next && $case->status === $data['status'], 409);
            $dean = null;
            if ($next === 'referred' && !$case->dean_ref) {
                $dean = self::dean();
                $case->dean_ref = Activity::ref($dean);
            } elseif ($case->dean_ref && $actor->getTable() === 'student') {
                $dean = self::dean();
                abort_unless(hash_equals($case->dean_ref, Activity::ref($dean)), 409);
            }
            $case->status = $next;
            DB::table('concerns')->where('id', $case->id)->update([
                'status' => $next, 'dean_ref' => $case->dean_ref, 'updated_at' => now(),
            ]);
            self::entry($actor, $case, $action, $data['body'], $dean);
        }, 3);
    }

    private static function entry(Model $actor, $case, string $action, string $body, $dean): void
    {
        $role = $actor->getTable();
        $id = DB::table('concern_updates')->insertGetId([
            'concern_id' => $case->id, 'actor' => $role, 'actor_ref' => Activity::ref($actor),
            'assigned_to' => $case->dean_ref ? 'admin' : 'faculty', 'assignee_ref' => $case->dean_ref ?: $case->facid,
            'action' => $action, 'status' => $case->status, 'body' => Crypt::encryptString($body), 'created_at' => now(),
        ]);
        Activity::audit($actor, 'concern.'.$action, $case->id);
        $targets = $role === 'student' ? [] : ['student' => $case->sid];
        if ($dean) {
            $targets['admin'] = $dean->aemail;
        } elseif ($role === 'student' && !$case->dean_ref) {
            $targets['faculty'] = $case->facid;
        }
        foreach ($targets as $type => $recipient) {
            Activity::notify($type, $recipient, 'Support update', 'Open your concern queue to view an update.', 'support.'.$id);
        }
    }
}
