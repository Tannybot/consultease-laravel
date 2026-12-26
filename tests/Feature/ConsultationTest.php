<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\ConsultEaseTestCase;

class ConsultationTest extends ConsultEaseTestCase
{
    public function test_guests_and_incorrect_roles_cannot_visit_protected_pages(): void
    {
        $this->get('/student/dashboard')->assertRedirect('/login');
        $this->asRole('s')->get('/admin/dashboard')->assertForbidden();
        $this->get('/faculty/schedule')->assertForbidden();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_hashed_sign_in_dashboards_navigation_and_logout(): void
    {
        foreach (['s' => 'student', 'f' => 'faculty', 'a' => 'admin'] as $role => $prefix) {
            $name = $role === 'a' ? 'admin' : $role.'1';
            $this->post('/login', ['useremail' => "$name@example.test", 'userpassword' => $this->password])
                ->assertRedirect("/$prefix/dashboard")->assertSessionHas('usertype', $role);
            foreach (['dashboard', 'schedule', 'appointment', 'settings'] as $page) {
                $this->get("/$prefix/$page")->assertOk()->assertSee('notification-btn');
            }
            $this->post('/logout')->assertRedirect('/login')->assertSessionMissing('user');
        }
    }

    public function test_availability_booking_filters_and_capacity(): void
    {
        $this->asRole('s')->post('/student/schedule/add', $this->scheduleInput())
            ->assertRedirect(route('student.schedule', ['action' => 'add-session', 'error' => 'availability']));
        $this->assertDatabaseCount('schedule', 0);
        $id = $this->createSession();
        $this->post('/student/schedule', ['search' => 'Lab'])->assertOk()->assertSee('Book Now');
        $this->get("/student/appointment?action=add&id=$id")->assertOk()->assertSee('Book Now');
        $this->assertDatabaseCount('appointment', 0);
        $this->post("/student/appointment?action=add&id=$id")->assertSessionHas('booked_schedule')->assertRedirect('/student/appointment');
        $this->assertDatabaseHas('appointment', ['scheduleid' => $id, 'pid' => 1, 'status' => 'pending', 'apponum' => 1]);
        $this->get('/student/appointment')->assertOk()->assertSee('pending')->assertDontSee('emailjs.send');
        $this->assertDatabaseCount('notification_delivery', 2);
        $this->post("/student/appointment?action=add&id=$id")->assertSessionMissing('booked_schedule')->assertSessionHas('error');
        $this->post('/student/appointment', ['sheduledate' => $this->scheduleInput()['date']])
            ->assertOk()->assertSee('Lab questions');
        DB::table('schedule')->where('scheduleid', $id)->update(['nop' => 1]);
        $this->asRole('s', 2)->post("/student/appointment?action=add&id=$id")->assertSessionHas('error');
        $this->assertDatabaseCount('appointment', 1);
    }

    public function test_faculty_roster_completion_history_and_admin_cleanup(): void
    {
        $schedule = $this->createSession();
        $booking = $this->addBooking($schedule);
        $this->asRole('f')->get("/faculty/schedule?action=view&id=$schedule")->assertOk()->assertSee('Student 1');
        $this->get("/faculty/appointment/done?id=$booking")->assertOk()->assertSee('Mark as done');
        $this->assertDatabaseHas('appointment', ['appoid' => $booking, 'status' => 'booked']);
        $this->post("/faculty/appointment/done?id=$booking")->assertRedirect('/faculty/appointment');
        $this->assertDatabaseHas('appointment', ['appoid' => $booking, 'status' => 'done']);
        $this->post('/faculty/settings', ['action' => 'history', 'subject' => 1])
            ->assertOk()->assertSee('Lab questions')->assertSee('downloadCSV');
        $this->asRole('a')->post('/admin/schedule/delete', ['id' => $schedule])->assertRedirect('/admin/schedule');
        $this->assertDatabaseCount('appointment', 0);
        $this->assertDatabaseCount('schedule', 0);
    }

    public function test_notifications_follow_authenticated_profile_and_ignore_submitted_owner(): void
    {
        $this->get('/api/notifications')->assertRedirect('/login');
        $this->asRole('s')->postJson('/api/notifications/log', [
            'user_id' => 'f1@example.test', 'user_type' => 'faculty',
            'title' => 'Confirmation', 'message' => 'Delivered',
        ])->assertExactJson(['success' => true]);
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.user_id', 's1@example.test')
            ->assertJsonPath('notifications.0.is_read', false);
        $this->asRole('f')->getJson('/api/notifications')->assertExactJson(['notifications' => [], 'unread_count' => 0]);
        $this->postJson('/api/notifications/read')->assertExactJson(['success' => true]);
        $this->asRole('s')->getJson('/api/notifications')->assertJsonPath('unread_count', 1);
        $this->postJson('/api/notifications/read')->assertExactJson(['success' => true]);
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 0);
    }

    public function test_expiry_uses_session_date_and_only_open_statuses(): void
    {
        $id = $this->createSession();
        $this->post('/student/schedule', ['search' => $this->scheduleInput()['date']])
            ->assertOk()->assertSee('Book Now');
        $this->addBooking($id);
        DB::table('schedule')->where('scheduleid', $id)->update(['scheduledate' => date('Y-m-d')]);
        $this->artisan('appointments:expire')->assertExitCode(0);
        $this->assertDatabaseHas('appointment', ['scheduleid' => $id, 'status' => 'booked']);
        DB::table('schedule')->where('scheduleid', $id)->update(['scheduledate' => date('Y-m-d', strtotime('-1 day'))]);
        foreach (['active', 'done', 'canceled'] as $status) {
            DB::table('appointment')->insert(['scheduleid' => $id, 'status' => $status]);
        }
        $this->artisan('appointments:expire')->assertExitCode(0);
        $this->assertSame(2, DB::table('appointment')->where('status', 'expired')->count());
        $this->assertDatabaseHas('appointment', ['status' => 'done']);
        $this->assertDatabaseHas('appointment', ['status' => 'canceled']);
    }

    public function test_editing_availability_preserves_multiple_slots_and_scopes_changes_to_faculty(): void
    {
        $this->asRole('f')->post('/faculty/settings/edit', [
            'action' => 'update_availability', 'facid' => 2,
            'start_time' => [1 => ['08:00', '13:00']], 'end_time' => [1 => ['10:00', '16:00']],
        ])->assertRedirect('/faculty/settings');
        $this->assertDatabaseHas('faculty_availability', ['facid' => 1, 'start_time' => '13:00']);
        $this->assertDatabaseMissing('faculty_availability', ['facid' => 2]);
        $this->get('/faculty/settings?action=availability')->assertOk()->assertSee('13:00');
        foreach (['10:00', null, 'not-a-time'] as $end) {
            $this->postJson('/faculty/settings/edit', [
                'action' => 'update_availability', 'start_time' => [1 => ['13:00']], 'end_time' => [1 => [$end]],
            ])->assertStatus(422);
            $this->assertDatabaseCount('faculty_availability', 2);
        }
        $this->postJson('/faculty/settings/edit', ['action' => 'update_availability'])->assertStatus(422);
        $this->assertDatabaseCount('faculty_availability', 2);
    }

    public function test_availability_bounds_include_the_exact_start_and_end(): void
    {
        $day = date('N', strtotime($this->scheduleInput()['date']));
        $this->asRole('f')->post('/faculty/settings/edit', [
            'action' => 'update_availability',
            'start_time' => [$day => ['09:00:00']], 'end_time' => [$day => ['11:00']],
        ])->assertRedirect('/faculty/settings');
        foreach (['09:00', '11:00:00'] as $time) {
            $this->asRole('s')->post('/student/schedule/add', ['time' => $time] + $this->scheduleInput())
                ->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('schedule_creators', 2);
    }

    public function test_open_seats_after_cancellation_do_not_reuse_an_existing_number(): void
    {
        $id = $this->createSession();
        $this->addBooking($id, 2);
        $this->post("/student/appointment?action=add&id=$id")->assertRedirect('/student/appointment');
        $this->assertDatabaseHas('appointment', ['pid' => 1, 'scheduleid' => $id, 'apponum' => 3]);
    }
}
