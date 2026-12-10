<?php

namespace Tests\Feature\Auth;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_authenticated_user_can_access_admin(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $response = $this->actingAs($user)
            ->get('/admin');

        // Assert
        $response->assertOk();
        $response->assertViewIs('admin.index');

        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_cannot_access_admin(): void
    {
        // Arrange
        $this->assertGuest();

        // Act
        $response = $this->get('/admin');

        // Assert
        $response->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_guest_cannot_view_contact_detail(): void
    {
        // Arrange
        $contact = Contact::factory()->create();

        // Act
        $response = $this->get(
            "/admin/contacts/{$contact->id}"
        );

        // Assert
        $response->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_guest_cannot_delete_contact(): void
    {
        // Arrange
        $contact = Contact::factory()->create();
        $tag = Tag::factory()->create();

        $contact->tags()->attach($tag->id);

        // Act
        $response = $this->delete(
            "/admin/contacts/{$contact->id}"
        );

        // Assert
        $response->assertRedirect('/login');

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag->id,
        ]);

        $this->assertGuest();
    }

    public function test_guest_cannot_create_tag(): void
    {
        // Arrange
        $data = [
            'name' => '新規タグ',
        ];

        // Act
        $response = $this->post('/admin/tags', $data);

        // Assert
        $response->assertRedirect('/login');

        $this->assertDatabaseMissing('tags', [
            'name' => $data['name'],
        ]);

        $this->assertDatabaseCount('tags', 0);

        $this->assertGuest();
    }

    public function test_guest_cannot_access_tag_edit_page(): void
    {
        // Arrange
        $tag = Tag::factory()->create();

        // Act
        $response = $this->get(
            "/admin/tags/{$tag->id}/edit"
        );

        // Assert
        $response->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_guest_cannot_update_tag(): void
    {
        // Arrange
        $tag = Tag::factory()->create([
            'name' => '変更前のタグ',
        ]);

        $data = [
            'name' => '変更後のタグ',
        ];

        // Act
        $response = $this->put(
            "/admin/tags/{$tag->id}",
            $data
        );

        // Assert
        $response->assertRedirect('/login');

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '変更前のタグ',
        ]);

        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
            'name' => '変更後のタグ',
        ]);

        $this->assertGuest();
    }

    public function test_guest_cannot_delete_tag(): void
    {
        // Arrange
        $tag = Tag::factory()->create();
        $contact = Contact::factory()->create();

        $contact->tags()->attach($tag->id);

        // Act
        $response = $this->delete(
            "/admin/tags/{$tag->id}"
        );

        // Assert
        $response->assertRedirect('/login');

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
        ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag->id,
        ]);

        $this->assertGuest();
    }

    public function test_guest_can_access_contact_form(): void
    {
        // Arrange
        $this->assertGuest();

        // Act
        $response = $this->get('/');

        // Assert
        $response->assertOk();
        $response->assertViewIs('contact.index');

        $this->assertGuest();
    }

    public function test_guest_can_access_thanks_page(): void
    {
        // Arrange
        $this->assertGuest();

        // Act
        $response = $this->get('/thanks');

        // Assert
        $response->assertOk();
        $response->assertViewIs('contact.thanks');

        $this->assertGuest();
    }

    public function test_user_is_redirected_to_intended_page_after_login(): void
    {
        // Arrange
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $contact = Contact::factory()->create();

        $intendedUrl = "/admin/contacts/{$contact->id}";

        $this->get($intendedUrl)
            ->assertRedirect('/login');

        // Act
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        // Assert
        $response->assertRedirect($intendedUrl);

        $this->assertAuthenticatedAs($user);
    }
}