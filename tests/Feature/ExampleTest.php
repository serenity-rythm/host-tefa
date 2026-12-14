<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_redirects_guests_to_login_and_serves_tefa_joss_pages(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertStatus(200)->assertSee('TEFA JOSS');
        $this->get('/register')->assertStatus(404);
        $this->post('/register', [])->assertStatus(404);
    }
}
