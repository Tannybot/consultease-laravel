<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class College
{
    public const OPTIONS = [
        'messaging' => 'Student and faculty messages',
        'faculty_subjects' => 'Faculty may edit their subjects',
        'faculty_signup' => 'Public faculty registration',
        'student_signup' => 'Public student registration',
    ];

    public static function enabled(string $feature): bool
    {
        if ($feature === 'messaging' && !config('college.support')) {
            return false;
        }

        return (bool) (DB::table('college_settings')->where('setting', $feature)->value('enabled') ?? true);
    }
}
