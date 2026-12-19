<?php

namespace App\Services;

use App\Models\Auth\WebNotification;
use App\Models\Auth\WebUser;
use App\Models\Faculty\Faculty;
use App\Models\Student\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

final class Profiles
{
    public function subjectId(string $value): int
    {
        if (ctype_digit($value) && DB::table('subject')->where('id', (int) $value)->exists()) {
            return (int) $value;
        }

        return DB::table('subject')->where('sname', $value)->value('id')
            ?? DB::table('subject')->insertGetId(['sname' => $value]);
    }

    public function addFaculty(array $data): bool
    {
        return DB::transaction(function () use ($data) {
            if ($this->taken($data['email'])) {
                return false;
            }
            WebUser::insert(['email' => $data['email'], 'usertype' => 'f']);
            WebNotification::retire('faculty', $data['email']);
            Faculty::insert($this->fields('f', $data));

            return true;
        });
    }

    /** Only admin routes supply a faculty ID. Self-service always uses the verified session. */
    public function edit(array $data, ?int $facultyId = null): ?Model
    {
        $path = null;
        try {
            return DB::transaction(function () use ($data, $facultyId, &$path) {
                $profile = $facultyId === null
                    ? RoleSession::current(false, true)
                    : $this->facultyForAdmin($facultyId);
                abort_unless($profile instanceof Student || $profile instanceof Faculty, 403);
                $role = $profile instanceof Student ? 's' : 'f';
                $old = $profile->account_email;
                $email = $data['email'];
                if ($facultyId !== null && isset($data['oldemail']) && $data['oldemail'] !== $old) {
                    abort(409, 'This account has changed. Reopen the edit form.');
                }

                if ($old !== $email) {
                    if ($this->taken($email)) {
                        return null;
                    }
                    $updated = WebUser::whereKey($old)->where('usertype', $role)->update(['email' => $email]);
                    abort_unless($updated === 1, 409);
                    WebNotification::retire($profile->getTable(), $email);
                    WebNotification::inbox($profile)->toBase()->update(['user_id' => WebNotification::ownerKey($email)]);
                }
                $fields = $this->fields($role, $data);
                if (isset($data['profile_pic'])) {
                    $path = $data['profile_pic']->store('profile_pictures', 'public');
                    if (!$path) {
                        throw ValidationException::withMessages(['profile_pic' => 'Unable to save the profile picture.']);
                    }
                    $fields['profile_pic'] = $path;
                }
                $profile->newQuery()->whereKey($profile->getKey())->update($fields);
                $profile->forceFill($fields + ['account_email' => $email]);

                return $profile;
            });
        } catch (Throwable $e) {
            // Only the freshly generated path can be removed. Keep all prior uploads.
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }
    }

    private function fields(string $role, array $data): array
    {
        $hash = Hash::make($data['password']);
        if ($role === 's') {
            return [
                'semail' => $data['email'], 'sname' => $data['name'], 'spassword' => $hash,
                'stel' => $data['Tele'], 'saddress' => $data['address'],
            ];
        }

        return [
            'facemail' => $data['email'], 'facname' => $data['name'], 'facpassword' => $hash,
            'factel' => $data['Tele'], 'subject' => $this->subjectId($data['spec']),
        ];
    }

    private function taken(string $email): bool
    {
        return WebUser::whereKey($email)->exists()
            || Student::where('semail', $email)->exists()
            || Faculty::where('facemail', $email)->exists()
            || DB::table('admin')->where('aemail', $email)->exists();
    }

    private function facultyForAdmin(int $id): Faculty
    {
        $email = Faculty::whereKey($id)->lockForUpdate()->value('facemail');
        abort_unless($email, 404);
        $faculty = RoleSession::find($email, 'f', true);
        abort_unless($faculty && $faculty->facid === $id, 409);

        return $faculty;
    }

    public function delete(?int $facultyId = null): void
    {
        DB::transaction(function () use ($facultyId) {
            $profile = $facultyId === null
                ? RoleSession::current(false, true)
                : $this->facultyForAdmin($facultyId);
            abort_unless($profile instanceof Faculty || $profile instanceof Student, 403);

            // Preserve the existing distinction between administrative cleanup and self-deletion.
            if ($facultyId !== null) {
                $ids = DB::table('schedule')->where('facid', $facultyId)->orderBy('scheduleid')
                    ->lockForUpdate()->pluck('scheduleid');
                DB::table('appointment')->whereIntegerInRaw('scheduleid', $ids)->delete();
                DB::table('schedule')->whereIntegerInRaw('scheduleid', $ids)->delete();
                DB::table('faculty_availability')->where('facid', $facultyId)->delete();
            }

            WebNotification::retire($profile->getTable(), $profile->account_email);
            $profile->delete();
            WebUser::whereKey($profile->account_email)->where('usertype', $profile instanceof Student ? 's' : 'f')->delete();
        });
    }
}
