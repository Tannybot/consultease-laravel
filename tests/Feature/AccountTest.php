<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User;
use Tests\ConsultEaseTestCase;

class AccountTest extends ConsultEaseTestCase
{
    public function test_registration_attempts_do_not_exhaust_the_other_forms(): void
    {
        foreach (['student', 'faculty'] as $role) {
            for ($i = 0; $i < 5; ++$i) {
                $this->postJson("/signup/$role")->assertJsonValidationErrors('newemail');
            }
            $this->postJson("/signup/$role")->assertStatus(429)->assertHeader('Retry-After');
        }

        $this->post('/login', ['useremail' => 's1@example.test', 'userpassword' => $this->password])
            ->assertRedirect('/student/dashboard')->assertHeader('X-RateLimit-Remaining', '4');
    }

    public function test_inbox_request_limits_are_shared_by_an_account_but_not_by_its_neighbours(): void
    {
        $this->asRole('s')->getJson('/api/notifications')->assertOk()->assertHeader('X-RateLimit-Remaining', '59');
        $this->postJson('/api/notifications/read')->assertOk()->assertHeader('X-RateLimit-Remaining', '58');
        $this->asRole('s', 2)->getJson('/api/notifications')->assertOk()->assertHeader('X-RateLimit-Remaining', '59');
        $this->asRole('s')->getJson('/api/notifications')->assertOk()->assertHeader('X-RateLimit-Remaining', '57');
    }

    public function test_registration_stores_matching_profiles_and_hashes(): void
    {
        foreach (['student' => 's', 'faculty' => 'f'] as $name => $role) {
            $email = "$name@example.test";
            $this->post("/signup/$name", [
                'fname' => 'Test', 'lname' => 'Account', 'newemail' => $email,
                'newpassword' => $this->password, 'cpassword' => $this->password,
                'tele' => '01234567890', 'address' => 'Campus', 'dob' => '2001-01-01', 'subject' => 'Algebra',
            ])->assertRedirect("/$name/dashboard")->assertSessionHas('user', $email);
            $this->assertDatabaseHas('webuser', ['email' => $email, 'usertype' => $role]);
            $prefix = $role === 's' ? 's' : 'fac';
            $hash = DB::table($name)->where($prefix.'email', $email)->value($prefix.'password');
            $this->assertTrue(Hash::check($this->password, $hash));
            $this->post('/logout');
        }
        $this->assertDatabaseHas('subject', ['sname' => 'Algebra']);
    }

    public function test_credentials_are_not_flashed_and_invalid_login_is_generic(): void
    {
        $this->post('/signup/student', ['newpassword' => $this->password, 'cpassword' => $this->password])
            ->assertSessionHasErrors('newemail')
            ->assertSessionMissing('_old_input.newpassword')->assertSessionMissing('_old_input.cpassword');
        $this->post('/login', ['userpassword' => $this->password])
            ->assertSessionHasErrors('useremail')->assertSessionMissing('_old_input.userpassword');
        foreach (['s1@example.test', 'unknown@example.test'] as $email) {
            $this->post('/login', ['useremail' => $email, 'userpassword' => bin2hex(random_bytes(10))])
                ->assertSessionHas('error', 'Wrong credentials: Invalid email or password')->assertSessionMissing('user');
        }
    }

    public function test_legacy_password_upgrade_and_short_admin_password_rejection(): void
    {
        DB::table('student')->where('sid', 1)->update(['spassword' => $this->password]);
        $this->post('/login', ['useremail' => 's1@example.test', 'userpassword' => $this->password])
            ->assertRedirect('/student/dashboard');
        $this->assertTrue(Hash::check($this->password, DB::table('student')->where('sid', 1)->value('spassword')));
        $this->post('/logout');
        $short = substr($this->password, 0, 3);
        DB::table('admin')->update(['apassword' => $short]);
        $this->post('/login', ['useremail' => 'admin@example.test', 'userpassword' => $short])
            ->assertSessionMissing('user');
    }

    private function startGoogleLogin(): void
    {
        DB::table('webuser')->where('email', 's1@example.test')
            ->update(['google_2fa_enabled' => true, 'google_id' => 'linked']);
        $this->asRole('f')->post('/login', ['useremail' => 's1@example.test', 'userpassword' => $this->password])
            ->assertRedirect('/auth/google/verify')->assertSessionHas('2fa_pending_email', 's1@example.test')
            ->assertSessionMissing('user')->assertSessionMissing('usertype');
    }

    public function test_pending_login_can_be_cancelled_without_an_authenticated_session(): void
    {
        $this->startGoogleLogin();
        $this->post('/logout')->assertRedirect('/login')->assertSessionMissing('2fa_pending_email');
        $this->get('/auth/google/verify')->assertRedirect('/login');
    }

    public function test_google_callback_rotates_session_and_completes_only_a_matching_login(): void
    {
        $this->startGoogleLogin();
        $this->withSession(['google_oauth_purpose' => '2fa']);
        $old = session()->getId();
        Socialite::shouldReceive('driver->user')->once()->andReturn((new User())->map(['id' => 'linked']));
        $this->get('/auth/google/callback')->assertRedirect('/student/dashboard')
            ->assertSessionHas('user', 's1@example.test')->assertSessionMissing('2fa_pending_email');
        $this->assertNotSame($old, session()->getId());
    }

    public function test_google_mismatch_never_grants_a_role(): void
    {
        $this->startGoogleLogin();
        Socialite::shouldReceive('driver->user')->once()->andReturn((new User())->map(['id' => 'other']));
        $this->withSession(['google_oauth_purpose' => '2fa'])->get('/auth/google/callback')
            ->assertRedirect('/login')->assertSessionMissing('user')->assertSessionMissing('2fa_pending_email');
    }

    public function test_provider_configuration_lost_during_verification_clears_the_pending_login(): void
    {
        $this->startGoogleLogin();
        config(['services.google.client_secret' => null]);
        Socialite::shouldReceive('driver')->never();
        $this->withSession(['google_oauth_purpose' => '2fa'])->get('/auth/google/callback')
            ->assertRedirect('/login')->assertSessionHas('error')->assertSessionMissing('user')
            ->assertSessionMissing('google_oauth_purpose')->assertSessionMissing('2fa_pending_email');
    }

    public function test_read_receipt_only_marks_successfully_fetched_notifications(): void
    {
        $this->asRole('s');
        foreach (['First', 'Later'] as $title) {
            $this->postJson('/api/notifications/log', ['title' => $title, 'message' => 'Notice'])->assertOk();
        }
        $this->postJson('/api/notifications/read', ['id' => 0])->assertJsonValidationErrors('id');
        $this->postJson('/api/notifications/read', ['through_id' => 1])->assertOk();
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.title', 'Later')->assertJsonPath('notifications.0.is_read', false);
        $this->postJson('/api/notifications/read', ['id' => 2])->assertOk();
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 0);
    }

    public function test_bootstrap_seeder_requires_explicit_credentials_and_never_replaces_an_account(): void
    {
        $emailKey = 'CONSULTEASE_ADMIN_EMAIL';
        $passwordKey = 'CONSULTEASE_ADMIN_PASSWORD';
        $previous = [$emailKey => getenv($emailKey), $passwordKey => getenv($passwordKey)];
        try {
            putenv($emailKey);
            putenv($passwordKey);
            $this->seed();
            $this->assertDatabaseCount('admin', 1);
            putenv($emailKey.'=new@example.test');
            putenv($passwordKey.'='.$this->password);
            $this->seed();
            $this->assertDatabaseHas('webuser', ['email' => 'new@example.test', 'usertype' => 'a']);
            $hash = DB::table('admin')->where('aemail', 'new@example.test')->value('apassword');
            $this->assertTrue(Hash::check($this->password, $hash));
            $this->seed();
            $this->assertDatabaseCount('admin', 2);
            $this->assertDatabaseHas('admin', ['apassword' => $hash]);
        } finally {
            foreach ($previous as $key => $value) {
                putenv($value === false ? $key : "$key=$value");
            }
        }
    }
}
