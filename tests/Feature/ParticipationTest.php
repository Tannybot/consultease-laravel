<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\ConsultEaseTestCase;

class ParticipationTest extends ConsultEaseTestCase
{
    private function chatHeaders(string $mode = 'popup'): array
    {
        return ['X-Chat' => $mode, 'X-CSRF-TOKEN' => session()->token()];
    }

    public function test_popup_reads_only_the_selected_thread_and_checks_the_active_session(): void
    {
        $this->asRole('s')->get('/student/dashboard')->assertSee('id="chat-window"', false);
        $this->get('/student/messages', $this->chatHeaders())->assertOk()
            ->assertSee('Faculty 1')->assertDontSee('id="sidebar"', false);
        $this->get('/student/messages?after=0', $this->chatHeaders())->assertNoContent();
        $this->postJson('/student/messages', ['with' => 1, 'body' => 'Hello <test>', 'sid' => 2, 'sender' => 'faculty'])
            ->assertStatus(201)->assertExactJson(['sent' => true]);
        $this->assertDatabaseHas('messages', ['sid' => 1, 'facid' => 1, 'sender' => 'student']);
        $this->postJson('/student/messages', ['with' => 2, 'body' => 'Separate thread'])->assertStatus(201);
        $this->get('/student/messages?after=1', $this->chatHeaders())->assertOk()
            ->assertSeeInOrder(['Faculty 2', 'Faculty 1'])->assertDontSee('Separate thread');
        $this->get('/student/messages?with=1', $this->chatHeaders())->assertOk()
            ->assertSee('Hello &lt;test&gt;', false)->assertDontSee('Separate thread')->assertDontSee('Faculty 2');
        $old = $this->chatHeaders('updates');
        $this->asRole('s', 2)->getJson('/student/messages?with=1&after=0', $old)->assertStatus(419);
        $this->getJson('/student/messages?with=1&after=0', $this->chatHeaders('updates'))
            ->assertOk()->assertJsonPath('html', '');
        $this->asRole('f', 2)->get('/faculty/messages?with=2', $this->chatHeaders())->assertNotFound();
        $this->getJson('/faculty/messages?with=2&after=0', $this->chatHeaders('updates'))->assertNotFound();
        $this->asRole('a')->get('/admin/dashboard')->assertDontSee('id="chat-window"', false);
    }

    public function test_polling_is_incremental_and_does_not_log_empty_checks_or_bypass_permissions(): void
    {
        $this->asRole('s')->post('/student/messages', ['with' => 1, 'body' => 'First entry']);
        $this->asRole('f')->post('/faculty/messages', ['with' => 1, 'body' => 'Second entry']);
        $this->get('/faculty/messages?with=1')->assertOk()->assertSeeInOrder(['First entry', 'Second entry']);
        $headers = $this->chatHeaders('updates');
        $this->getJson('/faculty/messages?with=1&after=1', $headers)->assertOk()
            ->assertJsonPath('enabled', true)->assertSee('Second entry')->assertDontSee('First entry');
        $count = DB::table('audit_events')->where('event', 'messages.view')->count();
        $this->getJson('/faculty/messages?with=1&after=2', $headers)->assertOk()->assertJsonPath('html', '');
        $this->assertSame($count, DB::table('audit_events')->where('event', 'messages.view')->count());
        $this->getJson('/faculty/messages?after=-1', $headers)->assertJsonValidationErrors(['with', 'after']);
        DB::table('college_settings')->insert(['setting' => 'messaging', 'enabled' => false]);
        $this->get('/faculty/messages?with=1', $this->chatHeaders())->assertOk()
            ->assertSee('Sending messages is currently disabled.')->assertDontSee('name="body"', false);
        $this->getJson('/faculty/messages?with=1&after=2', $headers)->assertJsonPath('enabled', false);
        $this->postJson('/faculty/messages', ['with' => 1, 'body' => 'Blocked'])->assertForbidden();
        $this->assertDatabaseCount('messages', 2);
        DB::table('webuser')->where('email', 's1@example.test')->update(['suspended' => true]);
        $this->getJson('/faculty/messages?with=1&after=0', $headers)->assertNotFound();
        config(['college.support' => false]);
        $this->get('/faculty/dashboard')->assertDontSee('id="chat-window"', false);
        $this->get('/faculty/messages', $this->chatHeaders())->assertForbidden();
    }

    public function test_a_failed_delivery_insert_rolls_back_the_message(): void
    {
        DB::statement("CREATE TRIGGER fail_delivery BEFORE INSERT ON notification_delivery BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $this->asRole('s')->postJson('/student/messages', ['with' => 1, 'body' => 'Private draft'])
            ->assertStatus(500)->assertDontSee('Private draft');
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('web_notifications', 0);
    }

    public function test_chat_history_and_incremental_batches_keep_chronological_order(): void
    {
        foreach (range(1, 22) as $id) {
            DB::table('messages')->insert([
                'sid' => 1, 'facid' => 1, 'sender' => 'student', 'created_at' => now(),
                'body' => Crypt::encryptString("Entry [$id]"),
            ]);
        }
        $this->asRole('s');
        $this->get('/student/messages?with=1', $this->chatHeaders())->assertOk()
            ->assertSeeInOrder(['Earlier messages', 'Entry [3]', 'Entry [22]'])->assertDontSee('Entry [2]');
        $this->get('/student/messages?with=1&page=2')->assertOk()
            ->assertSeeInOrder(['Entry [1]', 'Entry [2]', 'Newer messages'])->assertDontSee('Entry [3]');
        $this->getJson('/student/messages?with=1&after=0', $this->chatHeaders('updates'))
            ->assertOk()->assertSeeInOrder(['Entry [1]', 'Entry [20]'])->assertDontSee('Entry [21]');
        $this->getJson('/student/messages?with=1&after=20', $this->chatHeaders('updates'))
            ->assertOk()->assertSeeInOrder(['Entry [21]', 'Entry [22]'])->assertDontSee('Entry [20]');
        $this->postJson('/student/messages', ['with' => 1, 'body' => '   '])->assertJsonValidationErrors('body');
        $this->postJson('/student/messages', ['with' => 1, 'body' => str_repeat('x', 3001)])->assertJsonValidationErrors('body');
        $this->assertDatabaseCount('messages', 22);
    }

    public function test_private_thread_is_scoped_to_two_participants(): void
    {
        $data = ['with' => 1, 'body' => 'Message <text>', 'sender' => 'student', 'sid' => 2];
        $this->asRole('f')->post('/faculty/messages', $data)->assertNotFound();
        $this->asRole('s')->post('/student/messages', $data)->assertRedirect('/student/messages?with=1');
        $this->assertStringNotContainsString('Message', DB::table('messages')->value('body'));
        $this->asRole('f')->get('/faculty/messages?with=1')->assertOk()->assertSee('Message &lt;text&gt;', false);
        $this->getJson('/api/notifications')->assertDontSee('Message &lt;text&gt;', false);
        $this->post('/faculty/messages', $data)->assertRedirect();
        $this->assertDatabaseHas('messages', ['sender' => 'faculty', 'sid' => 1]);
        $this->asRole('f', 2)->get('/faculty/messages?with=1')->assertNotFound();
        $this->asRole('s', 2)->get('/student/messages?with=1')->assertOk()->assertDontSee('Message &lt;text&gt;', false);
        $this->asRole('a')->get('/student/messages?with=1')->assertForbidden();
        $this->get('/admin/messages')->assertNotFound();
        $this->get('/admin/dashboard')->assertDontSee('Message &lt;text&gt;', false);
    }

    public function test_feedback_is_shared_only_after_completion_and_once_per_participant(): void
    {
        $id = $this->addBooking($this->createSession());
        $data = ['appoid' => $id, 'rating' => 5, 'comments' => 'Helpful explanation'];
        $this->post('/student/submit-review', $data)->assertStatus(409);
        $this->asRole('f')->post('/faculty/appointment/done', ['id' => $id])->assertRedirect();
        $this->post('/faculty/submit-review', $data)->assertRedirect();
        $this->asRole('s', 2)->post('/student/submit-review', $data)->assertNotFound();
        $this->asRole('s')->get('/student/consultations')->assertOk()->assertSee('Helpful explanation');
        $this->post('/student/submit-review', $data)->assertRedirect();
        $this->post('/student/submit-review', $data)->assertStatus(409);
        $this->assertDatabaseCount('feedback', 2);
        $this->asRole('f', 2)->get('/faculty/consultations')->assertDontSee('Helpful explanation');
    }
}
