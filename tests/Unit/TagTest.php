<?php

namespace Tests\Unit;

use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_belongs_to_many_contacts(): void
    {
        // Arrange
        $tag = Tag::factory()->create();

        $contacts = Contact::factory()->count(3)->create();

        $tag->contacts()->attach($contacts->modelKeys());

        Contact::factory()->create();

        // Act
        $result = $tag->contacts;

        // Assert
        $this->assertCount(3, $result);

        $this->assertEqualsCanonicalizing(
            $contacts->modelKeys(),
            $result->modelKeys()
        );
    }
}