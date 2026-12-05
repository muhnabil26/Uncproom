<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordStrengthIndicatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_register_page_renders_password_strength_indicator(): void
    {
        $response = $this->get(route('auth.register'));

        $response->assertOk();
        $response->assertSee('data-psw-for="password"', false);
        $response->assertSee('Kekuatan password', false);
        $response->assertSee('data-psw-bar', false);
        $response->assertSee('Lemah', false);
    }

    public function test_change_password_page_renders_password_strength_indicator(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);

        $response = $this->get(route('auth.change-password.edit'));

        $response->assertOk();
        $response->assertSee('data-psw-for="password"', false);
        $response->assertSee('Kekuatan password', false);
        $response->assertSee('data-psw-bar', false);
    }

    public function test_login_page_does_not_render_strength_indicator(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertDontSee('data-psw-for', false);
    }
}
