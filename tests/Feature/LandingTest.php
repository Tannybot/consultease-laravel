<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_landing_page_shows_sign_in_and_registration(): void
    {
        $this->get('/')->assertOk()->assertSeeText('Campus consultations made simple')
            ->assertSeeText('ConsultEase')->assertSee('useremail')->assertSee(route('signup'))
            ->assertSee(route('about'))->assertSee('href="#student"', false)
            ->assertSee('href="#faculty"', false)->assertSee('href="#faq"', false);
    }

    public function test_about_page_is_public_and_links_to_the_original_guides(): void
    {
        $this->get('/about')->assertOk()->assertSeeText('Meet the developer')
            ->assertSeeText('Biographical Profile')->assertSeeText('About ConsultEase')
            ->assertSee('img/developer.webp')->assertSee('img/ccis-seal.webp')
            ->assertSee(url('/').'#student-1')->assertSee(url('/').'#faculty-3')
            ->assertSeeText('Sign in')->assertDontSee('/dashboard');
    }

    public function test_role_choice_only_passes_a_validated_email_to_the_registration_form(): void
    {
        foreach (['student', 'faculty'] as $role) {
            $this->post('/signup/role', [
                'role' => $role, 'newemail' => 'entry@example.test', 'extra' => 'discard',
            ])->assertRedirect('/signup/'.$role)->assertSessionHas('_old_input', ['newemail' => 'entry@example.test']);
        }
        $this->postJson('/signup/role', ['role' => 'student', 'newemail' => 'invalid'])
            ->assertJsonValidationErrors('newemail');
    }
}
