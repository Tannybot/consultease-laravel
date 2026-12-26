<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\ConsultEaseTestCase;

class AppointmentWorkflowTest extends ConsultEaseTestCase
{
    public function test_no_show_is_only_available_after_start_and_is_terminal(): void
    {
        $id = $this->requestSeat();
        $this->asRole('f')->post('/faculty/consultations', ['appoid'=>$id,'decision'=>'confirm'])->assertRedirect();
        $decision = ['appoid'=>$id, 'decision'=>'no_show'];
        $this->post('/faculty/consultations', $decision)->assertStatus(409);
        DB::table('schedule')->update(['scheduledate'=>date('Y-m-d', strtotime('-1 day'))]);
        $this->post('/faculty/consultations', $decision)->assertRedirect();
        $this->assertDatabaseHas('appointment', ['appoid'=>$id, 'status'=>'no_show']);
        $this->post('/faculty/consultations', ['appoid'=>$id,'decision'=>'complete','outcome'=>'Review'])->assertStatus(409);
        $this->asRole('s')->post('/student/submit-review', ['appoid'=>$id,'rating'=>4])->assertStatus(409);
    }

    public function test_notification_delivery_skips_retired_addresses(): void
    {
        $this->requestSeat();
        config(['services.emailjs'=>['user_id'=>'fixture','service_id'=>'service','template_id'=>'template']]);
        \App\Models\Auth\WebNotification::retire('student', 's1@example.test');
        Http::fake();
        $this->artisan('notifications:deliver')->assertExitCode(0);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['template_params']['to_email'] === 'f1@example.test');
        $this->assertDatabaseHas('notification_delivery', ['state'=>'skipped']);
    }

    public function test_legacy_duplicate_faculty_slots_and_seat_filters(): void
    {
        $this->requestSeat();
        $schedule = (array) DB::table('schedule')->sole();
        unset($schedule['scheduleid']);
        $schedule['title'] = 'Conflicting session';
        $duplicate = DB::table('schedule')->insertGetId($schedule, 'scheduleid');
        $this->post('/student/schedule', ['seats'=>'mine','sort'=>'latest'])->assertOk()
            ->assertViewHas('schedules', fn ($list) => $list->count() === 1 && $list->first()->title === 'Lab questions');
        $this->asRole('s', 2)->post('/student/appointment?action=add&id='.$duplicate)->assertSessionHas('error');
        $this->assertDatabaseCount('appointment', 1);
        $this->postJson('/student/schedule', ['sort'=>['invalid']])->assertStatus(422);
        $this->postJson('/student/appointment?action=add&id='.$duplicate, ['mode'=>'Online'])->assertJsonValidationErrors(['category','purpose']);
    }

    public function test_cancellation_releases_capacity_and_invalid_decisions_do_not_issue_alerts(): void
    {
        $id = $this->requestSeat();
        $slot = DB::table('schedule')->sole()->scheduleid;
        DB::table('schedule')->update(['nop'=>1]);
        $this->post('/student/appointment/delete', ['appoid'=>$id])->assertRedirect();
        $this->post('/student/appointment/delete', ['appoid'=>$id])->assertStatus(409);
        $this->asRole('f')->post('/faculty/consultations', ['decision'=>'confirm','appoid'=>$id])->assertStatus(409);
        $this->assertDatabaseCount('notification_delivery', 4);
        $this->asRole('s', 2)->post('/student/schedule', ['seats'=>'available'])->assertOk()->assertSee('Book Now');
        $this->post('/student/appointment?action=add&id='.$slot)->assertSessionHas('booked_schedule');
        $this->assertDatabaseHas('appointment', ['pid'=>2, 'apponum'=>2]);
    }

    private function requestSeat(): int
    {
        $session = $this->createSession();
        $this->post("/student/appointment?action=add&id=$session", [
            'mode' => 'Online', 'category' => 'Other', 'purpose' => 'Private topic', 'pid' => 2,
        ])->assertSessionHas('booked_schedule');
        $this->assertDatabaseHas('appointment', ['status' => 'pending', 'pid' => 1, 'purpose' => 'Private topic']);

        return DB::table('appointment')->sole()->appoid;
    }

    public function test_decisions_are_scoped_and_a_proposal_requires_the_other_participant(): void
    {
        $id = $this->requestSeat();
        $request = ['appoid' => $id, 'decision' => 'confirm'];
        $this->post('/student/consultations', $request)->assertForbidden();
        $this->asRole('f', 2)->post('/faculty/consultations', $request)->assertNotFound();
        $this->asRole('f')->get('/faculty/consultations')->assertOk()->assertSee('Private topic');
        $this->post('/faculty/appointment/done', ['id' => $id])->assertStatus(409);
        $this->post('/faculty/consultations', $request)->assertRedirect();
        $this->post('/faculty/consultations', $request)->assertStatus(409);
        $this->post('/faculty/availability', ['action' => 'publish', 'time' => '10:30'] + $this->scheduleInput())
            ->assertSessionHas('success');
        $slot = DB::table('schedule')->max('scheduleid');
        $move = ['appoid' => $id, 'scheduleid' => $slot];
        $this->post('/faculty/consultations', $move + ['decision' => 'propose', 'reason' => 'Time change'])->assertRedirect();
        $this->post('/faculty/consultations', $move + ['decision' => 'accept'])->assertForbidden();
        $this->asRole('s', 2)->post('/student/consultations', $move + ['decision' => 'accept'])->assertNotFound();
        $this->asRole('s')->get('/student/consultations')->assertOk()->assertSee('Accept new time');
        $this->post('/student/consultations', $move + ['decision' => 'accept'])->assertRedirect();
        $this->assertDatabaseHas('appointment', ['status' => 'confirmed', 'scheduleid' => $slot]);
        $this->asRole('f')->post('/faculty/consultations', ['decision' => 'complete', 'outcome' => 'Complete'] + $move)->assertRedirect();
        $this->post('/faculty/appointment/delete', ['appoid' => $id])->assertStatus(409);
        $this->assertDatabaseCount('appointment_events', 5);
        $this->asRole('a')->get('/admin/appointment')->assertOk()->assertDontSee('Private topic');
    }

    public function test_conflicts_blocks_decline_and_released_seats(): void
    {
        $id = $this->requestSeat();
        $data = $this->scheduleInput();
        $this->post('/student/schedule/add', $data)->assertRedirect(route('student.schedule', ['action' => 'add-session', 'error' => 'availability']));
        $this->asRole('f')->post('/faculty/availability', ['action' => 'block', 'date' => $data['date']])->assertStatus(409);
        $this->postJson('/faculty/consultations', ['appoid' => $id, 'decision' => 'decline'])->assertJsonValidationErrors('reason');
        $this->postJson('/faculty/settings/edit', [
            'action' => 'update_availability', 'start_time' => [1 => ['09:00','10:00']], 'end_time' => [1 => ['11:00','12:00']],
        ])->assertStatus(422);
        DB::table('faculty_availability')->insert(['facid' => 2, 'day_of_week' => date('N', strtotime($data['date'])),
            'start_time' => '09:00', 'end_time' => '11:00']);
        $this->asRole('s')->post('/student/schedule/add', ['docid' => 2] + $data)->assertSessionHasNoErrors();
        $second = DB::table('schedule')->max('scheduleid');
        $this->post("/student/appointment?action=add&id=$second")->assertSessionHas('error');
        $this->asRole('f')->post('/faculty/consultations', ['appoid' => $id, 'decision' => 'decline', 'reason' => 'Unavailable'])->assertRedirect();
        $this->post('/faculty/availability', ['action' => 'block', 'date' => $data['date']])->assertSessionHas('success');
        $this->asRole('s')->post("/student/appointment?action=add&id=$second")->assertSessionHas('booked_schedule');
        $this->assertDatabaseCount('appointment', 2);
    }

    public function test_partial_email_configuration_leaves_alerts_queued_and_visible(): void
    {
        $this->requestSeat();
        config(['services.emailjs' => ['user_id' => 'fixture', 'service_id' => 'service', 'template_id' => ' ']]);
        Http::fake();
        $this->artisan('notifications:deliver')->assertExitCode(0);
        Http::assertNothingSent();
        $this->assertSame(2, DB::table('notification_delivery')->where('state', 'queued')->count());
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread_count', 1);
    }

    public function test_email_is_generic_server_side_and_never_replayed(): void
    {
        $this->requestSeat();
        config(['services.emailjs' => ['user_id' => 'fixture', 'service_id' => 'service', 'template_id' => 'template']]);
        Http::fakeSequence()->push('OK')->pushStatus(500);
        $this->artisan('notifications:deliver')->assertExitCode(0);
        $this->artisan('notifications:deliver')->assertExitCode(0);
        Http::assertSentCount(2);
        Http::assertNotSent(fn ($r) => str_contains($r->body(), 'Private topic'));
        $this->assertDatabaseHas('notification_delivery', ['state' => 'sent']);
        $this->assertDatabaseHas('notification_delivery', ['state' => 'failed']);
    }

    public function test_reminders_are_idempotent_and_student_proposals_recheck_capacity(): void
    {
        $id = $this->requestSeat();
        $this->asRole('f')->post('/faculty/consultations', ['appoid' => $id, 'decision' => 'confirm'])->assertRedirect();
        $this->artisan('appointments:remind')->assertExitCode(0);
        $this->artisan('appointments:remind')->assertExitCode(0);
        $this->assertSame(2, DB::table('web_notifications')->where('title', 'Appointment reminder')->count());
        $this->post('/faculty/availability', ['action' => 'publish', 'time' => '10:45', 'nop' => 1] + $this->scheduleInput())
            ->assertSessionHas('success');
        $target = DB::table('schedule')->max('scheduleid');
        $move = ['appoid' => $id, 'scheduleid' => $target];
        $this->asRole('s')->post('/student/consultations', $move + ['decision' => 'propose', 'reason' => 'Class'])->assertRedirect();
        $this->asRole('s', 2)->post('/student/appointment?action=add&id='.$target)->assertSessionHas('booked_schedule');
        $this->asRole('f')->postJson('/faculty/consultations', $move + ['decision' => 'accept'])->assertStatus(422);
        $this->assertDatabaseHas('appointment', ['appoid' => $id, 'status' => 'reschedule_requested']);
    }
}
