<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexContactTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/contacts';

    public function test_guest_can_get_contacts(): void
    {
        // Arrange
        Contact::factory()->count(3)->create();

        // Act
        $response = $this->getJson(self::ENDPOINT);

        // Assert
        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3);

        $this->assertGuest();
    }

    public function test_response_has_correct_json_structure(): void
    {
        // Arrange
        $contact = Contact::factory()->create();
        $tag = Tag::factory()->create();

        $contact->tags()->attach($tag->id);

        // Act
        $response = $this->getJson(self::ENDPOINT);

        // Assert
        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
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
                ],
                'links' => [
                    'first',
                    'last',
                    'prev',
                    'next',
                ],
                'meta' => [
                    'current_page',
                    'from',
                    'last_page',
                    'links',
                    'path',
                    'per_page',
                    'to',
                    'total',
                ],
            ])
            ->assertJsonPath('data.0.id', $contact->id)
            ->assertJsonPath('data.0.first_name', $contact->first_name)
            ->assertJsonPath('data.0.last_name', $contact->last_name)
            ->assertJsonPath('data.0.gender', $contact->gender)
            ->assertJsonPath('data.0.email', $contact->email)
            ->assertJsonPath('data.0.tel', $contact->tel)
            ->assertJsonPath('data.0.address', $contact->address)
            ->assertJsonPath('data.0.building', $contact->building)
            ->assertJsonPath('data.0.detail', $contact->detail);
    }

    public function test_category_information_is_returned(): void
    {
        // Arrange
        $category = Category::factory()->create([
            'content' => '商品のお届けについて',
        ]);

        Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        // Act
        $response = $this->getJson(self::ENDPOINT);

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.0.category.id', $category->id)
            ->assertJsonPath(
                'data.0.category.content',
                $category->content
            );
    }

    public function test_tag_information_is_returned(): void
    {
        // Arrange
        $contact = Contact::factory()->create();

        $tag1 = Tag::factory()->create([
            'name' => '質問',
        ]);

        $tag2 = Tag::factory()->create([
            'name' => '要望',
        ]);

        $contact->tags()->attach([
            $tag1->id,
            $tag2->id,
        ]);

        // Act
        $response = $this->getJson(self::ENDPOINT);

        // Assert
        $response->assertOk()
            ->assertJsonCount(2, 'data.0.tags');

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
            $response->json('data.0.tags')
        );
    }

    public function test_contact_without_tags_returns_empty_array(): void
    {
        // Arrange
        Contact::factory()->create();

        // Act
        $response = $this->getJson(self::ENDPOINT);

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.0.tags', []);
    }

    public function test_contacts_can_be_searched_by_first_name(): void
    {
        // Arrange
        $target = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'target@example.com',
        ]);

        Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '花子',
            'email' => 'other@example.com',
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?' . http_build_query([
                'keyword' => '山',
            ])
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_contacts_can_be_searched_by_last_name(): void
    {
        // Arrange
        $target = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'target@example.com',
        ]);

        Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '花子',
            'email' => 'other@example.com',
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?' . http_build_query([
                'keyword' => '太',
            ])
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_contacts_can_be_searched_by_email(): void
    {
        // Arrange
        $target = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'target@example.com',
        ]);

        Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '花子',
            'email' => 'other@example.com',
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?keyword=target'
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_keyword_search_uses_or_conditions(): void
    {
        // Arrange
        $firstNameMatch = Contact::factory()->create([
            'first_name' => 'test山田',
            'last_name' => '太郎',
            'email' => 'first@example.com',
        ]);

        $lastNameMatch = Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => 'test花子',
            'email' => 'second@example.com',
        ]);

        $emailMatch = Contact::factory()->create([
            'first_name' => '鈴木',
            'last_name' => '次郎',
            'email' => 'test@example.com',
        ]);

        Contact::factory()->create([
            'first_name' => '田中',
            'last_name' => '一郎',
            'email' => 'other@example.com',
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?keyword=test'
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3);

        $this->assertEqualsCanonicalizing(
            [
                $firstNameMatch->id,
                $lastNameMatch->id,
                $emailMatch->id,
            ],
            array_column($response->json('data'), 'id')
        );
    }

    public function test_contacts_can_be_filtered_by_male_gender(): void
    {
        // Arrange
        $target = Contact::factory()->create([
            'gender' => 1,
        ]);

        Contact::factory()->create(['gender' => 2]);
        Contact::factory()->create(['gender' => 3]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?gender=1'
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.gender', 1);
    }

    public function test_contacts_can_be_filtered_by_female_gender(): void
    {
        // Arrange
        $target = Contact::factory()->create([
            'gender' => 2,
        ]);

        Contact::factory()->create(['gender' => 1]);
        Contact::factory()->create(['gender' => 3]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?gender=2'
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.gender', 2);
    }

    public function test_contacts_can_be_filtered_by_other_gender(): void
    {
        // Arrange
        $target = Contact::factory()->create([
            'gender' => 3,
        ]);

        Contact::factory()->create(['gender' => 1]);
        Contact::factory()->create(['gender' => 2]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?gender=3'
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.gender', 3);
    }

    public function test_contacts_can_be_filtered_by_category(): void
    {
        // Arrange
        $category = Category::factory()->create();
        $otherCategory = Category::factory()->create();

        $target = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        Contact::factory()->create([
            'category_id' => $otherCategory->id,
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?category_id=' . $category->id
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.category.id', $category->id);
    }

    public function test_contacts_can_be_filtered_by_date(): void
    {
        // Arrange
        $target = Contact::factory()->create([
            'created_at' => '2026-12-01 15:30:00',
        ]);

        Contact::factory()->create([
            'created_at' => '2026-11-30 23:59:59',
        ]);

        Contact::factory()->create([
            'created_at' => '2026-12-02 00:00:00',
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?date=2026-12-01'
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_contacts_can_be_filtered_by_multiple_conditions(): void
    {
        // Arrange
        $category = Category::factory()->create();
        $otherCategory = Category::factory()->create();

        $conditions = [
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'target@example.com',
            'gender' => 1,
            'category_id' => $category->id,
            'created_at' => '2026-12-01 12:00:00',
        ];

        $target = Contact::factory()->create($conditions);

        // キーワードのみ不一致
        Contact::factory()->create(array_merge(
            $conditions,
            ['first_name' => '佐藤']
        ));

        // 性別のみ不一致
        Contact::factory()->create(array_merge(
            $conditions,
            ['gender' => 2]
        ));

        // カテゴリのみ不一致
        Contact::factory()->create(array_merge(
            $conditions,
            ['category_id' => $otherCategory->id]
        ));

        // 日付のみ不一致
        Contact::factory()->create(array_merge(
            $conditions,
            ['created_at' => '2026-12-02 12:00:00']
        ));

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?' . http_build_query([
                'keyword' => '山田',
                'gender' => 1,
                'category_id' => $category->id,
                'date' => '2026-12-01',
            ])
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_search_returns_empty_data_when_no_contacts_match(): void
    {
        // Arrange
        Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'test@example.com',
        ]);

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?keyword=nonexistent'
        );

        // Assert
        $response->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    public function test_empty_database_returns_empty_data(): void
    {
        // Arrange
        $this->assertDatabaseCount('contacts', 0);

        // Act
        $response = $this->getJson(self::ENDPOINT);

        // Assert
        $response->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 20);
    }

    public function test_contacts_are_ordered_by_latest_created_at(): void
    {
        // Arrange
        $oldest = Contact::factory()->create([
            'created_at' => '2026-12-01 12:00:00',
        ]);

        $newest = Contact::factory()->create([
            'created_at' => '2026-12-03 12:00:00',
        ]);

        $middle = Contact::factory()->create([
            'created_at' => '2026-12-02 12:00:00',
        ]);

        // Act
        $response = $this->getJson(self::ENDPOINT);

        // Assert
        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $newest->id)
            ->assertJsonPath('data.1.id', $middle->id)
            ->assertJsonPath('data.2.id', $oldest->id);
    }

    public function test_default_pagination_returns_20_contacts(): void
    {
        // Arrange
        Contact::factory()->count(25)->create();

        // Act
        $response = $this->getJson(self::ENDPOINT);

        // Assert
        $response->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 2);

        $this->assertNotNull(
            $response->json('links.next')
        );

        $this->assertNull(
            $response->json('links.prev')
        );
    }

    public function test_per_page_parameter_changes_page_size(): void
    {
        // Arrange
        Contact::factory()->count(25)->create();

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?per_page=10'
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_page_parameter_returns_correct_page(): void
    {
        // Arrange
        $contacts = collect();

        for ($i = 1; $i <= 15; $i++) {
            $contacts->push(
                Contact::factory()->create([
                    'created_at' => now()->subMinutes($i),
                ])
            );
        }

        $expectedIds = $contacts
            ->slice(10, 5)
            ->pluck('id')
            ->values()
            ->all();

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?per_page=10&page=2'
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 15)
            ->assertJsonPath('meta.last_page', 2);

        $this->assertSame(
            $expectedIds,
            array_column($response->json('data'), 'id')
        );

        $this->assertNotNull(
            $response->json('links.prev')
        );

        $this->assertNull(
            $response->json('links.next')
        );
    }

    public function test_pagination_links_preserve_search_conditions(): void
    {
        // Arrange
        $category = Category::factory()->create();

        Contact::factory()->count(12)->create([
            'first_name' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'created_at' => '2026-12-01 12:00:00',
        ]);

        $params = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-01',
            'per_page' => 5,
        ];

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?' . http_build_query($params)
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.last_page', 3);

        $nextUrl = $response->json('links.next');

        $this->assertNotNull($nextUrl);

        parse_str(
            parse_url($nextUrl, PHP_URL_QUERY) ?? '',
            $queryParams
        );

        $this->assertSame('山田', $queryParams['keyword']);
        $this->assertSame('1', $queryParams['gender']);

        $this->assertSame(
            (string) $category->id,
            $queryParams['category_id']
        );

        $this->assertSame('2026-12-01', $queryParams['date']);
        $this->assertSame('5', $queryParams['per_page']);
        $this->assertSame('2', $queryParams['page']);
    }

    public function test_per_page_can_be_set_to_100(): void
    {
        // Arrange
        Contact::factory()->count(105)->create();

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?per_page=100'
        );

        // Assert
        $response->assertOk()
            ->assertJsonCount(100, 'data')
            ->assertJsonPath('meta.per_page', 100)
            ->assertJsonPath('meta.total', 105)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_invalid_search_conditions_return_422(): void
    {
        // Arrange
        $params = [
            'keyword' => str_repeat('あ', 256),
            'gender' => 0,
            'category_id' => (Category::max('id') ?? 0) + 1,
            'date' => 'invalid-date',
            'page' => 0,
            'per_page' => 101,
        ];

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?' . http_build_query($params)
        );

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'keyword',
                'gender',
                'category_id',
                'date',
                'page',
                'per_page',
            ])
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'keyword',
                    'gender',
                    'category_id',
                    'date',
                    'page',
                    'per_page',
                ],
            ]);
    }

    public function test_validation_errors_return_japanese_messages(): void
    {
        // Arrange
        $params = [
            'keyword' => str_repeat('あ', 256),
            'gender' => 0,
            'category_id' => (Category::max('id') ?? 0) + 1,
            'date' => 'invalid-date',
            'page' => 0,
            'per_page' => 101,
        ];

        // Act
        $response = $this->getJson(
            self::ENDPOINT . '?' . http_build_query($params)
        );

        // Assert
        $response->assertUnprocessable()
            ->assertJsonPath(
                'errors.keyword.0',
                'キーワードは255文字以内で入力してください'
            )
            ->assertJsonPath(
                'errors.gender.0',
                '性別の値が不正です'
            )
            ->assertJsonPath(
                'errors.category_id.0',
                '選択されたカテゴリーが存在しません'
            )
            ->assertJsonPath(
                'errors.date.0',
                '日付を正しく入力してください'
            )
            ->assertJsonPath(
                'errors.page.0',
                'ページ番号は1以上で入力してください'
            )
            ->assertJsonPath(
                'errors.per_page.0',
                '表示件数は100件以下で指定してください'
            );
    }
}