<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\ConsultEaseTestCase;

class WorkspaceActionsTest extends ConsultEaseTestCase
{
    public function test_faculty_directory_and_status_filter_only_show_own_consultations(): void
    {
        $schedule = $this->createSession();
        $this->addBooking($schedule);
        $second = $this->addBooking($schedule, 2);
        DB::table('appointment')->where('appoid', $second)->update(['status' => 'cancelled']);
        $this->asRole('f')->get('/faculty/student?facid=2')->assertOk()
            ->assertSee('Student 1')->assertDontSee('Student 2')->assertDontSee('s1@example.test')
            ->assertSee(route('faculty.consultations', ['sid' => 1]))
            ->assertSee(route('faculty.messages', ['with' => 1]));
        $this->get('/faculty/student?search=missing')->assertSeeText('No matching students.');
        $this->getJson('/faculty/student?search[]=x')->assertJsonValidationErrors('search');

        $next = $this->scheduleInput();
        $this->asRole('s')->post('/student/schedule/add', ['time' => '10:30'] + $next)->assertSessionHasNoErrors();
        $this->addBooking(DB::table('schedule')->where('scheduleid', '!=', $schedule)->sole()->scheduleid);
        $this->asRole('f')->get('/faculty/student')->assertOk()->assertSeeText('2 consultations')
            ->assertViewHas('items', fn ($items) => $items->count() === 1);
        $this->asRole('a')->post('/admin/settings', ['setting' => 'messaging', 'enabled' => 0])->assertSessionHas('success');
        $this->asRole('f')->get('/faculty/student')->assertDontSee(route('faculty.messages', ['with' => 1]));
        $this->asRole('a')->post('/admin/settings', ['setting' => 'messaging', 'enabled' => 1])->assertSessionHas('success');
        $this->asRole('f');
        DB::table('appointment')->where('appoid', $second)->update(['status' => 'done']);
        $this->get('/faculty/student?search=Student%202')->assertOk()->assertSee('Student 2')->assertDontSee('Student 1');
        $this->get('/faculty/consultations?sid=2&status=completed')->assertOk()
            ->assertSee('Student 2')->assertDontSee('Student 1')->assertSee('Give feedback');
        $this->get('/faculty/consultations?sid=1&status=completed')->assertSee('No matching appointments');
        DB::table('webuser')->where('email', 's1@example.test')->update(['suspended' => true]);
        $this->get('/faculty/student')->assertDontSee(route('faculty.messages', ['with' => 1]));
        $this->asRole('f', 2)->get('/faculty/student?facid=1')->assertOk()->assertDontSee('Student 1')->assertDontSee('Student 2');
        $this->get('/faculty/consultations?sid=1&facid=1')->assertSee('No matching appointments')->assertDontSee('Lab questions');
        $this->asRole('s', 2)->get('/faculty/student')->assertForbidden();
    }

    public function test_concern_form_only_preselects_an_owned_booking_and_its_active_faculty(): void
    {
        $id = $this->addBooking($this->createSession());
        $link = route('student.concerns', ['new' => 'faculty', 'appoid' => $id]);
        $this->get('/student/appointment')->assertSee(route('student.consultations', ['status' => 'completed']));
        $this->get('/student/consultations')->assertSee($link);
        $this->get($link.'&facid=2')->assertOk()->assertViewHas('selectedBooking',
            fn ($item) => $item->appoid === $id && $item->facid === 1);
        $this->get("/student/concerns?new=dean&appoid=$id")->assertOk()
            ->assertDontSee('name="appoid"', false)->assertDontSee('Faculty 1');
        $this->asRole('s', 2)->get($link)->assertNotFound();
        DB::table('webuser')->where('email', 'f1@example.test')->update(['suspended' => true]);
        $this->asRole('s')->get('/student/consultations')->assertOk()->assertDontSee($link);
        $this->get($link)->assertNotFound();
    }

    public function test_dean_activation_updates_all_workspaces_and_disabling_preserves_records(): void
    {
        config(['college.support' => 'managed']);
        $enable = ['setting' => 'support', 'enabled' => 1];
        $this->asRole('s')->get('/student/dashboard?support_enabled=1')->assertOk()->assertDontSee('/student/concerns');
        $this->get('/student/messages')->assertForbidden();
        $this->post('/admin/settings', $enable + ['approval' => 1])->assertForbidden();
        $this->asRole('a')->get('/admin/settings')->assertOk()->assertSeeText('Enable support');
        $this->post('/admin/settings', $enable)->assertSessionHasErrors('approval');
        $this->assertDatabaseMissing('college_settings', ['setting' => 'support']);
        $this->post('/admin/settings', $enable + ['approval' => 1])->assertSessionHas('success');
        $this->assertDatabaseHas('audit_events', ['event' => 'support.enabled']);
        foreach (['a' => 'admin', 'f' => 'faculty', 's' => 'student'] as $code => $role) {
            $page = $this->asRole($code)->get("/$role/dashboard")->assertOk()->assertSee(route("$role.concerns"));
            if ($role !== 'admin') {
                $page->assertSee(route("$role.messages"));
            }
        }
        $this->post('/student/concerns', ['channel' => 'dean', 'category' => 'Other', 'body' => 'Private fixture'])
            ->assertSessionHas('success');
        $id = DB::table('concerns')->sole()->id;
        $this->post('/student/messages', ['with' => 1, 'body' => 'Synthetic message'])->assertSessionHas('success');
        $this->asRole('f')->get("/faculty/concerns?id=$id")->assertNotFound();
        $this->asRole('a')->get("/admin/concerns?id=$id")->assertOk()->assertSee('Private fixture');
        $this->post('/admin/settings', ['setting' => 'support', 'enabled' => 0])->assertSessionHas('success');
        $this->assertDatabaseHas('audit_events', ['event' => 'support.disabled']);
        $this->get("/admin/concerns?id=$id")->assertForbidden();
        $this->asRole('s')->get('/student/faculty')->assertDontSee('/student/messages');
        $this->post('/student/messages', ['with' => 1, 'body' => 'Blocked'])->assertForbidden();
        $this->asRole('f')->get('/faculty/messages')->assertForbidden();
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('concerns', 1);
    }

    public function test_environment_locks_and_ambiguous_or_other_admins_block_activation(): void
    {
        $enable = ['setting' => 'support', 'enabled' => 1, 'approval' => 1, 'email' => 'other@example.test'];
        $this->asRole('a');
        foreach ([true, false] as $mode) {
            config(['college.support' => $mode]);
            $this->get('/admin/settings')->assertOk()->assertDontSeeText('Enable support');
            $this->post('/admin/settings', $enable)->assertForbidden();
        }
        config(['college.support' => 'managed']);
        DB::table('admin')->insert(['aemail' => 'other@example.test', 'apassword' => DB::table('admin')->value('apassword')]);
        DB::table('webuser')->insert(['email' => 'other@example.test', 'usertype' => 'a']);
        foreach ([null, 'other@example.test', 'missing@example.test'] as $email) {
            config(['college.dean' => $email]);
            $this->get('/admin/settings')->assertOk()->assertDontSeeText('Enable support')->assertDontSee('other@example.test');
            $this->post('/admin/settings', $enable)->assertForbidden();
        }
        $this->assertDatabaseCount('college_settings', 0);
        config(['college.dean' => 'admin@example.test']);
        $this->post('/admin/settings', $enable)->assertSessionHas('success');
        config(['college.support' => false]);
        $this->asRole('s')->get('/student/concerns')->assertForbidden();
    }

    public function test_permission_update_rolls_back_if_audit_fails(): void
    {
        config(['college.support' => 'managed']);
        DB::statement("CREATE TRIGGER block_audit BEFORE INSERT ON audit_events BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $this->asRole('a')->post('/admin/settings', ['setting' => 'support', 'enabled' => 1, 'approval' => 1])
            ->assertStatus(500);
        $this->assertDatabaseMissing('college_settings', ['setting' => 'support']);
        $this->get('/admin/concerns')->assertForbidden();
    }
}
