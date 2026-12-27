<?php

namespace App\Services;

use App\Models\Admin\Admin;
use Illuminate\Support\Facades\DB;

final class College
{
    public const OPTIONS = [
        'messaging' => 'Student and faculty messages',
        'faculty_subjects' => 'Faculty may edit their subjects',
        'faculty_signup' => 'Public faculty registration',
        'student_signup' => 'Public student registration',
    ];

    public static function dean(bool $lock = false): ?Admin
    {
        $email = config('college.dean');
        if (!$email) {
            $admins = DB::table('admin')->limit(2)->pluck('aemail');
            $email = $admins->count() === 1 ? $admins->first() : null;
        }

        return $email ? RoleSession::find($email, 'a', $lock) : null;
    }

    public static function supportEnabled(): bool
    {
        $mode = config('college.support');
        if ($mode !== 'managed') {
            return filter_var($mode, FILTER_VALIDATE_BOOLEAN);
        }

        // Share the decision across the controller, layout and cards for this request only.
        $attributes = request()->attributes;
        if (!$attributes->has('support_enabled')) {
            $attributes->set('support_enabled', (bool) DB::table('college_settings')
                ->where('setting', 'support')->value('enabled'));
        }

        return $attributes->get('support_enabled');
    }

    public static function enabled(string $feature): bool
    {
        if ($feature === 'messaging' && !self::supportEnabled()) {
            return false;
        }

        return (bool) (DB::table('college_settings')->where('setting', $feature)->value('enabled') ?? true);
    }
}
