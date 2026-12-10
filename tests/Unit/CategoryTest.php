<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_has_many_contacts(): void
    {
        // Arrange
        $category = Category::factory()->create();

        Contact::factory()->count(3)->create([
            'category_id' => $category->id,
        ]);

        // Act
        $contacts = $category->contacts;

        // Assert
        $this->assertCount(3, $contacts);

        foreach ($contacts as $contact) {
            $this->assertEquals($category->id, $contact->category_id);
        }
    }
}