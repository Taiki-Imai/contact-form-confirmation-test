<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StoreContactTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/contacts';

    /**
     * 正常な入力データを生成
     */
    private function validData(): array
    {
        $category = Category::factory()->create();
        $tag = Tag::factory()->create();

        return [
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-1-1',
            'building' => 'テストビル301',
            'category_id' => $category->id,
            'detail' => '商品のお届けについて確認したいです。',
            'tag_ids' => [$tag->id],
        ];
    }

    /**
     * バリデーションエラーと未登録状態を検証
     */
    private function assertRegistrationFailed(
        TestResponse $response,
        string $field,
        string $message
    ): void {
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([$field])
            ->assertJsonPath(
                'errors.' . $field . '.0',
                $message
            );

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_guest_can_create_contact(): void
    {
        // Arrange
        $data = $this->validData();

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertCreated();

        $this->assertDatabaseCount('contacts', 1);
        $this->assertGuest();
    }

    public function test_contact_is_saved_with_correct_data(): void
    {
        // Arrange
        $data = $this->validData();

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertCreated();

        $contactId = $response->json('data.id');

        $this->assertNotNull($contactId);

        $this->assertDatabaseHas('contacts', [
            'id' => $contactId,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'gender' => $data['gender'],
            'email' => $data['email'],
            'tel' => $data['tel'],
            'address' => $data['address'],
            'building' => $data['building'],
            'category_id' => $data['category_id'],
            'detail' => $data['detail'],
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contactId,
            'tag_id' => $data['tag_ids'][0],
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 1);
    }

    public function test_response_has_correct_json_structure(): void
    {
        // Arrange
        $data = $this->validData();

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertCreated()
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
            ->assertJsonPath(
                'data.first_name',
                $data['first_name']
            )
            ->assertJsonPath(
                'data.last_name',
                $data['last_name']
            )
            ->assertJsonPath(
                'data.gender',
                $data['gender']
            )
            ->assertJsonPath(
                'data.email',
                $data['email']
            )
            ->assertJsonPath(
                'data.tel',
                $data['tel']
            )
            ->assertJsonPath(
                'data.address',
                $data['address']
            )
            ->assertJsonPath(
                'data.building',
                $data['building']
            )
            ->assertJsonPath(
                'data.detail',
                $data['detail']
            )
            ->assertJsonMissingPath('meta')
            ->assertJsonMissingPath('links');

        $contact = Contact::findOrFail(
            $response->json('data.id')
        );

        $response->assertJsonPath(
            'data.created_at',
            $contact->created_at->toJSON()
        )->assertJsonPath(
                'data.updated_at',
                $contact->updated_at->toJSON()
            );
    }

    public function test_category_information_is_returned(): void
    {
        // Arrange
        $data = $this->validData();

        $category = Category::factory()->create([
            'content' => '商品のお届けについて',
        ]);

        $data['category_id'] = $category->id;

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertCreated()
            ->assertJsonPath(
                'data.category.id',
                $category->id
            )
            ->assertJsonPath(
                'data.category.content',
                $category->content
            );

        $this->assertDatabaseHas('contacts', [
            'id' => $response->json('data.id'),
            'category_id' => $category->id,
        ]);
    }

    public function test_multiple_tags_are_attached(): void
    {
        // Arrange
        $data = $this->validData();

        $tags = Tag::factory()->count(3)->create();

        $data['tag_ids'] = $tags->pluck('id')->all();

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertCreated()
            ->assertJsonCount(3, 'data.tags');

        $contactId = $response->json('data.id');

        foreach ($tags as $tag) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contactId,
                'tag_id' => $tag->id,
            ]);
        }

        $this->assertDatabaseCount('contact_tag', 3);

        $expectedTags = $tags->map(function ($tag) {
            return [
                'id' => $tag->id,
                'name' => $tag->name,
            ];
        })->all();

        $this->assertEqualsCanonicalizing(
            $expectedTags,
            $response->json('data.tags')
        );
    }

    public function test_contact_can_be_created_with_required_fields_only(): void
    {
        // Arrange
        $data = $this->validData();

        unset($data['building'], $data['tag_ids']);

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertCreated()
            ->assertJsonPath('data.building', null)
            ->assertJsonPath('data.tags', []);

        $this->assertDatabaseHas('contacts', [
            'id' => $response->json('data.id'),
            'email' => $data['email'],
            'building' => null,
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_nullable_fields_accept_null(): void
    {
        // Arrange
        $data = $this->validData();

        $data['building'] = null;
        $data['tag_ids'] = null;

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertCreated()
            ->assertJsonPath('data.building', null)
            ->assertJsonPath('data.tags', []);

        $this->assertDatabaseHas('contacts', [
            'id' => $response->json('data.id'),
            'building' => null,
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_empty_tag_ids_array_is_accepted(): void
    {
        // Arrange
        $data = $this->validData();

        $data['tag_ids'] = [];

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertCreated()
            ->assertJsonPath('data.tags', []);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_duplicate_tag_ids_are_not_attached_twice(): void
    {
        // Arrange
        $data = $this->validData();

        $tagId = $data['tag_ids'][0];

        $data['tag_ids'] = [
            $tagId,
            $tagId,
            $tagId,
        ];

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertCreated()
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonPath('data.tags.0.id', $tagId);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $response->json('data.id'),
            'tag_id' => $tagId,
        ]);

        $this->assertDatabaseCount('contact_tag', 1);
    }

    public function test_required_fields_cannot_be_omitted(): void
    {
        // Arrange
        $data = [];

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'first_name',
                'last_name',
                'gender',
                'email',
                'tel',
                'address',
                'category_id',
                'detail',
            ])
            ->assertJsonMissingPath('errors.building')
            ->assertJsonMissingPath('errors.tag_ids');

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_invalid_email_format_returns_422(): void
    {
        // Arrange
        $data = $this->validData();

        $data['email'] = 'invalid-email';

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $this->assertRegistrationFailed(
            $response,
            'email',
            'メールアドレスはメール形式で入力してください'
        );
    }

    public function test_invalid_phone_number_returns_422(): void
    {
        // Arrange
        $data = $this->validData();

        $data['tel'] = '090-1234-5678';

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $this->assertRegistrationFailed(
            $response,
            'tel',
            '電話番号はハイフンなしの10〜11桁で入力してください'
        );
    }

    public function test_invalid_gender_returns_422(): void
    {
        // Arrange
        $data = $this->validData();

        $data['gender'] = 0;

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $this->assertRegistrationFailed(
            $response,
            'gender',
            '性別の値が不正です'
        );
    }

    public function test_nonexistent_category_id_returns_422(): void
    {
        // Arrange
        $data = $this->validData();

        $data['category_id'] = Category::max('id') + 1;

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $this->assertRegistrationFailed(
            $response,
            'category_id',
            '選択されたカテゴリーが存在しません'
        );
    }

    public function test_detail_over_120_characters_returns_422(): void
    {
        // Arrange
        $data = $this->validData();

        $data['detail'] = str_repeat('あ', 121);

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $this->assertRegistrationFailed(
            $response,
            'detail',
            'お問い合わせ内容は120文字以内で入力してください'
        );
    }

    public function test_tag_ids_must_be_an_array(): void
    {
        // Arrange
        $data = $this->validData();

        $data['tag_ids'] = $data['tag_ids'][0];

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $this->assertRegistrationFailed(
            $response,
            'tag_ids',
            'タグは配列で指定してください'
        );
    }

    public function test_nonexistent_tag_id_returns_422(): void
    {
        // Arrange
        $data = $this->validData();

        $data['tag_ids'] = [
            Tag::max('id') + 1,
        ];

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'tag_ids.0',
            ]);

        $this->assertSame(
            '選択されたタグが存在しません',
            $response->json('errors')['tag_ids.0'][0]
        );

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_mixed_valid_and_invalid_tag_ids_return_422(): void
    {
        // Arrange
        $data = $this->validData();

        $data['tag_ids'][] = Tag::max('id') + 1;

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'tag_ids.1',
            ]);

        $errors = $response->json('errors');

        $this->assertSame(
            '選択されたタグが存在しません',
            $errors['tag_ids.1'][0]
        );

        $this->assertArrayNotHasKey(
            'tag_ids.0',
            $errors
        );

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_validation_error_response_has_correct_json_structure(): void
    {
        // Arrange
        $data = $this->validData();

        $data['first_name'] = '';
        $data['email'] = 'invalid-email';

        // Act
        $response = $this->postJson(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertUnprocessable()
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'first_name',
                    'email',
                ],
            ])
            ->assertJsonPath(
                'errors.first_name.0',
                '姓を入力してください'
            )
            ->assertJsonPath(
                'errors.email.0',
                'メールアドレスはメール形式で入力してください'
            )
            ->assertJsonMissingPath('data');

        $this->assertIsString(
            $response->json('message')
        );

        $this->assertNotEmpty(
            $response->json('message')
        );

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_validation_error_returns_json_without_accept_header(): void
    {
        // Arrange
        $data = $this->validData();

        $data['first_name'] = '';

        // Act
        $response = $this->post(
            self::ENDPOINT,
            $data
        );

        // Assert
        $response->assertUnprocessable()
            ->assertHeader(
                'Content-Type',
                'application/json'
            )
            ->assertJsonValidationErrors([
                'first_name',
            ])
            ->assertJsonPath(
                'errors.first_name.0',
                '姓を入力してください'
            );

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }
}