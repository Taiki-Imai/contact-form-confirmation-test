<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestroyContactTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/contacts';

    /**
     * 削除対象のお問い合わせを生成
     */
    private function createContact(): Contact
    {
        $contact = Contact::factory()->create();

        $tags = Tag::factory()->count(3)->create();

        $contact->tags()->attach(
            $tags->pluck('id')->all()
        );

        return $contact;
    }

    /**
     * 削除対象のURLを生成
     */
    private function endpoint(Contact $contact): string
    {
        return self::ENDPOINT . '/' . $contact->id;
    }

    public function test_guest_can_delete_contact(): void
    {
        // Arrange
        $contact = $this->createContact();

        // Act
        $response = $this->deleteJson(
            $this->endpoint($contact)
        );

        // Assert
        $response->assertNoContent();

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertGuest();
    }

    public function test_contact_is_deleted_from_database(): void
    {
        // Arrange
        $contact = $this->createContact();

        $this->assertDatabaseCount('contacts', 1);

        // Act
        $response = $this->deleteJson(
            $this->endpoint($contact)
        );

        // Assert
        $response->assertNoContent();

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseCount('contacts', 0);

        $this->assertNull(
            Contact::find($contact->id)
        );
    }

    public function test_response_body_is_empty(): void
    {
        // Arrange
        $contact = $this->createContact();

        // Act
        $response = $this->deleteJson(
            $this->endpoint($contact)
        );

        // Assert
        $response->assertNoContent(204);

        $this->assertSame(
            '',
            $response->getContent()
        );
    }

    public function test_contact_tag_relationships_are_deleted(): void
    {
        // Arrange
        $contact = $this->createContact();

        $tagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $this->assertDatabaseCount('contact_tag', 3);

        // Act
        $response = $this->deleteJson(
            $this->endpoint($contact)
        );

        // Assert
        $response->assertNoContent();

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        foreach ($tagIds as $tagId) {
            $this->assertDatabaseMissing('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tagId,
            ]);
        }

        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_related_tags_are_not_deleted(): void
    {
        // Arrange
        $contact = $this->createContact();

        $tags = $contact->tags()->get();

        // Act
        $response = $this->deleteJson(
            $this->endpoint($contact)
        );

        // Assert
        $response->assertNoContent();

        foreach ($tags as $tag) {
            $this->assertDatabaseHas('tags', [
                'id' => $tag->id,
                'name' => $tag->name,
            ]);
        }

        $this->assertDatabaseCount('tags', 3);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_related_category_is_not_deleted(): void
    {
        // Arrange
        $contact = $this->createContact();

        $category = Category::findOrFail(
            $contact->category_id
        );

        // Act
        $response = $this->deleteJson(
            $this->endpoint($contact)
        );

        // Assert
        $response->assertNoContent();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'content' => $category->content,
        ]);

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_only_requested_contact_is_deleted(): void
    {
        // Arrange
        $target = $this->createContact();

        $otherContact = Contact::factory()->create([
            'category_id' => $target->category_id,
        ]);

        $sharedTagIds = $target->tags()
            ->pluck('tags.id')
            ->all();

        $otherContact->tags()->attach($sharedTagIds);

        $originalAttributes = $otherContact
            ->fresh()
            ->getRawOriginal();

        $this->assertDatabaseCount('contacts', 2);
        $this->assertDatabaseCount('contact_tag', 6);

        // Act
        $response = $this->deleteJson(
            $this->endpoint($target)
        );

        // Assert
        $response->assertNoContent();

        $this->assertDatabaseMissing('contacts', [
            'id' => $target->id,
        ]);

        $currentAttributes = $otherContact
            ->fresh()
            ->getRawOriginal();

        ksort($originalAttributes);
        ksort($currentAttributes);

        $this->assertSame(
            $originalAttributes,
            $currentAttributes
        );

        foreach ($sharedTagIds as $tagId) {
            $this->assertDatabaseMissing('contact_tag', [
                'contact_id' => $target->id,
                'tag_id' => $tagId,
            ]);

            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $otherContact->id,
                'tag_id' => $tagId,
            ]);

            $this->assertDatabaseHas('tags', [
                'id' => $tagId,
            ]);
        }

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 3);
        $this->assertDatabaseCount('tags', 3);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_contact_without_tags_can_be_deleted(): void
    {
        // Arrange
        $contact = Contact::factory()->create();

        $this->assertDatabaseCount('contact_tag', 0);

        // Act
        $response = $this->deleteJson(
            $this->endpoint($contact)
        );

        // Assert
        $response->assertNoContent();

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_nonexistent_contact_returns_404(): void
    {
        // Arrange
        $contact = $this->createContact();

        $nonexistentId = Contact::max('id') + 1;

        // Act
        $response = $this->deleteJson(
            self::ENDPOINT . '/' . $nonexistentId
        );

        // Assert
        $response->assertNotFound()
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
    }

    public function test_already_deleted_contact_returns_404(): void
    {
        // Arrange
        $contact = $this->createContact();

        $url = $this->endpoint($contact);

        $this->deleteJson($url)
            ->assertNoContent();

        // Act
        $response = $this->deleteJson($url);

        // Assert
        $response->assertNotFound()
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_nonexistent_id_does_not_affect_existing_data(): void
    {
        // Arrange
        $contact = $this->createContact();

        $originalAttributes = $contact
            ->fresh()
            ->getRawOriginal();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $nonexistentId = Contact::max('id') + 1;

        // Act
        $response = $this->deleteJson(
            self::ENDPOINT . '/' . $nonexistentId
        );

        // Assert
        $response->assertNotFound();

        $currentAttributes = $contact
            ->fresh()
            ->getRawOriginal();

        ksort($originalAttributes);
        ksort($currentAttributes);

        $this->assertSame(
            $originalAttributes,
            $currentAttributes
        );

        $this->assertEqualsCanonicalizing(
            $originalTagIds,
            $contact->tags()
                ->pluck('tags.id')
                ->all()
        );

        foreach ($originalTagIds as $tagId) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tagId,
            ]);

            $this->assertDatabaseHas('tags', [
                'id' => $tagId,
            ]);
        }

        $this->assertDatabaseHas('categories', [
            'id' => $contact->category_id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 3);
        $this->assertDatabaseCount('tags', 3);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_not_found_returns_json_without_accept_header(): void
    {
        // Arrange
        $contact = $this->createContact();

        $nonexistentId = Contact::max('id') + 1;

        // Act
        $response = $this->delete(
            self::ENDPOINT . '/' . $nonexistentId
        );

        // Assert
        $response->assertNotFound()
            ->assertHeader(
                'Content-Type',
                'application/json'
            )
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 3);
    }
}