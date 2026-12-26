<?php

namespace App\Services;

use App\Models\Admin\Admin;
use App\Models\Faculty\Faculty;
use App\Models\Student\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;

final class RoleSession
{
    private const PROFILES = [
        's' => [Student::class, 'semail', 'spassword'],
        'f' => [Faculty::class, 'facemail', 'facpassword'],
        'a' => [Admin::class, 'aemail', 'apassword'],
    ];

    /** Resolve the role and exactly one profile in the same query. */
    public static function find(string $email, string $role, bool $lock = false): ?Model
    {
        // The legacy notification client also uses d for faculty.
        $role = $role === 'd' ? 'f' : $role;
        if (!isset(self::PROFILES[$role])) {
            return null;
        }

        [$class, $column] = self::PROFILES[$role];
        $query = $class::query()->join('webuser', $column, '=', 'webuser.email')
            ->where('webuser.suspended', false)->where('webuser.email', $email)->where('webuser.usertype', $role)
            ->select((new $class)->getTable().'.*', 'webuser.email as account_email',
                'webuser.session_version', 'webuser.google_id', 'webuser.google_2fa_enabled');
        if ($lock) {
            $query->lockForUpdate();
        }
        $matches = $query->limit(2)->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    public static function passwordField(string $role): string
    {
        return self::PROFILES[$role === 'd' ? 'f' : $role][2];
    }

    // Never store a password or its database hash in session data.
    private static function stamp(Model $profile, string $role): string
    {
        return hash_hmac('sha256', serialize([
            $role, $profile->getKey(), $profile->account_email, (int) $profile->session_version,
            $profile->{self::passwordField($role)}, $profile->google_id, (bool) $profile->google_2fa_enabled,
        ]), config('app.key'));
    }

    public static function start(Model $profile, string $role, bool $pending = false): void
    {
        Session::invalidate();
        Session::regenerateToken();
        Session::put([
            $pending ? '2fa_pending_email' : 'user' => $profile->account_email,
            $pending ? '2fa_pending_usertype' : 'usertype' => $role,
            'profile_stamp' => self::stamp($profile, $role),
        ]);
    }

    public static function current(bool $pending = false, bool $lock = false): ?Model
    {
        $email = Session::get($pending ? '2fa_pending_email' : 'user');
        $role = Session::get($pending ? '2fa_pending_usertype' : 'usertype');
        $stamp = Session::get('profile_stamp');
        if (!is_string($email) || !is_string($role) || !is_string($stamp)) {
            return null;
        }
        $profile = self::find($email, $role, $lock);

        return $profile && hash_equals(self::stamp($profile, $role), $stamp) ? $profile : null;
    }
}
