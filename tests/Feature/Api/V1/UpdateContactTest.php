<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class UpdateContactTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/contacts';

    /**
     * 更新対象のお問い合わせを生成
     */
    private function createContact(): Contact
    {
        $contact = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'before@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-1-1',
            'building' => '更新前ビル101',
            'detail' => '更新前のお問い合わせ内容です。',
        ]);

        $tags = Tag::factory()->count(2)->create();

        $contact->tags()->attach(
            $tags->pluck('id')->all()
        );

        return $contact;
    }

    /**
     * 正常な更新データを生成
     */
    private function validData(): array
    {
        $category = Category::factory()->create();
        $tag = Tag::factory()->create();

        return [
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'after@example.com',
            'tel' => '08098765432',
            'address' => '大阪府大阪市1-2-3',
            'building' => '更新後ビル202',
            'category_id' => $category->id,
            'detail' => '更新後のお問い合わせ内容です。',
            'tag_ids' => [$tag->id],
        ];
    }

    /**
     * 更新対象のURLを生成
     */
    private function endpoint(Contact $contact): string
    {
        return self::ENDPOINT . '/' . $contact->id;
    }

    /**
     * お問い合わせに紐付くタグを検証
     */
    private function assertContactTags(
        Contact $contact,
        array $expectedTagIds
    ): void {
        $actualTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $this->assertEqualsCanonicalizing(
            $expectedTagIds,
            $actualTagIds
        );

        $this->assertDatabaseCount(
            'contact_tag',
            count($expectedTagIds)
        );

        foreach ($expectedTagIds as $tagId) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tagId,
            ]);
        }
    }

    /**
     * 更新前のデータが維持されていることを検証
     */
    private function assertContactUnchanged(
        Contact $contact,
        array $originalTagIds
    ): void {
        $originalAttributes = $contact->getRawOriginal();
        $currentAttributes = $contact->fresh()->getRawOriginal();

        ksort($originalAttributes);
        ksort($currentAttributes);

        $this->assertSame(
            $originalAttributes,
            $currentAttributes
        );

        $this->assertContactTags(
            $contact,
            $originalTagIds
        );

        $this->assertDatabaseCount('contacts', 1);
    }

    /**
     * バリデーションエラーと未更新状態を検証
     */
    private function assertUpdateFailed(
        TestResponse $response,
        Contact $contact,
        array $originalTagIds,
        string $field,
        string $message
    ): void {
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([$field]);

        $errors = $response->json('errors');

        $this->assertSame(
            $message,
            $errors[$field][0]
        );

        $this->assertContactUnchanged(
            $contact,
            $originalTagIds
        );
    }

    public function test_guest_can_update_contact(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.id', $contact->id);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'email' => $data['email'],
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertGuest();
    }

    public function test_contact_is_updated_with_correct_data(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk();

        $this->assertDatabaseHas(
            'contacts',
            array_merge(
                ['id' => $contact->id],
                Arr::except($data, ['tag_ids'])
            )
        );

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
            'email' => 'before@example.com',
        ]);

        $this->assertDatabaseCount('contacts', 1);

        $this->assertContactTags(
            $contact,
            $data['tag_ids']
        );
    }

    public function test_response_contains_updated_contact_data(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $category = Category::findOrFail(
            $data['category_id']
        );

        $tag = Tag::findOrFail(
            $data['tag_ids'][0]
        );

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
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
            ->assertJsonPath(
                'data.category.id',
                $category->id
            )
            ->assertJsonPath(
                'data.category.content',
                $category->content
            )
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonPath(
                'data.tags.0.id',
                $tag->id
            )
            ->assertJsonPath(
                'data.tags.0.name',
                $tag->name
            )
            ->assertJsonMissingPath('meta')
            ->assertJsonMissingPath('links');

        $updatedContact = $contact->fresh();

        $response->assertJsonPath(
            'data.created_at',
            $updatedContact->created_at->toJSON()
        )->assertJsonPath(
                'data.updated_at',
                $updatedContact->updated_at->toJSON()
            );
    }

    public function test_only_requested_contact_is_updated(): void
    {
        // Arrange
        $target = $this->createContact();
        $otherContact = $this->createContact();

        $originalAttributes = $otherContact->getRawOriginal();

        $originalTagIds = $otherContact->tags()
            ->pluck('tags.id')
            ->all();

        $data = $this->validData();

        // Act
        $response = $this->putJson(
            $this->endpoint($target),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.id', $target->id);

        $this->assertDatabaseHas('contacts', [
            'id' => $target->id,
            'email' => $data['email'],
        ]);

        $currentAttributes = $otherContact->fresh()->getRawOriginal();

        ksort($originalAttributes);
        ksort($currentAttributes);

        $this->assertSame(
            $originalAttributes,
            $currentAttributes
        );

        $this->assertEqualsCanonicalizing(
            $originalTagIds,
            $otherContact->tags()
                ->pluck('tags.id')
                ->all()
        );

        $this->assertEqualsCanonicalizing(
            $data['tag_ids'],
            $target->tags()
                ->pluck('tags.id')
                ->all()
        );

        $this->assertDatabaseCount('contacts', 2);

        $this->assertDatabaseCount(
            'contact_tag',
            count($originalTagIds) + count($data['tag_ids'])
        );
    }

    public function test_contact_category_can_be_changed(): void
    {
        // Arrange
        $contact = $this->createContact();
        $originalCategoryId = $contact->category_id;

        $data = $this->validData();

        $category = Category::findOrFail(
            $data['category_id']
        );

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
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

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'category_id' => $category->id,
        ]);

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
            'category_id' => $originalCategoryId,
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => $originalCategoryId,
        ]);
    }

    public function test_existing_tags_can_be_replaced(): void
    {
        // Arrange
        $contact = $this->createContact();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data = $this->validData();

        $newTags = Tag::factory()->count(2)->create();

        $data['tag_ids'] = $newTags->pluck('id')->all();

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(2, 'data.tags');

        $this->assertContactTags(
            $contact,
            $data['tag_ids']
        );

        $this->assertEqualsCanonicalizing(
            $data['tag_ids'],
            array_column($response->json('data.tags'), 'id')
        );

        foreach ($originalTagIds as $tagId) {
            $this->assertDatabaseMissing('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tagId,
            ]);

            $this->assertDatabaseHas('tags', [
                'id' => $tagId,
            ]);
        }
    }

    public function test_new_tag_can_be_added_to_existing_tags(): void
    {
        // Arrange
        $contact = $this->createContact();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data = $this->validData();

        $data['tag_ids'] = array_merge(
            $originalTagIds,
            $data['tag_ids']
        );

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(3, 'data.tags');

        $this->assertContactTags(
            $contact,
            $data['tag_ids']
        );

        $this->assertEqualsCanonicalizing(
            $data['tag_ids'],
            array_column($response->json('data.tags'), 'id')
        );
    }

    public function test_some_existing_tags_can_be_detached(): void
    {
        // Arrange
        $contact = $this->createContact();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data = $this->validData();

        $data['tag_ids'] = [
            $originalTagIds[0],
        ];

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonPath(
                'data.tags.0.id',
                $originalTagIds[0]
            );

        $this->assertContactTags(
            $contact,
            $data['tag_ids']
        );

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $originalTagIds[1],
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $originalTagIds[1],
        ]);
    }

    public function test_tags_can_be_added_to_contact_without_tags(): void
    {
        // Arrange
        $contact = Contact::factory()->create();
        $data = $this->validData();

        $this->assertDatabaseCount('contact_tag', 0);

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonPath(
                'data.tags.0.id',
                $data['tag_ids'][0]
            );

        $this->assertContactTags(
            $contact,
            $data['tag_ids']
        );
    }

    public function test_empty_tag_ids_array_detaches_all_tags(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $data['tag_ids'] = [];

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.tags', []);

        $this->assertContactTags($contact, []);
    }

    public function test_omitted_tag_ids_detach_all_tags(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        unset($data['tag_ids']);

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.tags', []);

        $this->assertContactTags($contact, []);
    }

    public function test_null_tag_ids_detach_all_tags(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $data['tag_ids'] = null;

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.tags', []);

        $this->assertContactTags($contact, []);
    }

    public function test_duplicate_tag_ids_are_not_attached_twice(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $tagId = $data['tag_ids'][0];

        $data['tag_ids'] = [
            $tagId,
            $tagId,
            $tagId,
        ];

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonPath('data.tags.0.id', $tagId);

        $this->assertContactTags(
            $contact,
            [$tagId]
        );
    }

    public function test_building_can_be_updated_to_null(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $data['building'] = null;

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.building', null);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'building' => null,
        ]);
    }

    public function test_omitted_building_preserves_existing_value(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalBuilding = $contact->building;

        unset($data['building']);

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath(
                'data.building',
                $originalBuilding
            );

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'building' => $originalBuilding,
            'email' => $data['email'],
        ]);
    }

    public function test_timestamps_are_correctly_updated(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalCreatedAt = $contact->created_at->copy();
        $originalUpdatedAt = $contact->updated_at->copy();

        $this->travel(1)->minutes();

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        $this->travelBack();

        // Assert
        $response->assertOk();

        $updatedContact = $contact->fresh();

        $this->assertTrue(
            $updatedContact->created_at->equalTo(
                $originalCreatedAt
            )
        );

        $this->assertTrue(
            $updatedContact->updated_at->greaterThan(
                $originalUpdatedAt
            )
        );

        $response->assertJsonPath(
            'data.created_at',
            $updatedContact->created_at->toJSON()
        )->assertJsonPath(
                'data.updated_at',
                $updatedContact->updated_at->toJSON()
            );
    }

    public function test_nonexistent_contact_returns_404(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $nonexistentId = Contact::max('id') + 1;

        // Act
        $response = $this->putJson(
            self::ENDPOINT . '/' . $nonexistentId,
            $data
        );

        // Assert
        $response->assertNotFound()
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);

        $this->assertContactUnchanged(
            $contact,
            $originalTagIds
        );
    }

    public function test_required_fields_cannot_be_omitted(): void
    {
        // Arrange
        $contact = $this->createContact();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data = [];

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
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

        $this->assertContactUnchanged(
            $contact,
            $originalTagIds
        );
    }

    public function test_invalid_email_format_returns_422(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data['email'] = 'invalid-email';

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $this->assertUpdateFailed(
            $response,
            $contact,
            $originalTagIds,
            'email',
            'メールアドレスはメール形式で入力してください'
        );
    }

    public function test_invalid_phone_number_returns_422(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data['tel'] = '090-1234-5678';

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $this->assertUpdateFailed(
            $response,
            $contact,
            $originalTagIds,
            'tel',
            '電話番号はハイフンなしの10〜11桁で入力してください'
        );
    }

    public function test_invalid_gender_returns_422(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data['gender'] = 0;

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $this->assertUpdateFailed(
            $response,
            $contact,
            $originalTagIds,
            'gender',
            '性別の値が不正です'
        );
    }

    public function test_nonexistent_category_id_returns_422(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data['category_id'] = Category::max('id') + 1;

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $this->assertUpdateFailed(
            $response,
            $contact,
            $originalTagIds,
            'category_id',
            '選択されたカテゴリーが存在しません'
        );
    }

    public function test_detail_over_120_characters_returns_422(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data['detail'] = str_repeat('あ', 121);

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $this->assertUpdateFailed(
            $response,
            $contact,
            $originalTagIds,
            'detail',
            'お問い合わせ内容は120文字以内で入力してください'
        );
    }

    public function test_tag_ids_must_be_an_array(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data['tag_ids'] = $data['tag_ids'][0];

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $this->assertUpdateFailed(
            $response,
            $contact,
            $originalTagIds,
            'tag_ids',
            'タグは配列で指定してください'
        );
    }

    public function test_nonexistent_tag_id_returns_422(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data['tag_ids'] = [
            Tag::max('id') + 1,
        ];

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $this->assertUpdateFailed(
            $response,
            $contact,
            $originalTagIds,
            'tag_ids.0',
            '選択されたタグが存在しません'
        );
    }

    public function test_mixed_valid_and_invalid_tag_ids_return_422(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data['tag_ids'][] = Tag::max('id') + 1;

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
            $data
        );

        // Assert
        $this->assertUpdateFailed(
            $response,
            $contact,
            $originalTagIds,
            'tag_ids.1',
            '選択されたタグが存在しません'
        );

        $this->assertArrayNotHasKey(
            'tag_ids.0',
            $response->json('errors')
        );
    }

    public function test_validation_error_response_has_correct_json_structure(): void
    {
        // Arrange
        $contact = $this->createContact();
        $data = $this->validData();

        $originalTagIds = $contact->tags()
            ->pluck('tags.id')
            ->all();

        $data['first_name'] = '';
        $data['email'] = 'invalid-email';

        // Act
        $response = $this->putJson(
            $this->endpoint($contact),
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

        $this->assertContactUnchanged(
            $contact,
            $originalTagIds
        );
    }
}