<?php

namespace Tests;

use App\Models\Student\Student;
use App\Services\RoleSession;
use App\Services\Scheduling;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;

// Run explicitly after migrating an empty runner-local database. Never use RefreshDatabase here.
class RelationalSchedulingTest extends TestCase
{
    public function test_schedule_lifecycle_on_a_disposable_server(): void
    {
        $driver = getenv('CONSULTEASE_TEST_ENGINE');
        if (!in_array($driver, ['mysql', 'pgsql'], true)) {
            $this->markTestSkipped('Select a disposable local database engine explicitly.');
        }
        $host = getenv('DB_HOST');
        $this->assertContains($host, ['127.0.0.1', '/var/run/postgresql']);
        $this->assertSame('consultease_checks', getenv('DB_DATABASE'));
        config([
            'database.default' => $driver,
            "database.connections.$driver.url" => null,
            "database.connections.$driver.host" => $host,
            "database.connections.$driver.database" => 'consultease_checks',
        ]);
        $this->assertSame(0, DB::table('schedule')->count());
        $this->assertSame(0, DB::table('student')->count());
        $this->assertSame(0, DB::table('faculty')->count());

        DB::beginTransaction();
        try {
            $hash = Hash::make(bin2hex(random_bytes(16)));
            $faculty = DB::table('faculty')->insertGetId([
                'facemail' => 'faculty@example.test', 'facname' => 'Faculty', 'facpassword' => $hash,
            ], 'facid');
            $creator = Student::create(['semail' => 'creator@example.test', 'sname' => 'Creator', 'spassword' => $hash]);
            $other = Student::create(['semail' => 'other@example.test', 'sname' => 'Other', 'spassword' => $hash]);
            DB::table('faculty_availability')->insert([
                'facid' => $faculty, 'day_of_week' => date('N', strtotime('+1 day')), 'start_time' => '08:00', 'end_time' => '11:00',
            ]);
            $service = app(Scheduling::class);
            $this->assertTrue($service->create($creator, [
                'docid' => $faculty, 'title' => 'Lab', 'nop' => 1, 'date' => date('Y-m-d', strtotime('+1 day')), 'time' => '08:00',
            ]));
            $id = DB::table('schedule')->sole()->scheduleid;
            $this->assertNull($service->book($other, $id));
            $this->assertNotNull($service->book($creator, $id));
            DB::table('webuser')->insert(['email' => $creator->semail, 'usertype' => 's']);
            RoleSession::start(RoleSession::find($creator->semail, 's'), 's');
            $this->post('/student/schedule', ['search' => date('Y-m-d', strtotime('+1 day'))])
                ->assertOk()->assertSee('Session Full')->assertDontSee('Delete Session');
            $this->postJson('/api/notifications/log', ['title' => 'First', 'message' => 'Notice'])->assertOk();
            $email = str_repeat('x', 55).'@example.test';
            $this->post('/student/settings/edit', [
                'name' => 'Creator', 'email' => $email, 'Tele' => '01234567890',
                'address' => 'Campus',
            ])->assertSessionHas('user', $email);
            $this->assertSame($hash, DB::table('student')->where('sid', $creator->sid)->value('spassword'));
            $this->getJson('/api/notifications')->assertOk()->assertJsonPath('notifications.0.user_id', $email);
            $this->assertLessThanOrEqual(50, strlen(DB::table('web_notifications')->value('user_id')));

            try {
                $service->deleteSession($creator, $id);
                $this->fail('Another student has an appointment.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
            $service->cancel($other, DB::table('appointment')->sole()->appoid);
            $service->deleteSession($creator, $id);
            $this->assertDatabaseCount('schedule_creators', 0);
            $this->assertDatabaseCount('schedule', 0);

            // Exercise the new tables with actual relational key types and strict SQL.
            DB::table('webuser')->insert([
                ['email' => 'faculty@example.test', 'usertype' => 'f'],
                ['email' => 'dean@example.test', 'usertype' => 'a'],
            ]);
            DB::table('admin')->insert(['aemail' => 'dean@example.test', 'apassword' => $hash]);
            config(['college.dean' => 'dean@example.test', 'college.support' => true]);
            $this->get('/student/faculty')->assertOk();
            $this->post('/student/messages', ['with' => $faculty, 'body' => 'Test message'])->assertSessionHas('success');
            $this->post('/student/concerns', [
                'channel' => 'dean', 'category' => 'Other', 'body' => 'Restricted fixture',
            ])->assertSessionHas('success');
            $case = DB::table('concerns')->sole()->id;
            RoleSession::start(RoleSession::find('faculty@example.test', 'f'), 'f');
            $this->get('/faculty/schedule')->assertOk()->assertSeeText('No sessions found');
            $this->get('/faculty/messages?with='.$creator->sid)->assertOk()->assertSee('Test message');
            $this->get('/faculty/concerns?id='.$case)->assertNotFound();
            $this->get('/faculty/consultations')->assertOk();
            RoleSession::start(RoleSession::find('dean@example.test', 'a'), 'a');
            $this->get('/admin/dashboard')->assertOk()->assertSeeText('Confidential (1)');
            $this->get('/admin/appointment')->assertOk()->assertSeeText('No appointments found');
            $this->get('/admin/concerns?id='.$case)->assertOk()->assertSee('Restricted fixture');
            $this->get('/admin/reports')->assertOk()->assertDontSee('Restricted fixture');
            $this->get('/admin/reports?period=semester')->assertOk()
                ->assertViewHas('summary', fn ($summary) => $summary['Confidential'] === 1)
                ->assertViewHas('trends', fn ($rows) => array_column($rows, 'total') === [1, 0, 0, 0, 0, 0]);
            $this->get('/admin/accounts')->assertOk();
            $this->post('/admin/announcements', [
                'action'=>'publish', 'title'=>'Fixture', 'body'=>'Notice', 'audience'=>'all',
            ])->assertSessionHas('success');

            config(['college.support' => 'managed']);
            $this->get('/admin/settings')->assertOk()->assertSeeText('Enable support');
            $this->post('/admin/settings', ['setting' => 'support', 'enabled' => 1, 'approval' => 1])
                ->assertSessionHas('success');
            $this->get("/admin/concerns?id=$case")->assertOk();
            RoleSession::start(RoleSession::find($email, 's'), 's');
            $this->assertTrue($service->create($creator, [
                'docid' => $faculty, 'title' => 'Review', 'nop' => 1, 'date' => date('Y-m-d', strtotime('+1 day')), 'time' => '09:00',
            ]));
            $this->assertNull($service->book($creator, DB::table('schedule')->sole()->scheduleid));
            $this->get('/student/consultations')->assertOk()->assertSeeText('Ask about this consultation');
            RoleSession::start(RoleSession::find('faculty@example.test', 'f'), 'f');
            $this->get('/faculty/student?search=Creator')->assertOk()->assertSeeText('Creator')
                ->assertSee(route('faculty.messages', ['with' => $creator->sid]));
            $this->get('/faculty/consultations?sid='.$creator->sid)->assertOk()->assertSeeText('Review');
        } finally {
            DB::rollBack();
        }
    }
}
