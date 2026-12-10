<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_user_can_logout(): void
    {
        // Arrange
        $user = User::factory()->create();

        $this->actingAs($user);

        // Act
        $response = $this->post('/logout');

        // Assert
        $response->assertStatus(302);

        $this->assertGuest();
    }

    public function test_user_is_redirected_to_login_after_logout(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $response = $this->actingAs($user)
            ->post('/logout');

        // Assert
        $response->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_user_cannot_access_admin_after_logout(): void
    {
        // Arrange
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin')->assertOk();

        // Act
        $this->post('/logout')
            ->assertRedirect('/login');

        $response = $this->get('/admin');

        // Assert
        $response->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_guest_is_redirected_when_attempting_to_logout(): void
    {
        // Arrange
        $this->assertGuest();

        // Act
        $response = $this->post('/logout');

        // Assert
        $response->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_user_record_is_not_deleted_after_logout(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $response = $this->actingAs($user)
            ->post('/logout');

        // Assert
        $response->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]);

        $this->assertDatabaseCount('users', 1);

        $this->assertGuest();
    }

    public function test_session_is_invalidated_after_logout(): void
    {
        // Arrange
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->withSession([
            'test_session_key' => 'test_session_value',
        ]);

        $oldSessionId = session()->getId();

        // Act
        $response = $this->post('/logout');

        // Assert
        $response->assertRedirect('/login');
        $response->assertSessionMissing('test_session_key');

        $this->assertNotSame(
            $oldSessionId,
            session()->getId()
        );

        $this->assertGuest();
    }
}