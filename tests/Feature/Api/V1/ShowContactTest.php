<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowContactTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/contacts';

    public function test_guest_can_get_contact_detail(): void
    {
        // Arrange
        $contact = Contact::factory()->create();

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '/' . $contact->id
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.id', $contact->id);

        $this->assertGuest();
    }

    public function test_requested_contact_is_returned(): void
    {
        // Arrange
        Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '花子',
        ]);

        $target = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
        ]);

        Contact::factory()->create([
            'first_name' => '鈴木',
            'last_name' => '次郎',
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '/' . $target->id
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.id', $target->id)
            ->assertJsonPath('data.first_name', '山田')
            ->assertJsonPath('data.last_name', '太郎');
    }

    public function test_response_has_correct_json_structure(): void
    {
        // Arrange
        $contact = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-1-1',
            'building' => 'テストビル301',
            'detail' => '商品のお届けについて確認したいです。',
        ]);

        $tag = Tag::factory()->create();

        $contact->tags()->attach($tag->id);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '/' . $contact->id
        );

        // Assert
        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'category' => [
                        'id',
                        'content',
                    ],
                    'first_name',
                    'last_name',
                    'gender',
                    'email',
                    'tel',
                    'address',
                    'building',
                    'detail',
                    'tags' => [
                        '*' => [
                            'id',
                            'name',
                        ],
                    ],
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonPath('data.id', $contact->id)
            ->assertJsonPath('data.first_name', $contact->first_name)
            ->assertJsonPath('data.last_name', $contact->last_name)
            ->assertJsonPath('data.gender', $contact->gender)
            ->assertJsonPath('data.email', $contact->email)
            ->assertJsonPath('data.tel', $contact->tel)
            ->assertJsonPath('data.address', $contact->address)
            ->assertJsonPath('data.building', $contact->building)
            ->assertJsonPath('data.detail', $contact->detail)
            ->assertJsonPath(
                'data.created_at',
                $contact->created_at->toJSON()
            )
            ->assertJsonPath(
                'data.updated_at',
                $contact->updated_at->toJSON()
            )
            ->assertJsonMissingPath('meta')
            ->assertJsonMissingPath('links');
    }

    public function test_category_information_is_returned(): void
    {
        // Arrange
        $category = Category::factory()->create([
            'content' => '商品のお届けについて',
        ]);

        $contact = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '/' . $contact->id
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath(
                'data.category.id',
                $category->id
            )
            ->assertJsonPath(
                'data.category.content',
                $category->content
            );
    }

    public function test_multiple_tag_information_is_returned(): void
    {
        // Arrange
        $contact = Contact::factory()->create();

        $tag1 = Tag::factory()->create([
            'name' => '質問',
        ]);

        $tag2 = Tag::factory()->create([
            'name' => '要望',
        ]);

        $tag3 = Tag::factory()->create([
            'name' => 'その他',
        ]);

        $contact->tags()->attach([
            $tag1->id,
            $tag2->id,
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '/' . $contact->id
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(2, 'data.tags');

        $this->assertEqualsCanonicalizing(
            [
                [
                    'id' => $tag1->id,
                    'name' => $tag1->name,
                ],
                [
                    'id' => $tag2->id,
                    'name' => $tag2->name,
                ],
            ],
            $response->json('data.tags')
        );

        $this->assertNotContains(
            $tag3->id,
            array_column($response->json('data.tags'), 'id')
        );
    }

    public function test_contact_without_tags_returns_empty_array(): void
    {
        // Arrange
        $contact = Contact::factory()->create();

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '/' . $contact->id
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.tags', []);
    }

    public function test_contact_without_building_returns_null(): void
    {
        // Arrange
        $contact = Contact::factory()->create([
            'building' => null,
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '/' . $contact->id
        );

        // Assert
        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'building',
                ],
            ])
            ->assertJsonPath('data.building', null);
    }

    public function test_nonexistent_contact_returns_404(): void
    {
        // Arrange
        Contact::factory()->create();

        $nonexistentId = Contact::max('id') + 1;

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '/' . $nonexistentId
        );

        // Assert
        $response->assertNotFound();
    }

    public function test_nonexistent_contact_returns_custom_error_json(): void
    {
        // Arrange
        Contact::factory()->create();

        $nonexistentId = Contact::max('id') + 1;

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '/' . $nonexistentId
        );

        // Assert
        $response->assertNotFound()
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);
    }

    public function test_not_found_error_returns_json_without_accept_header(): void
    {
        // Arrange
        Contact::factory()->create();

        $nonexistentId = Contact::max('id') + 1;

        // Act
        $response = $this->get(
            self::ENDPOINT . '/' . $nonexistentId
        );

        // Assert
        $response->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);
    }
}