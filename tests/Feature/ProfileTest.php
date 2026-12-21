<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\ConsultEaseTestCase;

class ProfileTest extends ConsultEaseTestCase
{
    private function fields(string $email = 'updated@example.test'): array
    {
        return [
            'name' => 'Updated Profile', 'email' => $email, 'Tele' => '01234567890',
            'address' => 'Campus', 'spec' => 'Statistics',
        ];
    }

    private function newFaculty(): array
    {
        return $this->fields() + ['password' => $this->password, 'cpassword' => $this->password];
    }

    private function picture(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('avatar.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        ));
    }

    public function test_admin_uses_server_identity_and_rejects_stale_or_duplicate_edits(): void
    {
        $this->asRole('a')->post('/admin/faculty/edit', $this->fields() + [
            'id00' => 1, 'oldemail' => 's1@example.test',
        ])->assertStatus(409);
        $this->assertDatabaseHas('webuser', ['email' => 's1@example.test', 'usertype' => 's']);
        $this->post('/admin/faculty/edit', $this->fields('f2@example.test') + [
            'id00' => 1, 'password' => $this->password, 'cpassword' => $this->password,
        ])
            ->assertRedirect('/admin/faculty?action=edit&id=1&error=1')
            ->assertSessionHas('_old_input.email', 'f2@example.test')
            ->assertSessionMissing('_old_input.id00')->assertSessionMissing('_old_input.cpassword')
            ->assertSessionMissing('_old_input.password');
        $this->assertDatabaseCount('subject', 1);
        $this->postJson('/admin/faculty/edit', $this->fields())->assertJsonValidationErrors('id00');
        $this->post('/admin/faculty/edit', $this->fields() + ['id00' => 1, 'oldemail' => 'f1@example.test'])
            ->assertRedirect('/admin/faculty?action=edit&id=1&error=4');
        $this->assertDatabaseHas('faculty', ['facid' => 1, 'facemail' => 'updated@example.test']);
        $this->assertDatabaseMissing('webuser', ['email' => 'f1@example.test']);
        $this->assertDatabaseHas('webuser', ['email' => 'updated@example.test', 'usertype' => 'f']);
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_admin_creation_and_removal_are_scoped(): void
    {
        $this->asRole('a')->postJson('/admin/faculty/add', $this->fields())
            ->assertJsonValidationErrors(['password', 'cpassword']);
        $this->postJson('/admin/faculty/add', ['cpassword' => 'mismatch'] + $this->newFaculty())
            ->assertJsonValidationErrors('cpassword');
        $this->post('/admin/faculty/add', $this->newFaculty())
            ->assertRedirect('/admin/faculty?action=add&id=none&error=4');
        $this->post('/admin/faculty/add', $this->newFaculty())->assertRedirect('/admin/faculty?action=add&id=none&error=1');
        $this->assertDatabaseCount('faculty', 3);
        $schedule = $this->createSession();
        $this->addBooking($schedule);
        $this->asRole('a')->post('/admin/faculty/delete', ['id' => 1])->assertRedirect('/admin/faculty');
        foreach (['faculty_availability', 'appointment', 'schedule', 'schedule_creators'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseCount('faculty', 2);
        $this->assertDatabaseMissing('webuser', ['email' => 'f1@example.test']);
        $this->assertDatabaseHas('webuser', ['email' => 'f2@example.test']);
    }

    public function test_profile_edits_ignore_passwords_from_old_forms(): void
    {
        $replacement = bin2hex(random_bytes(16));
        foreach ([
            ['s', '/student/settings/edit', 'student', 'sid', 1, 'spassword'],
            ['f', '/faculty/settings/edit', 'faculty', 'facid', 1, 'facpassword'],
            ['a', '/admin/faculty/edit', 'faculty', 'facid', 2, 'facpassword'],
        ] as [$role, $path, $table, $key, $id, $column]) {
            $hash = DB::table($table)->where($key, $id)->value($column);
            $email = "edited-$role@example.test";
            $this->asRole($role)->post($path, $this->fields($email) + [
                'id00' => $id, 'password' => $replacement, 'cpassword' => $replacement,
            ])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('webuser', ['email' => $email]);
            $this->assertSame($hash, DB::table($table)->where($key, $id)->value($column));
        }
    }

    public function test_own_edit_rotates_session_keeps_history_and_rejects_bad_photos(): void
    {
        Storage::fake('public');
        $this->asRole('s');
        $this->postJson('/api/notifications/log', ['title' => 'Earlier', 'message' => 'First'])->assertOk();
        $this->postJson('/student/settings/edit', $this->fields() + [
            'profile_pic' => UploadedFile::fake()->createWithContent('avatar.png', 'invalid'),
        ])->assertJsonValidationErrors('profile_pic');
        $this->post('/student/settings/edit', $this->fields('f1@example.test') + ['profile_pic' => $this->picture()])
            ->assertSessionHas('user', 's1@example.test')
            ->assertSessionHas('_old_input.address', 'Campus')->assertSessionMissing('_old_input.spec')
            ->assertSessionMissing('_old_input.profile_pic')->assertSessionMissing('_old_input.password');
        $this->assertSame([], Storage::disk('public')->allFiles());
        $oldSession = session()->getId();
        $email = str_repeat('x', 55).'@example.test';
        $this->post('/student/settings/edit', $this->fields($email) + [
            'id' => 2, 'oldemail' => 's2@example.test', 'profile_pic' => $this->picture(),
        ])->assertSessionHas('user', $email);
        $this->assertNotSame($oldSession, session()->getId());
        $this->assertDatabaseHas('student', ['sid' => 2, 'semail' => 's2@example.test']);
        $record = DB::table('student')->where('sid', 1)->first();
        Storage::disk('public')->assertExists($record->profile_pic);
        $this->assertTrue(Hash::check($this->password, $record->spassword));
        $this->get('/student/settings')->assertOk()->assertSee($email);
        $this->postJson('/api/notifications/log', ['title' => 'Later', 'message' => 'Second'])->assertOk();
        $this->getJson('/api/notifications')->assertJsonPath('notifications.0.user_id', $email)
            ->assertJsonPath('notifications.1.title', 'Earlier')->assertJsonPath('unread_count', 2);
        $this->assertLessThanOrEqual(50, strlen(DB::table('web_notifications')->value('user_id')));
        $this->postJson('/api/notifications/read')->assertOk();
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 0);
    }

    public function test_failed_profile_write_rolls_back_identity_subject_history_and_new_upload(): void
    {
        Storage::fake('public');
        $this->asRole('f')->postJson('/api/notifications/log', ['title' => 'First', 'message' => 'Note']);
        DB::statement("CREATE TRIGGER reject_change BEFORE UPDATE ON faculty BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $this->post('/faculty/settings/edit', $this->fields() + ['profile_pic' => $this->picture()])
            ->assertStatus(500)->assertDontSee('updated@example.test')->assertDontSee('fixture');
        $this->assertDatabaseHas('webuser', ['email' => 'f1@example.test']);
        $this->assertDatabaseHas('web_notifications', ['user_id' => 'f1@example.test']);
        $this->assertDatabaseCount('subject', 1);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->get('/faculty/settings')->assertOk();
    }

    public function test_deleted_accounts_do_not_leave_inboxes_for_reissued_addresses(): void
    {
        $this->asRole('f')->post('/faculty/settings/edit', $this->fields() + ['id00' => 2])
            ->assertRedirect('/faculty/settings?action=edit&id=1&error=4');
        $this->postJson('/api/notifications/log', ['title' => 'Private', 'message' => 'Earlier'])->assertOk();
        $this->post('/faculty/settings/delete', ['id' => 2])->assertRedirect('/login')->assertSessionMissing('user');
        $this->assertDatabaseHas('faculty', ['facid' => 2]);
        $this->assertDatabaseCount('web_notifications', 1);
        $this->asRole('a')->post('/admin/faculty/add', $this->newFaculty());
        $this->post('/login', ['useremail' => 'updated@example.test', 'userpassword' => $this->password])
            ->assertRedirect('/faculty/dashboard');
        $this->getJson('/api/notifications')->assertJsonCount(0, 'notifications');
        $this->asRole('s')->post('/student/settings/delete', ['id' => 2])->assertRedirect('/login');
        $this->assertDatabaseMissing('student', ['sid' => 1]);
        $this->assertDatabaseHas('student', ['sid' => 2]);
    }

    public function test_bcrypt_limits_apply_to_bytes_and_reject_null_characters(): void
    {
        foreach ([str_repeat("\u{00e9}", 37), $this->password."\0"] as $password) {
            $this->asRole('a')->postJson('/admin/faculty/add', [
                'password' => $password, 'cpassword' => $password,
            ] + $this->fields())->assertJsonValidationErrors('password');
        }
    }
}
