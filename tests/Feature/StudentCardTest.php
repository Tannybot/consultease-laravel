<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\ConsultEaseTestCase;

class StudentCardTest extends ConsultEaseTestCase
{
    public function test_settings_and_expanded_card_always_show_the_signed_in_student(): void
    {
        DB::table('student')->where('sid', 1)->update([
            'sname' => 'Test <Student>', 'sdob' => '2001-01-01', 'saddress' => 'Test campus',
        ]);
        $this->asRole('s')->get('/student/settings?id=2')->assertOk()
            ->assertSee('Test <Student>')->assertSeeText('s1@example.test')
            ->assertSeeText('Not provided')->assertSeeText('CE00')->assertDontSeeText('Test campus')
            ->assertDontSeeText('CE01')->assertDontSee('s2@example.test');
        $this->get('/student/settings?action=view&id=2')->assertOk()
            ->assertSee('class="popup campus-profile"', false)
            ->assertSeeText('CE00')->assertSeeText('2001-01-01')->assertSeeText('Test campus')
            ->assertDontSeeText('CE01')->assertDontSee('s2@example.test');
    }

    public function test_the_same_card_is_available_to_the_student_and_authorized_admin(): void
    {
        DB::table('student')->where('sid', 2)->update([
            'profile_pic' => 'profile_pictures/example.png', 'stel' => '01234567890',
        ]);
        $this->asRole('s', 2)->get('/student/settings')->assertOk()
            ->assertSeeText('CE01')->assertSeeText('01234567890')->assertDontSeeText('CE00');
        $this->get('/admin/student?action=view&id=1')->assertForbidden();
        $this->asRole('a')->get('/admin/student?action=view&id=2')->assertOk()
            ->assertSeeText('S-2')->assertSeeText('CE01')->assertDontSeeText('CE00')
            ->assertSee('storage/profile_pictures/example.png')->assertSeeText('01234567890');
        $this->asRole('f')->get('/faculty/settings')->assertOk()->assertDontSee('Student ID card');
        $this->get('/student/settings?action=view&id=2')->assertForbidden();
    }
}
