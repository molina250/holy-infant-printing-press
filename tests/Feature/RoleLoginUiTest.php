<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RoleLoginUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_login_and_login_page_loads(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertStatus(200)->assertSee('HOLY INFANT PRINTING PRESS CO.')->assertSee('holy-infant-logo.png');
    }

    public function test_invalid_login_shows_error(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'owner@holyinfantpress.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_owner_can_login_and_view_executive_modules_only(): void
    {
        $this->post('/login', [
            'email' => 'owner@holyinfantpress.com',
            'password' => 'owner123',
        ])->assertRedirect('/dashboard');

        foreach (['/dashboard', '/customers', '/inventory', '/suppliers', '/reports', '/settings'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }

        // Owner should NOT access operational Cashier/Staff intake pages or add customers
        foreach (['/orders', '/pos', '/production'] as $uri) {
            $this->get($uri)->assertStatus(403);
        }
        $this->post('/customers', ['name' => 'Test', 'channel' => 'Walk-in'])->assertStatus(403);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_cashier_role_access_and_restrictions(): void
    {
        $this->post('/login', [
            'email' => 'cashier@holyinfantpress.com',
            'password' => 'cashier123',
        ])->assertRedirect('/dashboard');

        foreach (['/dashboard', '/orders', '/pos', '/production', '/customers'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }

        foreach (['/inventory', '/suppliers', '/reports', '/settings'] as $uri) {
            $this->get($uri)->assertStatus(403);
        }
    }

    public function test_staff_role_access_and_restrictions(): void
    {
        $this->post('/login', [
            'email' => 'staff@holyinfantpress.com',
            'password' => 'staff123',
        ])->assertRedirect('/dashboard');

        foreach (['/dashboard', '/production'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }

        foreach (['/orders', '/pos', '/customers', '/inventory', '/suppliers', '/reports', '/settings'] as $uri) {
            $this->get($uri)->assertStatus(403);
        }
    }

    public function test_inventory_role_access_and_restrictions(): void
    {
        $this->post('/login', [
            'email' => 'inventory@holyinfantpress.com',
            'password' => 'inventory123',
        ])->assertRedirect('/dashboard');

        foreach (['/dashboard', '/inventory', '/suppliers'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }

        foreach (['/orders', '/pos', '/production', '/customers', '/reports', '/settings'] as $uri) {
            $this->get($uri)->assertStatus(403);
        }
    }

    public function test_forgot_and_reset_password_flow_works_end_to_end(): void
    {
        $this->get('/forgot-password')->assertStatus(200)->assertSee('Forgot Password?');

        // Unknown email is rejected
        $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'nobody@holyinfantpress.com',
        ])->assertRedirect('/forgot-password')->assertSessionHasErrors('email');

        // Valid employee email sends encrypted reset link ONLY via email (never exposed on screen)
        Mail::fake();
        $res = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'cashier@holyinfantpress.com',
        ]);
        $res->assertRedirect('/forgot-password')
            ->assertSessionHas('status')
            ->assertSessionMissing('dev_reset_url');

        $resetUrl = null;
        Mail::assertSent(PasswordResetMail::class, function ($mail) use (&$resetUrl) {
            $resetUrl = $mail->resetUrl;
            return $mail->hasTo('cashier@holyinfantpress.com');
        });
        $this->assertNotNull($resetUrl);
        $this->get($resetUrl)->assertStatus(200)->assertSee('Set New Password');

        // Extract token from URL
        $path = parse_url($resetUrl, PHP_URL_PATH);
        $token = basename($path);

        // Submit new password
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'cashier@holyinfantpress.com',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect('/login')->assertSessionHas('status');

        // Old password no longer works
        $this->from('/login')->post('/login', [
            'email' => 'cashier@holyinfantpress.com',
            'password' => 'cashier123',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        // New password logs in successfully
        $this->post('/login', [
            'email' => 'cashier@holyinfantpress.com',
            'password' => 'newpass123',
        ])->assertRedirect('/dashboard');
    }

    public function test_all_roles_can_edit_profile_recovery_gmail_and_route_forgot_password(): void
    {
        // Cashier logs in, edits profile, registers a personal Gmail for recovery
        $this->post('/login', [
            'email' => 'cashier@holyinfantpress.com',
            'password' => 'cashier123',
        ])->assertRedirect('/dashboard');

        $this->get('/profile')->assertStatus(200)->assertSee('Registered Gmail (Password Recovery)');

        $this->post('/profile', [
            'name' => 'Ana Santos Updated',
            'contact_number' => '0917-222-3333',
            'recovery_email' => 'ana.santos@gmail.com',
        ])->assertRedirect()->assertSessionHas('success');

        $this->post('/logout');

        // Forgot Password using company login email routes the email to the registered Gmail!
        Mail::fake();
        $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'cashier@holyinfantpress.com',
        ])->assertRedirect('/forgot-password')->assertSessionHas('status');

        Mail::assertSent(PasswordResetMail::class, fn ($mail) => $mail->hasTo('ana.santos@gmail.com'));

        // Forgot Password using the registered Gmail directly also works!
        Mail::fake();
        $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'ana.santos@gmail.com',
        ])->assertRedirect('/forgot-password')->assertSessionHas('status');

        Mail::assertSent(PasswordResetMail::class, fn ($mail) => $mail->hasTo('ana.santos@gmail.com'));
    }
}
