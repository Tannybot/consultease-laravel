<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\ConsultEaseTestCase;

class ParticipationTest extends ConsultEaseTestCase
{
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
