<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\ConsultEaseTestCase;

class ScheduleOwnershipTest extends ConsultEaseTestCase
{
    public function test_only_creator_sees_delete_and_can_remove_own_booking_with_session(): void
    {
        $id = $this->createSession();
        $this->assertDatabaseHas('schedule_creators', ['scheduleid' => $id, 'sid' => 1]);
        $this->addBooking($id);
        $this->get('/student/schedule')->assertSee('Delete Session');
        $this->asRole('s', 2)->get("/student/schedule?action=delete-session&id=$id")
            ->assertDontSee('Delete Session')->assertDontSee('Yes, delete session');
        $this->post('/student/schedule/delete', ['scheduleid' => $id, 'sid' => 1])->assertForbidden();
        $this->asRole('s')->post('/student/schedule/delete', ['scheduleid' => $id])->assertSessionHas('success');
        $this->assertDatabaseCount('schedule', 0);
        $this->assertDatabaseCount('appointment', 0);
        $this->assertDatabaseCount('schedule_creators', 0);
    }

    public function test_creator_can_delete_an_empty_session(): void
    {
        $id = $this->createSession();
        $this->post('/student/schedule/delete', ['scheduleid' => $id])->assertSessionHas('success');
        $this->assertDatabaseCount('schedule', 0);
    }

    public function test_other_booking_blocks_deletion_even_after_confirmation_was_opened(): void
    {
        $id = $this->createSession();
        $this->get("/student/schedule?action=delete-session&id=$id")->assertSee('Yes, delete session');
        $other = $this->addBooking($id, 2);
        $this->post('/student/schedule/delete', ['scheduleid' => $id])->assertForbidden();
        $this->post('/student/appointment/delete', ['appoid' => $other])->assertNotFound();
        $own = $this->addBooking($id);
        $this->get('/student/schedule')->assertDontSee('Delete Session')->assertSee('Cancel Booking');
        $this->post('/student/schedule/delete', ['scheduleid' => $id])->assertForbidden();
        $this->post('/student/appointment/delete', ['appoid' => $own])->assertSessionHas('success');
        $this->assertDatabaseHas('appointment', ['appoid' => $other]);
        $this->asRole('s', 2)->post('/student/appointment/delete', ['appoid' => $other])->assertSessionHas('success');
        $this->assertDatabaseHas('schedule', ['scheduleid' => $id]);
        $this->asRole('s')->get('/student/schedule')->assertSee('Delete Session');
    }

    public function test_only_creator_cancellation_cleans_up_their_empty_session(): void
    {
        $id = $this->createSession();
        $booking = $this->addBooking($id);
        $this->post('/student/appointment/delete', ['appoid' => $booking])->assertSessionHas('success');
        $this->assertDatabaseCount('schedule', 0);
        $this->assertDatabaseCount('schedule_creators', 0);
    }

    public function test_unknown_student_in_a_booking_blocks_student_deletion(): void
    {
        $id = $this->createSession();
        DB::table('appointment')->insert(['scheduleid' => $id, 'pid' => null]);
        $this->get('/student/schedule')->assertDontSee('Delete Session');
        $this->post('/student/schedule/delete', ['scheduleid' => $id])->assertForbidden();
        $this->assertDatabaseCount('appointment', 1);
    }

    public function test_legacy_session_survives_migration_roundtrip_and_student_cancellation(): void
    {
        $id = $this->createSession();
        $booking = $this->addBooking($id);
        $migration = new \CreateScheduleCreatorsTable();
        $migration->down();
        $this->assertFalse(Schema::hasTable('schedule_creators'));
        $migration->up();
        $this->get('/student/schedule')->assertDontSee('Delete Session');
        $this->post('/student/schedule/delete', ['scheduleid' => $id])->assertForbidden();
        $this->post('/student/appointment/delete', ['appoid' => $booking])->assertSessionHas('success');
        $this->assertDatabaseHas('schedule', ['scheduleid' => $id]);
        $this->assertDatabaseCount('schedule_creators', 0);
    }

    public function test_faculty_can_only_manage_assigned_rosters_sessions_and_bookings(): void
    {
        $id = $this->createSession();
        $booking = $this->addBooking($id, 2);
        $this->asRole('f', 2)->get("/faculty/schedule?action=view&id=$id")->assertNotFound();
        $this->get("/faculty/appointment/done?id=$booking")->assertNotFound();
        $this->post("/faculty/appointment/done?id=$booking")->assertNotFound();
        $this->post('/faculty/appointment/delete', ['appoid' => $booking])->assertNotFound();
        $this->post('/faculty/schedule/delete', ['id' => $id])->assertForbidden();
        $this->assertDatabaseHas('appointment', ['appoid' => $booking, 'status' => 'booked']);
        $this->asRole('f')->post('/faculty/schedule/delete', ['id' => $id])->assertRedirect('/faculty/schedule');
        $this->assertDatabaseCount('appointment', 0);
        $this->assertDatabaseCount('schedule_creators', 0);
    }

    public function test_invalid_schedule_and_deletion_fields_are_rejected(): void
    {
        $this->asRole('s')->postJson('/student/schedule/add', [
            'title' => '', 'docid' => 99, 'date' => '2000-01-01', 'time' => '25:99', 'nop' => 0,
        ])->assertJsonValidationErrors(['title', 'docid', 'date', 'time', 'nop']);
        $this->postJson('/student/schedule/delete', ['scheduleid' => []])->assertJsonValidationErrors('scheduleid');
        $this->assertDatabaseCount('schedule', 0);
    }

    public function test_creator_fk_failure_rolls_back_session_creation(): void
    {
        DB::table('faculty_availability')->insert([
            'facid' => 1, 'day_of_week' => date('N', strtotime('+1 day')),
            'start_time' => '09:00', 'end_time' => '11:00',
        ]);
        $student = \App\Models\Student\Student::findOrFail(1);
        DB::table('student')->where('sid', 1)->delete();
        try {
            app(\App\Services\Scheduling::class)->create($student, $this->scheduleInput());
            $this->fail('Expected the creator foreign key to reject a deleted student.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('FOREIGN KEY', $exception->getMessage());
        }
        $this->assertDatabaseCount('schedule', 0);
    }
}
