<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_landing_page_shows_sign_in_and_registration(): void
    {
        $this->get('/')->assertOk()->assertSee('useremail')->assertSee(route('signup'));
    }
}
