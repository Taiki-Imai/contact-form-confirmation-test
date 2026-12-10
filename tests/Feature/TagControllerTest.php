<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_tag_can_be_created(): void
    {
        // Arrange
        $user = User::factory()->create();

        $data = [
            'name' => '新規タグ',
        ];

        // Act
        $response = $this->actingAs($user)
            ->post('/admin/tags', $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tags', $data);
        $this->assertDatabaseCount('tags', 1);
    }

    public function test_tag_cannot_be_created_without_name(): void
    {
        // Arrange
        $user = User::factory()->create();

        $data = [];

        // Act
        $response = $this->actingAs($user)
            ->from('/admin')
            ->post('/admin/tags', $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('tags', 0);
    }

    public function test_tag_cannot_be_created_with_name_over_50_characters(): void
    {
        // Arrange
        $user = User::factory()->create();

        $data = [
            'name' => str_repeat('あ', 51),
        ];

        // Act
        $response = $this->actingAs($user)
            ->from('/admin')
            ->post('/admin/tags', $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('tags', 0);
    }

    public function test_duplicate_tag_cannot_be_created(): void
    {
        // Arrange
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '既存タグ',
        ]);

        $data = [
            'name' => '既存タグ',
        ];

        // Act
        $response = $this->actingAs($user)
            ->from('/admin')
            ->post('/admin/tags', $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('tags', 1);

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '既存タグ',
        ]);
    }

    public function test_tag_edit_page_is_displayed(): void
    {
        // Arrange
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '編集対象タグ',
        ]);

        // Act
        $response = $this->actingAs($user)
            ->get('/admin/tags/' . $tag->id . '/edit');

        // Assert
        $response->assertOk();
        $response->assertViewIs('admin.tags.edit');

        $response->assertViewHas('tag', function ($actual) use ($tag) {
            return $actual->id === $tag->id
                && $actual->name === $tag->name;
        });
    }

    public function test_nonexistent_tag_edit_page_returns_not_found(): void
    {
        // Arrange
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        $nonexistentId = $tag->id + 1;

        // Act
        $response = $this->actingAs($user)
            ->get('/admin/tags/' . $nonexistentId . '/edit');

        // Assert
        $response->assertNotFound();
    }

    public function test_tag_can_be_updated(): void
    {
        // Arrange
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '変更前タグ',
        ]);

        $data = [
            'name' => '変更後タグ',
        ];

        // Act
        $response = $this->actingAs($user)
            ->put('/admin/tags/' . $tag->id, $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '変更後タグ',
        ]);

        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
            'name' => '変更前タグ',
        ]);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_tag_can_be_updated_without_changing_name(): void
    {
        // Arrange
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '既存タグ',
        ]);

        $data = [
            'name' => '既存タグ',
        ];

        // Act
        $response = $this->actingAs($user)
            ->put('/admin/tags/' . $tag->id, $data);

        // Assert
        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '既存タグ',
        ]);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_tag_cannot_be_updated_to_duplicate_name(): void
    {
        // Arrange
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '質問',
        ]);

        $anotherTag = Tag::factory()->create([
            'name' => '要望',
        ]);

        $data = [
            'name' => '要望',
        ];

        $editUrl = '/admin/tags/' . $tag->id . '/edit';

        // Act
        $response = $this->actingAs($user)
            ->from($editUrl)
            ->put('/admin/tags/' . $tag->id, $data);

        // Assert
        $response->assertRedirect($editUrl);
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '質問',
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $anotherTag->id,
            'name' => '要望',
        ]);

        $this->assertDatabaseCount('tags', 2);
    }

    public function test_tag_cannot_be_updated_without_name(): void
    {
        // Arrange
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '既存タグ',
        ]);

        $data = [];

        $editUrl = '/admin/tags/' . $tag->id . '/edit';

        // Act
        $response = $this->actingAs($user)
            ->from($editUrl)
            ->put('/admin/tags/' . $tag->id, $data);

        // Assert
        $response->assertRedirect($editUrl);
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '既存タグ',
        ]);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_tag_cannot_be_updated_with_name_over_50_characters(): void
    {
        // Arrange
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '既存タグ',
        ]);

        $data = [
            'name' => str_repeat('あ', 51),
        ];

        $editUrl = '/admin/tags/' . $tag->id . '/edit';

        // Act
        $response = $this->actingAs($user)
            ->from($editUrl)
            ->put('/admin/tags/' . $tag->id, $data);

        // Assert
        $response->assertRedirect($editUrl);
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '既存タグ',
        ]);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_updating_nonexistent_tag_returns_not_found(): void
    {
        // Arrange
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '既存タグ',
        ]);

        $nonexistentId = $tag->id + 1;

        $data = [
            'name' => '変更後タグ',
        ];

        // Act
        $response = $this->actingAs($user)
            ->put('/admin/tags/' . $nonexistentId, $data);

        // Assert
        $response->assertNotFound();

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '既存タグ',
        ]);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_tag_can_be_deleted(): void
    {
        // Arrange
        $user = User::factory()->create();
        $tag = Tag::factory()->create();
        $anotherTag = Tag::factory()->create();

        // Act
        $response = $this->actingAs($user)
            ->delete('/admin/tags/' . $tag->id);

        // Assert
        $response->assertRedirect('/admin');

        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $anotherTag->id,
        ]);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_tag_deletion_removes_contact_relationships(): void
    {
        // Arrange
        $user = User::factory()->create();

        $tag = Tag::factory()->create();
        $anotherTag = Tag::factory()->create();

        $contacts = Contact::factory()->count(2)->create();

        foreach ($contacts as $contact) {
            $contact->tags()->attach([
                $tag->id,
                $anotherTag->id,
            ]);
        }

        // Act
        $response = $this->actingAs($user)
            ->delete('/admin/tags/' . $tag->id);

        // Assert
        $response->assertRedirect('/admin');

        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
        ]);

        $this->assertDatabaseMissing('contact_tag', [
            'tag_id' => $tag->id,
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $anotherTag->id,
        ]);

        $this->assertDatabaseCount('tags', 1);
        $this->assertDatabaseCount('contacts', 2);
        $this->assertDatabaseCount('contact_tag', 2);

        foreach ($contacts as $contact) {
            $this->assertDatabaseHas('contacts', [
                'id' => $contact->id,
            ]);

            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $anotherTag->id,
            ]);
        }
    }

    public function test_deleting_nonexistent_tag_returns_not_found(): void
    {
        // Arrange
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        $nonexistentId = $tag->id + 1;

        // Act
        $response = $this->actingAs($user)
            ->delete('/admin/tags/' . $nonexistentId);

        // Assert
        $response->assertNotFound();

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
        ]);

        $this->assertDatabaseCount('tags', 1);
    }
}