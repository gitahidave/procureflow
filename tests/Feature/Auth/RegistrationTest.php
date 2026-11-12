<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'role' => 'supplier',
            'company_name' => 'Test Company',
            'phone_number' => '254712345678',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'name' => 'Test User',
            'role' => 'supplier',
            'company_name' => 'Test Company',
            'phone_number' => '254712345678',
            'email' => 'test@example.com',
        ]);
    }

    public function test_finance_admin_role_cannot_be_selected_during_registration(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'role' => 'finance_admin',
            'company_name' => 'Test Company',
            'phone_number' => '254712345678',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('role');
        $this->assertGuest();
    }
}
