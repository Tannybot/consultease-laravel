<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_landing_page_shows_sign_in_and_registration(): void
    {
        $this->get('/')->assertOk()->assertSee('useremail')->assertSee(route('signup'));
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
