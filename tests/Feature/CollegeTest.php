<?php

namespace Tests\Feature;

use App\Services\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\ConsultEaseTestCase;

class CollegeTest extends ConsultEaseTestCase
{
    public function test_dean_totals_exclude_other_deans_and_preserve_empty_months_and_boundaries(): void
    {
        $this->asRole('a');
        $dean = Activity::ref(\App\Models\Admin\Admin::firstOrFail());
        foreach ([
            ['2025-12-31 23:59:59', 'closed', null, false],
            ['2026-01-01 00:00:00', 'referred', $dean, false],
            ['2026-01-31 23:59:59', 'resolved', null, false],
            ['2026-02-01 00:00:00', 'submitted', $dean, true],
            ['2026-02-02 00:00:00', 'submitted', str_repeat('x', 64), true],
            ['2026-06-30 23:59:59', 'closed', $dean, true],
            ['2026-07-01 00:00:00', 'closed', $dean, true],
        ] as [$created, $status, $owner, $private]) {
            DB::table('concerns')->insert([
                'sid' => 1, 'facid' => $private ? null : 1, 'category' => 'Other',
                'created_at' => $created, 'status' => $status, 'dean_ref' => $owner, 'confidential' => $private,
            ]);
        }
        $this->get('/admin/dashboard')->assertOk()->assertSeeText('Open concerns (2)')
            ->assertSeeText('Escalated (1)')->assertSeeText('Confidential (1)');
        DB::flushQueryLog();
        DB::enableQueryLog();
        $report = $this->get('/admin/reports?period=semester&month=2026-01')->assertOk();
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(5, count(DB::getQueryLog()));
        $summary = $report->viewData('summary');
        $this->assertSame(4, $summary['Concerns received']);
        $this->assertSame(2, $summary['Resolved or closed']);
        $this->assertSame(1, $summary['Escalated']);
        $this->assertSame(2, $summary['Confidential']);
        $trends = $report->viewData('trends');
        $this->assertSame([2, 1, 0, 0, 0, 1], array_column($trends, 'total'));
        $this->assertSame([1, 0, 0, 0, 0, 1], array_column($trends, 'resolved'));
        $this->asRole('f')->get('/faculty/reports?month=2026-01')->assertOk()
            ->assertViewHas('summary', fn ($data) => $data['Concerns received'] === 1 && !isset($data['Confidential']));
        config(['college.support' => false]);
        $this->asRole('a')->get('/admin/dashboard')->assertOk()->assertDontSeeText('Open concerns');
        $this->get('/admin/reports')->assertOk()->assertViewHas('trends', []);
    }

    public function test_edit_and_removal_of_unused_catalog_records_are_audited(): void
    {
        $this->asRole('a');
        foreach (['course'=>'courses','subject'=>'subject'] as $entity => $table) {
            $this->post('/admin/catalog', ['entity'=>$entity,'name'=>'Unused','action'=>'create'])->assertSessionHas('success');
            $id = DB::table($table)->max('id');
            $this->post('/admin/catalog', ['entity'=>$entity,'id'=>$id,'name'=>'Revised','action'=>'edit'])->assertSessionHas('success');
            $this->assertDatabaseHas($table, ['id'=>$id, ($entity === 'course' ? 'name' : 'sname')=>'Revised']);
            $this->post('/admin/catalog', ['entity'=>$entity,'id'=>$id,'action'=>'remove'])->assertSessionHas('success');
            $this->assertDatabaseMissing($table, ['id'=>$id]);
            $this->assertDatabaseHas('audit_events', ['event'=>$entity.'.remove', 'record_id'=>$id]);
        }
    }

    public function test_registration_controls_and_account_version_revoke_existing_sessions(): void
    {
        $this->asRole('s');
        $old = session()->only(['user','usertype','profile_stamp']);
        $this->asRole('a')->post('/admin/settings', ['setting'=>'faculty_signup','enabled'=>0])->assertRedirect();
        $this->get('/signup/faculty')->assertRedirect('/login');
        $this->post('/signup/faculty')->assertForbidden();
        $this->post('/admin/accounts/access', ['id'=>1,'type'=>'s','suspend'=>1])->assertRedirect();
        $this->post('/admin/accounts/access', ['id'=>1,'type'=>'s','suspend'=>0])->assertRedirect();
        $this->withSession($old)->get('/student/dashboard')->assertRedirect('/login');
    }

    public function test_announcement_audiences_edits_and_removal(): void
    {
        $data = ['title'=>'Student notice','body'=>'Test <mark>', 'audience'=>'student'];
        $this->asRole('a')->post('/admin/announcements', ['action'=>'publish'] + $data)->assertSessionHas('success');
        $id = DB::table('announcements')->sole()->id;
        $this->assertDatabaseCount('web_notifications', 2);
        $this->asRole('s')->get('/student/announcements')->assertOk()->assertSee('Test &lt;mark&gt;', false);
        $this->asRole('f')->get('/faculty/announcements?search=Test')->assertOk()->assertDontSee('Student notice');
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 0);
        $this->asRole('a')->post('/admin/announcements', ['action'=>'edit','id'=>$id,'audience'=>'all'] + $data)->assertRedirect();
        $this->get('/admin/announcements')->assertOk()->assertSee('Student notice');
        $this->assertDatabaseCount('web_notifications', 2);
        $this->asRole('f')->get('/faculty/announcements')->assertSee('Student notice');
        $this->asRole('a')->post('/admin/announcements', ['action'=>'remove','id'=>$id])->assertRedirect();
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_reports_use_scoped_cohorts_and_anonymized_exports(): void
    {
        $id = $this->addBooking($this->createSession());
        $this->post('/student/concerns', ['channel'=>'faculty','facid'=>1,'category'=>'Other','body'=>'Sensitive'])->assertRedirect();
        $case = DB::table('concerns')->sole()->id;
        $this->asRole('f')->post('/faculty/concerns/update', ['id'=>$case,'status'=>'submitted','action'=>'start','body'=>'Sensitive'])->assertRedirect();
        $this->post('/faculty/appointment/done', ['id'=>$id])->assertRedirect();
        $this->get('/faculty/reports?period=semester')->assertOk()->assertSee('100%')
            ->assertViewHas('summary', fn ($s) => $s['Completed'] === 1 && $s['Concerns received'] === 1);
        $this->asRole('f', 2)->get('/faculty/reports?period=semester')->assertOk()
            ->assertViewHas('summary', fn ($s) => $s['Appointments'] === 0 && $s['Concerns received'] === 0);
        $this->asRole('a')->get('/admin/reports?period=semester')->assertOk()->assertSee('Faculty 1')->assertDontSee('Sensitive');
        $file = $this->get('/admin/reports?period=semester&export=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Completed,1', $file);
        $this->assertStringNotContainsString('Faculty 1', $file);
        $this->assertStringNotContainsString('Sensitive', $file);
        $this->getJson('/admin/reports?month=invalid')->assertStatus(422);
        $this->asRole('s')->get('/faculty/reports')->assertForbidden();
    }

    public function test_academic_catalog_self_assignment_permissions_and_directory(): void
    {
        $this->asRole('a')->post('/admin/catalog', ['entity' => 'course', 'action' => 'create', 'name' => 'Engineering'])->assertSessionHas('success');
        $course = DB::table('courses')->value('id');
        $this->post('/admin/catalog', ['entity'=>'subject', 'action'=>'create', 'name'=>'Calculus', 'course_id'=>$course])->assertSessionHas('success');
        $subject = DB::table('subject')->max('id');
        $this->get('/admin/academics?facid=1')->assertOk()->assertSee('Engineering');
        $this->post('/admin/catalog', ['entity'=>'course', 'action'=>'remove', 'id'=>$course])->assertStatus(409);
        $data = ['facid' => 2, 'primary' => 1, 'subjects' => [$subject]];
        $this->asRole('f')->post('/faculty/academics', $data)->assertSessionHas('success');
        $this->assertDatabaseHas('faculty_subjects', ['facid'=>1, 'subject_id'=>$subject]);
        $this->assertDatabaseMissing('faculty_subjects', ['facid'=>2]);
        $this->get('/faculty/academics')->assertOk()->assertSee('Calculus');
        $this->asRole('s')->post('/student/faculty', ['search'=>'Engineering'])->assertOk()
            ->assertSee('Calculus')->assertSee('Faculty 1')->assertDontSee('Faculty 2');
        $this->asRole('a')->post('/admin/settings', ['setting'=>'faculty_subjects','enabled'=>0])->assertRedirect();
        $this->post('/admin/academics', $data)->assertSessionHas('success');
        $this->asRole('f')->post('/faculty/academics', $data)->assertForbidden();
        $this->post('/faculty/settings/edit', ['name'=>'Example','email'=>'f1@example.test','Tele'=>'01234567890','spec'=>'Calculus'])->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['event'=>'faculty_subjects.disabled']);
    }

    public function test_account_management_suspension_and_permissions(): void
    {
        $data = ['name'=>'Test Student', 'email'=>'new@example.test', 'password'=>$this->password, 'cpassword'=>$this->password];
        $this->asRole('a')->post('/admin/accounts/student', $data)->assertSessionHas('success');
        $person = DB::table('student')->where('semail', $data['email'])->first();
        $this->assertTrue(Hash::check($this->password, $person->spassword));
        $this->get('/admin/accounts?edit='.$person->sid)->assertOk()->assertSee($data['email'])->assertDontSee($person->spassword);
        $this->post('/admin/accounts/student', ['id'=>$person->sid, 'name'=>'Edited'] + $data)->assertSessionHas('success');
        $this->assertDatabaseHas('student', ['sid'=>$person->sid, 'sname'=>'Edited']);
        $access = ['id'=>$person->sid, 'type'=>'s'];
        $this->post('/admin/accounts/access', $access + ['suspend'=>1])->assertRedirect();
        $this->get('/admin/audit')->assertOk()->assertSee('student.suspend')->assertDontSee($data['email']);
        $this->post('/admin/settings', ['setting'=>'messaging', 'enabled'=>0])->assertRedirect();
        $this->asRole('s')->post('/student/messages', ['with'=>1,'body'=>'Hello'])->assertForbidden();
        $this->flushSession()->post('/login', ['useremail'=>$data['email'], 'userpassword'=>$this->password])->assertSessionHas('error');
        $this->asRole('a')->post('/admin/accounts/access', $access + ['suspend'=>0])->assertRedirect();
        $this->flushSession()->post('/login', ['useremail'=>$data['email'], 'userpassword'=>$this->password])->assertRedirect('/student/dashboard');
        $this->post('/admin/settings', ['setting'=>'messaging', 'enabled'=>1])->assertForbidden();
    }
}
