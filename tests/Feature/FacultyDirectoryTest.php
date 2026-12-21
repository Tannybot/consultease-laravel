<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\ConsultEaseTestCase;

class FacultyDirectoryTest extends ConsultEaseTestCase
{
    public function test_faculty_settings_and_profile_show_only_the_signed_in_faculty_card(): void
    {
        DB::table('faculty')->where('facid', 1)->update([
            'facname' => 'Test <Faculty>', 'factel' => '01234567890', 'profile_pic' => 'profile_pictures/example.png',
        ]);
        $this->asRole('f');
        foreach (['/faculty/settings?id=2', '/faculty/settings?action=view&id=2'] as $path) {
            $this->get($path)->assertOk()->assertSee('Faculty ID card')->assertSee('Test <Faculty>')
                ->assertSeeText('F-1')->assertSeeText('Biology')->assertSeeText('F-FA00')
                ->assertSeeText('f1@example.test')->assertSeeText('01234567890')
                ->assertSee('storage/profile_pictures/example.png')
                ->assertDontSee('f2@example.test')->assertDontSeeText('F-FA01')->assertDontSee('profile-art');
        }
        DB::table('faculty')->where('facid', 2)->update(['subject' => null, 'factel' => '01234567890']);
        $this->asRole('f', 2)->get('/faculty/settings?action=view&id=1')->assertOk()
            ->assertSeeText('F-FA01')->assertSeeText('Not provided')->assertDontSee('Biology');
        $this->asRole('s')->get('/faculty/settings?action=view&id=1')->assertForbidden();
    }

    public function test_directory_search_matches_subjects_and_lists_consultation_days(): void
    {
        DB::table('faculty')->where('facid', 2)->update(['subject' => null]);
        DB::table('faculty_availability')->insert([
            'facid' => 1, 'day_of_week' => 3, 'start_time' => '09:00', 'end_time' => '11:00',
        ]);
        $this->asRole('s')->get('/student/faculty')->assertOk()
            ->assertSeeText('No subject listed')->assertSeeText('No hours posted')
            ->assertSee('data-days="3"', false)->assertDontSee('F-FA00');
        foreach (['Biol', 'Faculty 1', 'f1@example.test'] as $search) {
            $this->post('/student/faculty', compact('search'))->assertOk()
                ->assertSee('Faculty 1')->assertSee('Biology')->assertDontSee('Faculty 2');
        }
        $this->post('/student/faculty', ['search' => 'Unlisted'])->assertOk()->assertSeeText('No matches');
    }

    public function test_admin_directory_shares_the_cards_and_hours_but_keeps_management_actions(): void
    {
        DB::table('faculty')->where('facid', 2)->update(['subject' => null]);
        DB::table('faculty_availability')->insert([
            ['facid' => 1, 'day_of_week' => 1, 'start_time' => '13:00', 'end_time' => '14:00'],
            ['facid' => 1, 'day_of_week' => 1, 'start_time' => '08:00', 'end_time' => '09:00'],
        ]);

        $url = '/admin/faculty?action=view&id=1';
        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];
        $this->asRole('s')->get($url, $ajax)->assertForbidden();
        $this->get('/student/faculty')->assertSeeText('Book Now')->assertDontSee('/admin/faculty');
        $this->asRole('a')->get('/admin/faculty')->assertOk()
            ->assertSeeText('Add New Faculty')->assertSee('data-days="1"', false)
            ->assertSeeText('No hours posted')->assertSeeText('No subject listed')
            ->assertSeeText('Edit')->assertSeeText('View')->assertSeeText('Remove')
            ->assertDontSee('/student/schedule')->assertDontSee('F-FA00');
        $this->post('/admin/faculty', ['search' => 'Biol'])->assertOk()
            ->assertViewHas('faculties', fn ($list) => $list->pluck('facid')->all() === [1]);
        $this->get($url)->assertOk()->assertSee('faculty-sheet')->assertSeeText('F-FA00');
        $this->get($url.'&name=Untrusted', $ajax)->assertOk()
            ->assertSee('Faculty ID card')->assertSeeText('F-FA00')->assertSeeText('Biology')
            ->assertSeeTextInOrder(['Monday', '08:00 – 09:00', '13:00 – 14:00'])
            ->assertSee(route('admin.faculty', ['action' => 'edit', 'id' => 1, 'error' => 0]))
            ->assertDontSee('Untrusted')->assertDontSee('Faculty 2')->assertDontSee('/student/');
        $this->get('/admin/faculty?action=view&id=99', $ajax)->assertNotFound();
        $this->getJson('/admin/faculty?action=view&id[]=1')->assertJsonValidationErrors('id');
    }

    public function test_availability_card_shows_only_the_selected_profile_and_ordered_intervals(): void
    {
        DB::table('faculty')->where('facid', 1)->update([
            'facname' => 'Test <Faculty>', 'factel' => '01234567890', 'profile_pic' => 'profile_pictures/example.png',
        ]);
        $intervals = [
            [1, 3, '13:00:30', '14:00:30'],
            [1, 1, '11:30', '12:30'],
            [1, 1, '08:00:00', '09:45:00'],
            [2, 1, '17:00', '18:00'],
        ];
        foreach ($intervals as [$faculty, $day, $start, $end]) {
            DB::table('faculty_availability')->insert([
                'facid' => $faculty, 'day_of_week' => $day, 'start_time' => $start, 'end_time' => $end,
            ]);
        }
        $url = '/student/faculty?action=availability&id=1&name=Untrusted';
        $this->asRole('s')->get($url)->assertOk()->assertSeeText('F-FA00')->assertDontSee('Untrusted');
        $this->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('Faculty ID card')->assertSee('Test <Faculty>')->assertDontSee('Untrusted')
            ->assertSeeText('F-1')->assertSeeText('F-FA00')->assertSeeText('Biology')
            ->assertSee('storage/profile_pictures/example.png')->assertSeeText('01234567890')
            ->assertSeeTextInOrder(['Monday', '08:00 – 09:45', '11:30 – 12:30', 'Wednesday', '13:00:30 – 14:00:30'])
            ->assertDontSee('Faculty 2')->assertDontSee('f2@example.test')->assertDontSee('17:00')
            ->assertSee('name="docid" value="1"', false);
        DB::table('faculty')->where('facid', 1)->update(['facname' => 'Renamed Faculty']);
        $this->get('/student/faculty?action=view&id=1')->assertOk()
            ->assertSeeText('Renamed Faculty')->assertSeeText('F-FA00');
    }

    public function test_unpublished_hours_missing_records_and_role_boundaries(): void
    {
        $url = '/student/faculty?action=availability';
        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];
        $this->get($url.'&id=1')->assertRedirect('/login');
        $this->asRole('f')->get($url.'&id=1', $ajax)->assertForbidden();
        $this->asRole('a')->get($url.'&id=1')->assertForbidden();
        $this->asRole('s')->get($url.'&id=2', $ajax)->assertOk()->assertSeeText('F-FA01')
            ->assertSeeText('No availability set.')->assertDontSee('F-FA00');
        $this->get($url)->assertNotFound();
        $this->get($url.'&id=99', $ajax)->assertNotFound();
        $this->getJson($url.'&id[]=1')->assertJsonValidationErrors('id');
    }

    public function test_session_links_filter_by_faculty_even_for_identical_names(): void
    {
        $this->createSession();
        DB::table('faculty')->where('facid', 2)->update(['facname' => 'Faculty 1']);
        DB::table('schedule')->insert([
            'facid' => 2, 'title' => 'Other class', 'scheduledate' => $this->scheduleInput()['date'],
            'scheduletime' => '11:00', 'nop' => 2,
        ]);
        $this->post('/student/schedule', ['search' => 'Faculty 1', 'docid' => 1])->assertOk()
            ->assertViewHas('schedules', fn ($list) => $list->pluck('facid')->all() === [1]);
        $this->post('/student/schedule', ['search' => 'Faculty 1'])->assertOk()
            ->assertViewHas('schedules', fn ($list) => $list->count() === 2);
        $this->postJson('/student/schedule', ['docid' => []])->assertJsonValidationErrors('docid');
    }
}
