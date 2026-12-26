<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\ConsultEaseTestCase;

class ConcernTest extends ConsultEaseTestCase
{
    public function test_delivery_excludes_private_notes_category_and_recipient_identity_from_browser_code(): void
    {
        $this->submit(['channel'=>'dean', 'category'=>'Enrollment']);
        config(['services.emailjs'=>['user_id'=>'fixture','service_id'=>'service','template_id'=>'template','accessToken'=>'private-fixture']]);
        \Illuminate\Support\Facades\Http::fake();
        $this->artisan('notifications:deliver')->assertExitCode(0);
        \Illuminate\Support\Facades\Http::assertSent(function ($request) {
            $body = $request->body();
            return $request['template_params']['to_email'] === 'admin@example.test'
                && !str_contains($body, 'Private') && !str_contains($body, 'Enrollment')
                && !str_contains($body, 's1@example.test') && !str_contains($body, 'concern');
        });
        $this->get('/student/concerns')->assertDontSee('private-fixture')->assertDontSee('admin@example.test');
    }

    public function test_entry_and_delivery_are_atomic(): void
    {
        DB::statement("CREATE TRIGGER fail_update BEFORE INSERT ON concern_updates BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $this->asRole('s')->post('/student/concerns', [
            'channel' => 'dean', 'category' => 'Other', 'body' => 'Rollback fixture',
        ])->assertStatus(500)->assertDontSee('Rollback fixture');
        foreach (['concerns', 'concern_updates', 'audit_events', 'web_notifications', 'notification_delivery'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    private function submit(array $extra = []): int
    {
        $this->asRole('s')->post('/student/concerns', $extra + [
            'channel' => 'faculty', 'facid' => 1, 'category' => 'Other', 'body' => 'Private <sample>', 'sid' => 2,
        ])->assertSessionHasNoErrors()->assertRedirect();
        return DB::table('concerns')->sole()->id;
    }

    public function test_sensitive_intake_never_discloses_to_faculty_or_other_accounts(): void
    {
        $id = $this->submit(['channel' => 'dean', 'attachment' => UploadedFile::fake()->createWithContent('avatar.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        ))]);
        $this->assertDatabaseHas('concerns', ['id' => $id, 'facid' => null, 'sid' => 1, 'appoid' => null]);
        $this->assertStringNotContainsString('Private', DB::table('concern_updates')->value('body'));
        $this->assertDatabaseCount('web_notifications', 1);
        $this->assertDatabaseHas('web_notifications', ['user_type' => 'admin']);
        $this->asRole('s')->get('/student/concerns?new=dean')->assertOk()->assertDontSee('Faculty 1');
        foreach (['s' => 'student', 'f' => 'faculty'] as $code => $role) {
            $this->asRole($code, $code === 's' ? 2 : 1)->get("/$role/concerns")->assertDontSee('Confidential report</strong>', false);
            $this->get("/$role/concerns?id=$id")->assertNotFound();
            $this->get("/$role/concerns/file?id=$id")->assertNotFound();
            $this->post("/$role/concerns/update", ['id' => $id, 'status' => 'submitted', 'action' => 'start', 'body' => 'x'])->assertNotFound();
            $this->getJson('/api/notifications')->assertJsonPath('unread_count', 0);
        }
        $this->asRole('a')->get('/admin/concerns?queue=confidential')->assertOk()->assertSee('Confidential report');
        $this->get("/admin/concerns?id=$id")->assertOk()->assertSee('Private &lt;sample&gt;', false);
        $this->get("/admin/concerns/file?id=$id")->assertOk()->assertHeader('Content-Type', 'application/octet-stream');
        $this->getJson('/api/notifications')->assertDontSee('Private');
        $this->assertDatabaseHas('audit_events', ['event' => 'concern.download']);
        DB::table('admin')->insert(['aemail'=>'other@example.test','apassword'=>password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT)]);
        DB::table('webuser')->insert(['email'=>'other@example.test','usertype'=>'a']);
        \App\Services\RoleSession::start(\App\Services\RoleSession::find('other@example.test', 'a'), 'a');
        $this->get("/admin/concerns?id=$id")->assertNotFound();
    }

    public function test_history_handoff_and_resolution_are_independent_of_appointment_completion(): void
    {
        $booking = $this->addBooking($this->createSession());
        $id = $this->submit(['appoid' => $booking]);
        $this->asRole('a')->get("/admin/concerns?id=$id")->assertNotFound();
        $this->asRole('f', 2)->get("/faculty/concerns?id=$id")->assertNotFound();
        $this->asRole('f')->post('/faculty/appointment/done', ['id' => $booking])->assertRedirect();
        $this->assertDatabaseHas('concerns', ['id' => $id, 'status' => 'submitted']);
        $update = function ($code, $role, $action, $status) use ($id) {
            return $this->asRole($code)->post("/$role/concerns/update", compact('id', 'action', 'status') + ['body' => 'Note']);
        };
        $update('s','student','resolve','submitted')->assertStatus(409);
        $update('f','faculty','start','submitted')->assertRedirect();
        $update('f','faculty','resolve','submitted')->assertStatus(409);
        $update('f','faculty','ask','in_progress')->assertRedirect();
        $update('s','student','reply','awaiting_student')->assertRedirect();
        $update('f','faculty','refer','in_progress')->assertRedirect('/faculty/concerns');
        $this->get("/faculty/concerns?id=$id")->assertNotFound();
        $update('a','admin','resolve','referred')->assertRedirect();
        $update('s','student','reopen','resolved')->assertRedirect();
        $update('a','admin','start','reopened')->assertRedirect();
        $update('a','admin','resolve','in_progress')->assertRedirect();
        $update('s','student','close','resolved')->assertRedirect();
        $this->assertDatabaseCount('concern_updates', 10);
        $this->get("/student/concerns?id=$id")->assertOk()->assertSee('Resolution');
        $update('s','student','reopen','closed')->assertStatus(409);
    }

    public function test_cross_link_invalid_file_and_policy_gate(): void
    {
        $other = $this->addBooking($this->createSession(), 2);
        $data = ['channel' => 'faculty', 'facid' => 1, 'appoid' => $other, 'body' => 'Note', 'category' => 'Other'];
        $this->post('/student/concerns', $data)->assertNotFound();
        $this->post('/student/concerns', ['attachment' => UploadedFile::fake()->create('image.svg')] + $data)
            ->assertSessionHasErrors('attachment')->assertSessionMissing('_old_input.body');
        $this->assertDatabaseCount('concerns', 0);
        $id = $this->submit();
        $this->post('/student/concerns/update', ['id' => $id, 'status' => 'submitted', 'action' => 'escalate', 'body' => 'Please review'])->assertRedirect();
        $this->asRole('f')->get("/faculty/concerns?id=$id")->assertNotFound();
        config(['college.support' => false]);
        $this->asRole('a')->get("/admin/concerns?id=$id")->assertForbidden();
    }
}
