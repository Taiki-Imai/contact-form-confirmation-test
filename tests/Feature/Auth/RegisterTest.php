<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function validData(): array
    {
        return [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }

    public function test_register_page_is_displayed(): void
    {
        // Arrange

        // Act
        $response = $this->get('/register');

        // Assert
        $response->assertOk();
        $response->assertViewIs('auth.register');
        $this->assertGuest();
    }

    public function test_user_can_register(): void
    {
        // Arrange
        $data = $this->validData();

        // Act
        $response = $this->post('/register', $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        $this->assertDatabaseCount('users', 1);

        $user = User::where('email', $data['email'])->firstOrFail();

        $this->assertAuthenticatedAs($user);
    }

    public function test_registered_password_is_hashed(): void
    {
        // Arrange
        $data = $this->validData();

        // Act
        $response = $this->post('/register', $data);

        // Assert
        $response->assertRedirect('/admin');

        $user = User::where('email', $data['email'])->firstOrFail();

        $this->assertNotSame(
            $data['password'],
            $user->password
        );

        $this->assertTrue(
            Hash::check($data['password'], $user->password)
        );
    }

    public function test_user_cannot_register_without_name(): void
    {
        // Arrange
        $data = $this->validData();
        unset($data['name']);

        // Act
        $response = $this->from('/register')
            ->post('/register', $data);

        // Assert
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_user_can_register_with_255_character_name(): void
    {
        // Arrange
        $data = $this->validData();
        $data['name'] = str_repeat('あ', 255);

        // Act
        $response = $this->post('/register', $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        $this->assertAuthenticated();
    }

    public function test_user_cannot_register_with_name_over_255_characters(): void
    {
        // Arrange
        $data = $this->validData();
        $data['name'] = str_repeat('あ', 256);

        // Act
        $response = $this->from('/register')
            ->post('/register', $data);

        // Assert
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_user_cannot_register_without_email(): void
    {
        // Arrange
        $data = $this->validData();
        unset($data['email']);

        // Act
        $response = $this->from('/register')
            ->post('/register', $data);

        // Assert
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_user_cannot_register_with_invalid_email(): void
    {
        // Arrange
        $data = $this->validData();
        $data['email'] = 'invalid-email';

        // Act
        $response = $this->from('/register')
            ->post('/register', $data);

        // Assert
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_user_cannot_register_with_duplicate_email(): void
    {
        // Arrange
        $data = $this->validData();

        $existingUser = User::factory()->create([
            'email' => $data['email'],
        ]);

        // Act
        $response = $this->from('/register')
            ->post('/register', $data);

        // Assert
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email']);

        $this->assertDatabaseCount('users', 1);

        $this->assertDatabaseHas('users', [
            'id' => $existingUser->id,
            'email' => $existingUser->email,
        ]);

        $this->assertGuest();
    }

    public function test_user_cannot_register_with_email_over_255_characters(): void
    {
        // Arrange
        $data = $this->validData();

        $data['email'] = str_repeat('a', 64)
            . '@'
            . str_repeat('b', 63)
            . '.'
            . str_repeat('c', 63)
            . '.'
            . str_repeat('d', 59)
            . '.com';

        // Act
        $response = $this->from('/register')
            ->post('/register', $data);

        // Assert
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_user_cannot_register_without_password(): void
    {
        // Arrange
        $data = $this->validData();

        unset(
            $data['password'],
            $data['password_confirmation']
        );

        // Act
        $response = $this->from('/register')
            ->post('/register', $data);

        // Assert
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['password']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_user_cannot_register_with_password_under_8_characters(): void
    {
        // Arrange
        $data = $this->validData();
        $data['password'] = '1234567';
        $data['password_confirmation'] = '1234567';

        // Act
        $response = $this->from('/register')
            ->post('/register', $data);

        // Assert
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['password']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_user_can_register_with_8_character_password(): void
    {
        // Arrange
        $data = $this->validData();
        $data['password'] = '12345678';
        $data['password_confirmation'] = '12345678';

        // Act
        $response = $this->post('/register', $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => $data['email'],
        ]);

        $this->assertAuthenticated();
    }

    public function test_user_cannot_register_without_password_confirmation(): void
    {
        // Arrange
        $data = $this->validData();
        unset($data['password_confirmation']);

        // Act
        $response = $this->from('/register')
            ->post('/register', $data);

        // Assert
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['password']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_user_cannot_register_when_password_confirmation_does_not_match(): void
    {
        // Arrange
        $data = $this->validData();
        $data['password_confirmation'] = 'different123';

        // Act
        $response = $this->from('/register')
            ->post('/register', $data);

        // Assert
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['password']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_email_is_converted_to_lowercase_when_registering(): void
    {
        // Arrange
        $data = $this->validData();
        $data['email'] = 'TEST@EXAMPLE.COM';

        // Act
        $response = $this->post('/register', $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
        ]);

        $user = User::firstOrFail();

        $this->assertSame('test@example.com', $user->email);
        $this->assertAuthenticatedAs($user);
    }
}