<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Auth\WebNotification;
use App\Models\Auth\WebUser;
use App\Services\IntegrationSettings;
use App\Services\Profiles;
use App\Services\RoleSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate([
            'useremail' => 'required|string|email|max:255',
            'userpassword' => 'required|string|not_regex:/\x00/',
        ]);
        $email = $data['useremail'];
        $role = WebUser::whereKey($email)->value('usertype');
        $profile = in_array($role, ['s', 'f', 'a'], true) ? RoleSession::find($email, $role) : null;
        $password = $data['userpassword'];
        $field = $profile ? RoleSession::passwordField($role) : null;
        $stored = $profile ? $profile->{$field} : null;

        // Never reactivate short plaintext administrator credentials.
        if (($role === 'a' && strlen((string) $stored) < 8) || !$this->verifyPassword($password, $stored)) {
            return back()->with('error', 'Wrong credentials: Invalid email or password');
        }

        if (!$this->passwordIsHashed($stored)) {
            $hash = $this->hashPassword($password);
            // Do not overwrite a concurrent password reset.
            $changed = $profile->newQuery()->whereKey($profile->getKey())->where($field, $stored)
                ->update([$field => $hash]);
            abort_unless($changed, 409);
            $profile->{$field} = $hash;
        }

        if ($profile->google_2fa_enabled && (!$profile->google_id || !IntegrationSettings::googleConfigured())) {
            return $this->logout()->with('error', 'Google verification is unavailable. Contact administration.');
        }
        RoleSession::start($profile, $role, (bool) $profile->google_2fa_enabled);

        return $profile->google_2fa_enabled
            ? redirect()->route('google.verify')
            : redirect('/'.$profile->getTable().'/dashboard');
    }

    public function showGoogleVerify()
    {
        return RoleSession::current(true) ? view('auth.google-verify') : $this->redirectToLogin();
    }

    public function redirectToGoogle()
    {
        // Linking starts only through the authenticated CSRF-protected settings form.
        return RoleSession::current(true) ? $this->beginGoogle('2fa') : $this->redirectToLogin();
    }

    public function enableGoogle2FA(Request $request)
    {
        $profile = $request->attributes->get('role_profile');
        if ($profile->google_2fa_enabled) {
            return redirect('/'.$profile->getTable().'/settings')->with('error', 'Google verification is already enabled.');
        }

        return $this->beginGoogle('link');
    }

    private function beginGoogle(string $purpose)
    {
        Session::forget('google_oauth_purpose');
        if (!IntegrationSettings::googleConfigured()) {
            return back()->with('error', 'Google authentication is unavailable. Contact administration.');
        }
        try {
            $redirect = Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
            Session::put('google_oauth_purpose', $purpose);

            return $redirect;
        } catch (\Exception $e) {
            return back()->with('error', 'Google authentication is unavailable. Please try again later.');
        }
    }

    public function handleGoogleCallback()
    {
        $purpose = Session::pull('google_oauth_purpose');
        if (!in_array($purpose, ['2fa', 'link'], true)) {
            return $this->redirectToLogin()->with('error', 'Session expired. Please login again.');
        }
        if (!IntegrationSettings::googleConfigured()) {
            $response = $purpose === '2fa' ? $this->logout() : $this->redirectToLogin();
            return $response->with('error', 'Google verification is unavailable. Contact administration.');
        }
        try {
            $googleId = Socialite::driver('google')->user()->getId();
        } catch (\Exception $e) {
            return $this->redirectToLogin()->with('error', 'Google authentication failed. Please try again.');
        }

        if ($purpose === '2fa') {
            $profile = RoleSession::current(true);
            if (!$profile || !$profile->google_2fa_enabled || !$profile->google_id || $profile->google_id !== $googleId) {
                return $this->logout()->with('error', 'Google account mismatch. Please use the linked Google account.');
            }
            RoleSession::start($profile, Session::get('2fa_pending_usertype'));

            return redirect('/'.$profile->getTable().'/dashboard');
        }

        if (!is_string($googleId) || $googleId === '' || strlen($googleId) > 255) {
            return $this->redirectToLogin()->with('error', 'Google authentication failed. Please try again.');
        }

        return $this->changeGoogleLink($googleId);
    }

    public function disableGoogle2FA()
    {
        return $this->changeGoogleLink(null);
    }

    private function changeGoogleLink(?string $googleId)
    {
        $role = Session::get('usertype');
        $settings = null;
        $profile = DB::transaction(function () use ($googleId, &$settings) {
            $profile = RoleSession::current(false, true);
            abort_unless($profile, 403);
            $settings = '/'.$profile->getTable().'/settings';
            if ($googleId !== null && ($profile->google_2fa_enabled ||
                WebUser::where('google_id', $googleId)->where('email', '<>', $profile->account_email)->exists())) {
                return null;
            }

            $profile->google_id = $googleId;
            $profile->google_2fa_enabled = $googleId !== null;
            WebUser::whereKey($profile->account_email)->update([
                'google_id' => $googleId, 'google_2fa_enabled' => $profile->google_2fa_enabled,
            ]);

            return $profile;
        });
        if (!$profile) {
            return redirect($settings)
                ->with('error', 'This Google account is already linked.');
        }
        RoleSession::start($profile, $role);

        return redirect($settings)
            ->with('success', $googleId ? 'Google 2FA has been enabled successfully!' : 'Google 2FA has been disabled.');
    }

    public function showSignup()
    {
        return view('auth.signup');
    }

    public function processSignupRole(Request $request)
    {
        $data = $request->validate([
            'role' => 'required|string|in:student,faculty',
            'newemail' => 'nullable|string|email|max:255',
        ]);

        $redirect = redirect()->route('signup.'.$data['role']);

        return isset($data['newemail']) ? $redirect->withInput(['newemail' => $data['newemail']]) : $redirect;
    }

    public function showStudentSignup()
    {
        if (!\App\Services\College::enabled('student_signup')) {
            return redirect()->route('login')->with('error', 'Student registration is closed. Contact the college for access.');
        }
        return view('auth.signup-student');
    }

    public function showFacultySignup()
    {
        if (!\App\Services\College::enabled('faculty_signup')) {
            return redirect()->route('login')->with('error', 'Faculty registration is closed. Contact the college for access.');
        }
        return view('auth.signup-faculty', ['subjects' => $this->subjectOptions()]);
    }

    public function registerStudent(Request $request)
    {
        return $this->register($request, 's');
    }

    public function registerFaculty(Request $request)
    {
        return $this->register($request, 'f');
    }

    private function register(Request $request, string $role)
    {
        abort_unless(\App\Services\College::enabled($role === 's' ? 'student_signup' : 'faculty_signup'), 403);
        $rules = $role === 's'
            ? ['address' => 'required|string|max:255', 'dob' => 'required|date_format:Y-m-d|before_or_equal:today']
            : ['subject' => 'required|string|max:255'];
        $data = $request->validate($rules + [
            'fname' => 'required|string|max:100',
            'lname' => 'required|string|max:100',
            'newemail' => 'bail|required|string|email|max:255|unique:webuser,email|unique:student,semail|unique:faculty,facemail|unique:admin,aemail',
            'tele' => 'required|regex:/^\d{11}$/',
            'newpassword' => $this->newPasswordRules(),
            'cpassword' => 'required|same:newpassword',
        ]);

        $email = $data['newemail'];
        $hash = $this->hashPassword($data['newpassword']);
        $profile = DB::transaction(function () use ($data, $role, $email, $hash) {
            $name = $data['fname'].' '.$data['lname'];
            WebUser::insert(['email' => $email, 'usertype' => $role]);
            WebNotification::retire($role === 's' ? 'student' : 'faculty', $email);
            if ($role === 's') {
                DB::table('student')->insert([
                    'semail' => $email, 'sname' => $name, 'spassword' => $hash,
                    'saddress' => $data['address'], 'snic' => '', 'sdob' => $data['dob'], 'stel' => $data['tele'],
                ]);
            } else {
                DB::table('faculty')->insert([
                    'facemail' => $email, 'facname' => $name, 'facpassword' => $hash,
                    'factel' => $data['tele'], 'subject' => app(Profiles::class)->subjectId($data['subject']),
                ]);
            }

            return RoleSession::find($email, $role);
        });
        RoleSession::start($profile, $role);
        Session::put('username', $data['fname']);

        return redirect('/'.$profile->getTable().'/dashboard');
    }

    public function logout()
    {
        Session::invalidate();
        Session::regenerateToken();

        return $this->redirectToLogin();
    }
}
