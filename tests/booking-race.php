<?php

// Only for an empty, freshly migrated, disposable local MySQL database.
use App\Models\Student\Student;
use App\Services\Scheduling;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (!$app->environment('testing') || getenv('CONSULTEASE_TEST_ENGINE') !== 'mysql'
    || config('database.default') !== 'mysql' || config('database.connections.mysql.url')
    || config('database.connections.mysql.host') !== '127.0.0.1'
    || config('database.connections.mysql.database') !== 'consultease_checks'
    || config('database.connections.mysql.unix_socket')) {
    throw new RuntimeException('Disposable local MySQL only.');
}
if (isset($argv[1])) {
    $student = Student::findOrFail((int) $argv[1]);
    $barrier = $argv[3];
    touch($barrier.'.'.$argv[1]);
    $deadline = microtime(true) + 15;
    while (!file_exists($barrier) && microtime(true) < $deadline) {
        usleep(10000);
    }
    if (!file_exists($barrier)) {
        throw new RuntimeException('No second participant.');
    }
    echo app(Scheduling::class)->book($student, (int) $argv[2]) ?? 'reserved';
    exit;
}
foreach (['student','faculty','schedule','appointment','webuser'] as $table) {
    if (DB::table($table)->exists()) {
        throw new RuntimeException('Expected empty tables.');
    }
}
$hash = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);
$facid = DB::table('faculty')->insertGetId(['facname' => 'Fixture','facemail' => 'f@example.test','facpassword' => $hash], 'facid');
$students = [];
foreach ([1, 2] as $i) {
    $students[] = DB::table('student')->insertGetId(['sname' => 'Fixture', 'spassword' => $hash, 'semail' => "s$i@example.test"], 'sid');
}
DB::table('faculty_availability')->insert([
    'facid' => $facid, 'day_of_week' => now()->addDay()->dayOfWeekIso, 'start_time' => '08:00', 'end_time' => '11:00',
]);
$slot = DB::table('schedule')->insertGetId(['facid' => $facid, 'title' => 'Fixture', 'nop' => 1,
    'scheduledate' => now()->addDay()->toDateString(), 'scheduletime' => '09:00'], 'scheduleid');
$barrier = storage_path('framework/testing/'.bin2hex(random_bytes(12)));
foreach ($students as $id) {
    $workers[$id] = new Process([PHP_BINARY, __FILE__, $id, $slot, $barrier]);
    $workers[$id]->start();
}
$deadline = microtime(true) + 15;
foreach ($workers as $id => $worker) {
    while (!file_exists($barrier.'.'.$id) && microtime(true) < $deadline) {
        usleep(10000);
    }
    if (!file_exists($barrier.'.'.$id)) {
        throw new RuntimeException('Worker did not reach the barrier.');
    }
}
touch($barrier);
foreach ($workers as $id => $worker) {
    $worker->wait();
    $results[] = trim($worker->getOutput());
    unlink($barrier.'.'.$id);
}
unlink($barrier);
sort($results);
if ($results !== ['This session is already full.', 'reserved'] || DB::table('appointment')->count() !== 1) {
    throw new RuntimeException('Race failed.');
}
echo "One seat, two processes, one reservation, one full response.\n";
