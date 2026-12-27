<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\ConsultEaseTestCase;

class PortalTest extends ConsultEaseTestCase
{
    public function test_about_page_returns_to_the_verified_workspace_only(): void
    {
        foreach (['s' => 'student', 'f' => 'faculty', 'a' => 'admin'] as $code => $role) {
            $this->asRole($code)->get('/'.$role.'/dashboard')->assertOk()->assertSee(route('about'));
            $this->get('/about?role=admin')->assertOk()
                ->assertViewHas('dashboard', route($role.'.dashboard'))->assertDontSeeText('Sign in');
        }
        $this->withSession(['profile_stamp' => 'stale'])->get('/about')->assertOk()
            ->assertSeeText('Sign in')->assertDontSee('/admin/dashboard');
    }

    public function test_rejected_form_keeps_editable_values_and_escapes_them_in_the_dialog(): void
    {
        $form = '/student/schedule?action=add-session';
        $this->asRole('s')->from($form)->post('/student/schedule/add', [
            'title' => 'Graphs <example>', 'time' => '12:00', 'docid' => '1',
            'sid' => '2', 'password' => $this->password,
        ])->assertRedirect($form)->assertSessionHasErrors('date')
            ->assertSessionHas('_old_input', ['title' => 'Graphs <example>', 'docid' => '1', 'time' => '12:00']);
        $this->get($form)->assertOk()->assertSee('value="Graphs &lt;example&gt;"', false)
            ->assertSee('value="1" selected', false);

        $hours = '/faculty/settings?action=availability';
        $this->asRole('f')->from($hours)->post('/faculty/settings/edit', [
            'action' => 'update_availability', 'facid' => '2', 'password' => $this->password,
            'start_time' => [1 => ['08:00', '14:00']], 'end_time' => [1 => ['09:00', '13:00']],
        ])->assertRedirect($hours)->assertSessionHasErrors('start_time')
            ->assertSessionMissing('_old_input.facid')->assertSessionMissing('_old_input.password');
        $this->get($hours)->assertOk()->assertSee('id="start-1-1"', false)
            ->assertSee('value="14:00"', false)->assertSee('value="13:00"', false);
    }

    public function test_public_forms_role_choice_and_invalid_credentials(): void
    {
        foreach (['/', '/signup', '/signup/student', '/signup/faculty', '/login'] as $path) {
            $this->get($path)->assertOk();
        }
        foreach (['student', 'faculty'] as $role) {
            $this->post('/signup/role', ['role' => $role])->assertRedirect('/signup/'.$role);
        }
        $this->postJson('/signup/role', ['role' => 'admin'])->assertJsonValidationErrors('role');
        $this->postJson('/signup/student', ['dob' => '2999-01-01', 'newemail' => 'f1@example.test'])
            ->assertJsonValidationErrors(['dob', 'newemail']);
        $this->postJson('/signup/faculty', ['subject' => []])->assertJsonValidationErrors('subject');
    }

    public function test_sanctum_identity_is_separate_and_password_is_hidden(): void
    {
        $this->get('/sanctum/csrf-cookie')->assertNoContent();
        $this->asRole('a')->getJson('/api/user')->assertUnauthorized();
        $user = User::create([
            'name' => 'Example', 'email' => 'token@example.test', 'password' => Hash::make($this->password),
        ]);
        $token = $user->createToken('test')->plainTextToken;
        $response = $this->flushSession()->withToken($token)->getJson('/api/user')
            ->assertOk()->assertJsonPath('id', $user->getKey());
        $this->assertArrayNotHasKey('password', $response->json());
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_directory_and_detail_pages_use_projections_and_bounded_query_counts(): void
    {
        $this->createSession();
        foreach ([
            ['a', '/admin/faculty', 'faculties', 'facpassword', 3],
            ['a', '/admin/student', 'students', 'spassword', 2],
            ['s', '/student/faculty', 'faculties', 'facpassword', 3],
            ['s', '/student/schedule', 'schedules', 'facpassword', 4],
            ['f', '/faculty/schedule', 'schedules', 'facpassword', 2],
        ] as [$role, $path, $records, $hidden, $limit]) {
            $this->asRole($role);
            DB::flushQueryLog();
            DB::enableQueryLog();
            $response = $this->get($path)->assertOk();
            $queries = DB::getQueryLog();
            DB::disableQueryLog();
            $this->assertLessThanOrEqual($limit, count($queries), $path);
            foreach ($response->viewData($records) as $record) {
                $this->assertFalse(isset($record->{$hidden}));
            }
        }
        $this->asRole('a')->get('/admin/faculty?action=view&id=1')->assertOk()->assertSee('f1@example.test');
        $this->get('/admin/faculty?action=edit&id=1')->assertOk()->assertSee('edit_spec');
        $this->get('/admin/student?action=view&id=1')->assertOk()->assertSee('Student ID');
        $this->post('/admin/student', ['search' => 'Student 2'])->assertOk()->assertViewHas('students', fn ($list) => $list->count() === 1);
        $this->post('/admin/faculty', ['search' => 'f1@example.test'])->assertOk()->assertViewHas('faculties', fn ($list) => $list->count() === 1);
        $this->asRole('s')->post('/student/faculty', ['search' => 'Faculty 1'])->assertOk()->assertDontSee('Faculty 2');
        $this->get('/student/faculty?action=view&id=1')->assertOk()->assertSee('Faculty ID');
        $this->get('/student/faculty?action=availability&id=1&name=Untrusted')->assertOk()->assertDontSee('Untrusted');
        $this->post('/student/settings')->assertOk();
    }

    public function test_filtered_records_and_confirmations_display_stored_details(): void
    {
        $schedule = $this->createSession();
        $appointment = $this->addBooking($schedule);
        $date = $this->scheduleInput()['date'];
        $filter = ['sheduledate' => $date, 'docid' => 1];
        $query = "?action=drop&id=$appointment&title=Untrusted&name=Untrusted&session=Untrusted";
        $this->get('/student/appointment'.$query)->assertOk()->assertSee('Lab questions')->assertDontSee('Untrusted');
        $this->get('/student/schedule'.$query)->assertOk()->assertDontSee('Untrusted');
        $this->asRole('s', 2)->get('/student/appointment'.$query)->assertNotFound();
        $this->asRole('f')->post('/faculty/schedule', $filter)->assertOk()->assertSee('Lab questions');
        $this->get("/faculty/schedule?action=drop&id=$schedule&name=Untrusted")->assertOk()->assertDontSee('Untrusted');
        $this->get("/faculty/schedule?action=view&id=$schedule")->assertOk()->assertSeeText('Student 1');
        $this->asRole('f', 2)->get("/faculty/schedule?action=view&id=$schedule")->assertNotFound();
        $this->get("/faculty/schedule?action=drop&id=$schedule")->assertNotFound();
        $this->asRole('a')->get("/admin/schedule?action=view&id=$schedule")->assertOk()->assertSee('Student 1');
        $this->get('/admin/schedule?action=view&id=9999')->assertOk()->assertDontSeeText('Registered students');
        $this->get('/admin/schedule?action=drop&id=9999')->assertNotFound();
        $this->get('/admin/appointment'.$query)->assertOk()->assertSee('Student 1')->assertDontSee('Untrusted');
        foreach (['schedule', 'appointment'] as $path) {
            $this->post('/admin/'.$path, $filter)->assertOk()->assertSee('Lab questions');
            $this->post('/admin/'.$path, ['docid' => 2])->assertOk()->assertDontSee('Lab questions');
        }
        $this->post('/admin/appointment/delete', ['id' => $appointment])->assertRedirect('/admin/appointment');
        $this->assertDatabaseCount('appointment', 0);
        $this->assertDatabaseCount('schedule', 1);
    }

    public function test_invalid_filters_and_unassigned_review_submissions_are_rejected(): void
    {
        $booking = $this->addBooking($this->createSession());
        $this->postJson('/student/faculty', ['search' => []])->assertJsonValidationErrors('search');
        $this->getJson('/student/schedule?action=drop&id[]=1')->assertJsonValidationErrors('id');
        $this->asRole('a')->postJson('/admin/appointment', ['docid' => [], 'sheduledate' => '2026-02-30'])
            ->assertJsonValidationErrors(['docid', 'sheduledate']);
        $this->postJson('/admin/appointment/delete', ['id' => 'invalid'])->assertJsonValidationErrors('id');
        $this->asRole('f')->postJson('/faculty/settings', ['action' => 'history', 'subject' => [], 'from_date' => 'bad'])
            ->assertJsonValidationErrors(['subject', 'from_date']);
        $this->postJson('/faculty/submit-review', ['rating' => 9])->assertJsonValidationErrors(['rating', 'appoid']);
        $data = ['rating' => 4, 'appoid' => $booking];
        $this->post('/faculty/submit-review', $data)->assertStatus(409);
        $this->assertDatabaseCount('feedback', 0);
        $this->asRole('f', 2)->post('/faculty/submit-review', $data)->assertNotFound();
        $this->asRole('f')->post('/faculty/appointment/delete', ['appoid' => $booking])->assertRedirect('/faculty/appointment');
        $this->assertDatabaseCount('appointment', 0);
    }
}
