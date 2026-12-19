<?php

namespace Tests;

use App\Services\RoleSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

abstract class ConsultEaseTestCase extends TestCase
{
    use RefreshDatabase;

    protected string $password;

    protected function setUp(): void
    {
        parent::setUp();

        $this->password = bin2hex(random_bytes(12));
        $hash = Hash::make($this->password);
        DB::table('admin')->insert(['aemail' => 'admin@example.test', 'apassword' => $hash]);
        DB::table('webuser')->insert(['email' => 'admin@example.test', 'usertype' => 'a']);
        DB::table('subject')->insert(['id' => 1, 'sname' => 'Biology']);
        foreach ([1, 2] as $id) {
            DB::table('student')->insert([
                'sid' => $id, 'semail' => "s$id@example.test", 'sname' => "Student $id", 'spassword' => $hash,
            ]);
            DB::table('faculty')->insert([
                'facid' => $id, 'facemail' => "f$id@example.test", 'facname' => "Faculty $id",
                'facpassword' => $hash, 'subject' => 1,
            ]);
            foreach (['s', 'f'] as $role) {
                DB::table('webuser')->insert(['email' => "$role$id@example.test", 'usertype' => $role]);
            }
        }
    }

    protected function asRole(string $role, int $id = 1): self
    {
        $name = $role === 'a' ? 'admin' : $role.$id;

        RoleSession::start(RoleSession::find("$name@example.test", $role), $role);

        return $this;
    }

    protected function scheduleInput(): array
    {
        return [
            'docid' => 1, 'title' => 'Lab questions', 'nop' => 2,
            'date' => date('Y-m-d', strtotime('+1 day')), 'time' => '10:00',
        ];
    }

    protected function createSession(): int
    {
        $data = $this->scheduleInput();
        DB::table('faculty_availability')->insert([
            'facid' => 1, 'day_of_week' => date('N', strtotime($data['date'])),
            'start_time' => '09:00', 'end_time' => '11:00',
        ]);
        $this->asRole('s')->post('/student/schedule/add', $data)
            ->assertRedirect(route('student.schedule', ['action' => 'session-added', 'title' => $data['title']]));

        return DB::table('schedule')->sole()->scheduleid;
    }

    protected function addBooking(int $schedule, int $student = 1): int
    {
        return DB::table('appointment')->insertGetId([
            'scheduleid' => $schedule, 'pid' => $student, 'apponum' => $student,
            'appodate' => date('Y-m-d'), 'status' => 'booked',
        ], 'appoid');
    }
}
