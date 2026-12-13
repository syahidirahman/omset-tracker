<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_is_disabled(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertNotFound();
    }

    public function test_forgot_password_request_is_disabled(): void
    {
        $response = $this->post('/forgot-password', ['email' => 'test@example.com']);

        $response->assertNotFound();
    }

    public function test_reset_password_screen_is_disabled(): void
    {
        $response = $this->get('/reset-password/fake-token');

        $response->assertNotFound();
    }

    public function test_reset_password_submission_is_disabled(): void
    {
        $response = $this->post('/reset-password', [
            'token' => 'fake-token',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertNotFound();
    }
}
