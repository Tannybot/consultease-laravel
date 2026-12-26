<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User;
use Tests\ConsultEaseTestCase;

class RoleSessionTest extends ConsultEaseTestCase
{
    public function test_every_role_route_denies_guests_and_other_roles(): void
    {
        $count = 0;
        foreach (Route::getRoutes() as $route) {
            if (!preg_match('#^(student|faculty|admin)/#', $route->uri(), $match)) {
                continue;
            }
            $method = $route->methods()[0];
            $path = '/'.$route->uri();
            $this->flushSession()->call($method, $path)->assertRedirect('/login');
            $this->asRole($match[1] === 'student' ? 'a' : 's')->call($method, $path)->assertForbidden();
            ++$count;
        }
        $this->assertGreaterThan(40, $count);
    }

    public function test_replacing_a_profile_or_changing_credentials_revokes_existing_sessions(): void
    {
        $this->asRole('s');
        DB::table('student')->where('sid', 1)->update(['sid' => 20]);
        $this->getJson('/api/notifications')->assertUnauthorized()->assertSessionMissing('user');
        $this->asRole('a');
        DB::table('admin')->update(['apassword' => Hash::make(bin2hex(random_bytes(16)))]);
        $this->post('/admin/faculty/delete', ['id' => 1])->assertRedirect('/login');
        $this->assertDatabaseCount('faculty', 2);
        $this->asRole('f');
        DB::table('webuser')->where('email', 'f1@example.test')->update(['usertype' => 's']);
        $this->post('/settings/google-2fa/disable')->assertRedirect('/login');
    }

    public function test_missing_or_ambiguous_role_mapping_fails_closed(): void
    {
        $this->asRole('a');
        DB::table('webuser')->where('usertype', 'a')->delete();
        $this->post('/admin/appointment/delete', ['id' => 1])->assertRedirect('/login');
        $this->asRole('s');
        DB::table('student')->where('sid', 2)->update(['semail' => 's1@example.test']);
        $this->get('/student/settings')->assertRedirect('/login');
        $this->post('/login', ['useremail' => 's1@example.test', 'userpassword' => $this->password])
            ->assertSessionHas('error')->assertSessionMissing('user');
    }

    public function test_google_link_requires_post_intent_and_a_unique_provider_identity(): void
    {
        $this->asRole('s')->get('/auth/google/redirect')->assertRedirect('/login');
        $this->get('/auth/google/callback')->assertRedirect('/login');
        DB::table('webuser')->where('email', 'f1@example.test')->update(['google_id' => 'used']);
        Socialite::shouldReceive('driver->with->redirect')->twice()->andReturn(redirect('/provider'));
        Socialite::shouldReceive('driver->user')->twice()->andReturn(
            (new User())->map(['id' => 'used']), (new User())->map(['id' => 'unique'])
        );
        $this->post('/settings/google-2fa/enable')->assertRedirect('/provider');
        $this->get('/auth/google/callback')->assertRedirect('/student/settings')->assertSessionHas('error');
        $this->post('/settings/google-2fa/enable')->assertRedirect('/provider');
        $this->get('/auth/google/callback')->assertRedirect('/student/settings')->assertSessionHas('success');
        $this->assertDatabaseHas('webuser', ['email' => 's1@example.test', 'google_id' => 'unique']);
        $this->get('/student/settings')->assertOk()->assertSee('Disable');
        $this->post('/settings/google-2fa/disable')->assertRedirect('/student/settings');
        $this->assertDatabaseHas('webuser', ['email' => 's1@example.test', 'google_id' => null]);
        $this->get('/student/dashboard')->assertOk();
    }

    public function test_pending_google_login_cannot_outlive_password_reset(): void
    {
        DB::table('webuser')->where('email', 's1@example.test')
            ->update(['google_id' => 'linked', 'google_2fa_enabled' => true]);
        $this->post('/login', ['useremail' => 's1@example.test', 'userpassword' => $this->password])
            ->assertRedirect('/auth/google/verify');
        $this->get('/auth/google/verify')->assertOk();
        Socialite::shouldReceive('driver->with->redirect')->once()->andReturn(redirect('/provider'));
        Socialite::shouldReceive('driver->user')->once()->andReturn((new User())->map(['id' => 'linked']));
        $this->get('/auth/google/redirect')->assertRedirect('/provider');
        DB::table('student')->where('sid', 1)->update(['spassword' => Hash::make(bin2hex(random_bytes(16)))]);
        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionMissing('user');
    }

    public function test_malformed_form_input_is_not_flashed_or_rendered_as_an_array(): void
    {
        $this->from('/signup/student')->post('/signup/student', [
            'fname' => ['invalid'], 'lname' => 'Preserved', 'newpassword' => $this->password,
            'extra' => $this->password, '_error_bag' => ['invalid'],
        ])->assertRedirect('/signup/student')->assertSessionHasErrors('fname')
            ->assertSessionMissing('_old_input.newpassword')->assertSessionMissing('_old_input.extra')
            ->assertSessionMissing('_old_input.fname');
        $this->get('/signup/student')->assertOk()->assertSee('Preserved');
    }

    public function test_unconfigured_google_link_fails_without_calling_a_provider(): void
    {
        $this->asRole('s')->get('/student/settings')->assertOk()->assertSee(route('google.2fa.enable'));
        config(['services.google.client_id' => null]);
        Socialite::shouldReceive('driver')->never();
        $this->get('/student/settings')->assertOk()->assertSeeText('Google verification is unavailable.')
            ->assertDontSee(route('google.2fa.enable'));
        $this->asRole('s')->from('/student/settings')->post('/settings/google-2fa/enable')
            ->assertRedirect('/student/settings')->assertSessionHas('error')->assertSessionMissing('google_oauth_purpose');
        $this->get('/student/dashboard')->assertOk();
    }

    public function test_unconfigured_google_never_bypasses_a_required_second_factor(): void
    {
        config(['services.google.redirect' => '']);
        Socialite::shouldReceive('driver')->never();
        DB::table('webuser')->where('email', 's1@example.test')
            ->update(['google_id' => 'linked', 'google_2fa_enabled' => true]);
        $this->asRole('f')->post('/login', ['useremail' => 's1@example.test', 'userpassword' => $this->password])
            ->assertRedirect('/login')->assertSessionHas('error')
            ->assertSessionMissing('user')->assertSessionMissing('2fa_pending_email');
        $this->get('/student/dashboard')->assertRedirect('/login');
    }

    public function test_protected_pages_and_api_have_private_headers_and_no_wildcard_cors(): void
    {
        $this->asRole('s')->get('/student/dashboard')->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
        $response = $this->getJson('/api/notifications', ['Origin' => 'https://outside.example.test']);
        $response->assertOk()->assertHeaderMissing('Access-Control-Allow-Origin');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
