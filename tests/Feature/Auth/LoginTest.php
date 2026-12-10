<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_login_page_is_displayed(): void
    {
        // Arrange

        // Act
        $response = $this->get('/login');

        // Assert
        $response->assertOk();
        $response->assertViewIs('auth.login');

        $this->assertGuest();
    }

    public function test_user_can_login(): void
    {
        // Arrange
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $data = [
            'email' => $user->email,
            'password' => 'password123',
        ];

        // Act
        $response = $this->post('/login', $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_without_email(): void
    {
        // Arrange
        $data = [
            'password' => 'password123',
        ];

        // Act
        $response = $this->from('/login')
            ->post('/login', $data);

        // Assert
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_user_cannot_login_with_invalid_email(): void
    {
        // Arrange
        $data = [
            'email' => 'invalid-email',
            'password' => 'password123',
        ];

        // Act
        $response = $this->from('/login')
            ->post('/login', $data);

        // Assert
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_user_cannot_login_without_password(): void
    {
        // Arrange
        $user = User::factory()->create();

        $data = [
            'email' => $user->email,
        ];

        // Act
        $response = $this->from('/login')
            ->post('/login', $data);

        // Assert
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['password']);

        $this->assertGuest();
    }

    public function test_user_cannot_login_with_nonexistent_email(): void
    {
        // Arrange
        $data = [
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ];

        // Act
        $response = $this->from('/login')
            ->post('/login', $data);

        // Assert
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_user_cannot_login_with_incorrect_password(): void
    {
        // Arrange
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $data = [
            'email' => $user->email,
            'password' => 'wrong-password',
        ];

        // Act
        $response = $this->from('/login')
            ->post('/login', $data);

        // Assert
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_user_can_login_with_uppercase_email(): void
    {
        // Arrange
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $data = [
            'email' => 'TEST@EXAMPLE.COM',
            'password' => 'password123',
        ];

        // Act
        $response = $this->post('/login', $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        // Arrange
        $user = User::factory()->create([
            'email' => 'rate-limit@example.com',
            'password' => Hash::make('password123'),
        ]);

        $data = [
            'email' => $user->email,
            'password' => 'wrong-password',
        ];

        // Act
        for ($i = 0; $i < 5; $i++) {
            $response = $this->from('/login')
                ->post('/login', $data);

            $response->assertRedirect('/login');
            $response->assertSessionHasErrors(['email']);
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        // Assert
        $response->assertStatus(429);

        $this->assertGuest();
    }

    public function test_user_can_login_after_rate_limit_expires(): void
    {
        // Arrange
        $user = User::factory()->create([
            'email' => 'rate-limit-expiry@example.com',
            'password' => Hash::make('password123'),
        ]);

        $data = [
            'email' => $user->email,
            'password' => 'wrong-password',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', $data);
        }

        $this->post('/login', $data)->assertStatus(429);

        // Act
        $this->travel(61)->seconds();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);

        $this->travelBack();
    }

    public function test_authenticated_user_is_redirected_from_login_page(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $response = $this->actingAs($user)
            ->get('/login');

        // Assert
        $response->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_user_is_redirected_from_register_page(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $response = $this->actingAs($user)
            ->get('/register');

        // Assert
        $response->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }
}