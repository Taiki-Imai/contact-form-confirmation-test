<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_page_is_displayed(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $response = $this->actingAs($user)->get('/admin');

        // Assert
        $response->assertOk();
        $response->assertViewIs('admin.index');
    }

    public function test_admin_page_receives_contacts_categories_and_tags(): void
    {
        // Arrange
        $user = User::factory()->create();
        $categories = Category::factory()->count(3)->create();
        $tags = Tag::factory()->count(3)->create();

        $contacts = Contact::factory()->count(3)->create([
            'category_id' => $categories->first()->id,
        ]);

        // Act
        $response = $this->actingAs($user)->get('/admin');

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($actual) use ($contacts) {
            return $actual->total() === 3
                && $actual->getCollection()->diff($contacts)->isEmpty();
        });

        $response->assertViewHas('categories', function ($actual) use ($categories) {
            return $actual->count() === 3
                && $actual->diff($categories)->isEmpty();
        });

        $response->assertViewHas('tags', function ($actual) use ($tags) {
            return $actual->count() === 3
                && $actual->diff($tags)->isEmpty();
        });
    }

    public function test_contacts_can_be_searched_by_first_name(): void
    {
        // Arrange
        $user = User::factory()->create();

        $matched = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'yamada@example.com',
        ]);

        Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '花子',
            'email' => 'sato@example.com',
        ]);

        // Act
        $response = $this->actingAs($user)
            ->get('/admin?keyword=' . urlencode('山'));

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($contacts) use ($matched) {
            return $contacts->total() === 1
                && $contacts->first()->id === $matched->id;
        });
    }

    public function test_contacts_can_be_searched_by_last_name(): void
    {
        // Arrange
        $user = User::factory()->create();

        $matched = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'yamada@example.com',
        ]);

        Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '花子',
            'email' => 'sato@example.com',
        ]);

        // Act
        $response = $this->actingAs($user)
            ->get('/admin?keyword=' . urlencode('太'));

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($contacts) use ($matched) {
            return $contacts->total() === 1
                && $contacts->first()->id === $matched->id;
        });
    }

    public function test_contacts_can_be_searched_by_email(): void
    {
        // Arrange
        $user = User::factory()->create();

        $matched = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'yamada@example.com',
        ]);

        Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '花子',
            'email' => 'sato@example.com',
        ]);

        // Act
        $response = $this->actingAs($user)
            ->get('/admin?keyword=yamada');

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($contacts) use ($matched) {
            return $contacts->total() === 1
                && $contacts->first()->id === $matched->id;
        });
    }

    public function test_contacts_can_be_filtered_by_gender(): void
    {
        // Arrange
        $user = User::factory()->create();

        $male = Contact::factory()->create(['gender' => 1]);
        $female = Contact::factory()->create(['gender' => 2]);
        $other = Contact::factory()->create(['gender' => 3]);

        $cases = [
            1 => $male,
            2 => $female,
            3 => $other,
        ];

        foreach ($cases as $gender => $matched) {
            // Act
            $response = $this->actingAs($user)
                ->get('/admin?gender=' . $gender);

            // Assert
            $response->assertOk();

            $response->assertViewHas('contacts', function ($contacts) use ($matched) {
                return $contacts->total() === 1
                    && $contacts->first()->id === $matched->id;
            });
        }
    }

    public function test_gender_zero_returns_all_genders(): void
    {
        // Arrange
        $user = User::factory()->create();

        Contact::factory()->create(['gender' => 1]);
        Contact::factory()->create(['gender' => 2]);
        Contact::factory()->create(['gender' => 3]);

        // Act
        $response = $this->actingAs($user)
            ->get('/admin?gender=0');

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($contacts) {
            return $contacts->total() === 3;
        });
    }

    public function test_contacts_can_be_filtered_by_category(): void
    {
        // Arrange
        $user = User::factory()->create();
        $category1 = Category::factory()->create();
        $category2 = Category::factory()->create();

        $matched = Contact::factory()->create([
            'category_id' => $category1->id,
        ]);

        Contact::factory()->create([
            'category_id' => $category2->id,
        ]);

        // Act
        $response = $this->actingAs($user)
            ->get('/admin?category_id=' . $category1->id);

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($contacts) use ($matched) {
            return $contacts->total() === 1
                && $contacts->first()->id === $matched->id;
        });
    }

    public function test_contacts_can_be_filtered_by_date(): void
    {
        // Arrange
        $user = User::factory()->create();

        $matched = Contact::factory()->create([
            'created_at' => '2026-12-01 15:30:00',
        ]);

        Contact::factory()->create([
            'created_at' => '2026-12-02 10:00:00',
        ]);

        // Act
        $response = $this->actingAs($user)
            ->get('/admin?date=2026-12-01');

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($contacts) use ($matched) {
            return $contacts->total() === 1
                && $contacts->first()->id === $matched->id;
        });
    }

    public function test_contacts_can_be_filtered_by_multiple_conditions(): void
    {
        // Arrange
        $user = User::factory()->create();
        $category1 = Category::factory()->create();
        $category2 = Category::factory()->create();

        $conditions = [
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'test@example.com',
            'gender' => 1,
            'category_id' => $category1->id,
            'created_at' => '2026-12-01 10:00:00',
        ];

        $matched = Contact::factory()->create($conditions);

        // 性別のみ異なる
        Contact::factory()->create(array_merge($conditions, [
            'gender' => 2,
        ]));

        // カテゴリのみ異なる
        Contact::factory()->create(array_merge($conditions, [
            'category_id' => $category2->id,
        ]));

        // 日付のみ異なる
        Contact::factory()->create(array_merge($conditions, [
            'created_at' => '2026-12-02 10:00:00',
        ]));

        // キーワードのみ異なる
        Contact::factory()->create(array_merge($conditions, [
            'first_name' => '佐藤',
        ]));

        // メールアドレスが一致するが性別が異なる
        Contact::factory()->create(array_merge($conditions, [
            'first_name' => '佐藤',
            'email' => '山田@example.com',
            'gender' => 2,
        ]));

        $query = http_build_query([
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category1->id,
            'date' => '2026-12-01',
        ]);

        // Act
        $response = $this->actingAs($user)
            ->get('/admin?' . $query);

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($contacts) use ($matched) {
            return $contacts->total() === 1
                && $contacts->first()->id === $matched->id;
        });
    }

    public function test_search_returns_empty_results_when_no_contacts_match(): void
    {
        // Arrange
        $user = User::factory()->create();

        Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'yamada@example.com',
        ]);

        // Act
        $response = $this->actingAs($user)
            ->get('/admin?keyword=' . urlencode('存在しない名前'));

        // Assert
        $response->assertOk();
        $response->assertViewIs('admin.index');

        $response->assertViewHas('contacts', function ($contacts) {
            return $contacts->total() === 0;
        });
    }

    public function test_invalid_search_conditions_are_rejected(): void
    {
        // Arrange
        $user = User::factory()->create();

        $query = http_build_query([
            'gender' => 4,
            'date' => 'invalid-date',
        ]);

        // Act
        $response = $this->actingAs($user)
            ->from('/admin')
            ->get('/admin?' . $query);

        // Assert
        $response->assertRedirect('/admin');

        $response->assertSessionHasErrors([
            'gender',
            'date',
        ]);
    }

    public function test_contacts_are_sorted_by_created_at_descending(): void
    {
        // Arrange
        $user = User::factory()->create();

        $old = Contact::factory()->create([
            'created_at' => '2026-12-01 10:00:00',
        ]);

        $new = Contact::factory()->create([
            'created_at' => '2026-12-03 10:00:00',
        ]);

        $middle = Contact::factory()->create([
            'created_at' => '2026-12-02 10:00:00',
        ]);

        // Act
        $response = $this->actingAs($user)->get('/admin');

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($contacts) use ($old, $new, $middle) {
            return $contacts->getCollection()->modelKeys() === [
                $new->id,
                $middle->id,
                $old->id,
            ];
        });
    }

    public function test_contacts_with_same_created_at_are_sorted_by_id_descending(): void
    {
        // Arrange
        $user = User::factory()->create();

        $contacts = Contact::factory()->count(3)->create([
            'created_at' => '2026-12-01 10:00:00',
        ]);

        $expectedIds = $contacts->sortByDesc('id')
            ->values()
            ->modelKeys();

        // Act
        $response = $this->actingAs($user)->get('/admin');

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($actual) use ($expectedIds) {
            return $actual->getCollection()->modelKeys() === $expectedIds;
        });
    }

    public function test_contacts_are_paginated_seven_per_page(): void
    {
        // Arrange
        $user = User::factory()->create();

        Contact::factory()->count(10)->create();

        // Act
        $response = $this->actingAs($user)->get('/admin');

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($contacts) {
            return $contacts->count() === 7
                && $contacts->perPage() === 7
                && $contacts->total() === 10
                && $contacts->currentPage() === 1
                && $contacts->lastPage() === 2;
        });
    }

    public function test_second_page_displays_remaining_contacts(): void
    {
        // Arrange
        $user = User::factory()->create();

        $contacts = Contact::factory()->count(10)->create([
            'created_at' => '2026-12-01 10:00:00',
        ]);

        $expectedIds = $contacts->sortByDesc('id')
            ->slice(7)
            ->values()
            ->modelKeys();

        // Act
        $response = $this->actingAs($user)
            ->get('/admin?page=2');

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($actual) use ($expectedIds) {
            return $actual->count() === 3
                && $actual->currentPage() === 2
                && $actual->total() === 10
                && $actual->getCollection()->modelKeys() === $expectedIds;
        });
    }

    public function test_pagination_preserves_search_conditions(): void
    {
        // Arrange
        $user = User::factory()->create();
        $category = Category::factory()->create();

        Contact::factory()->count(10)->create([
            'first_name' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'created_at' => '2026-12-01 10:00:00',
        ]);

        Contact::factory()->count(3)->create([
            'gender' => 2,
        ]);

        $conditions = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-01',
        ];

        // Act
        $response = $this->actingAs($user)
            ->get('/admin?' . http_build_query($conditions));

        // Assert
        $response->assertOk();

        $response->assertViewHas('contacts', function ($contacts) use ($conditions) {
            $url = $contacts->nextPageUrl();

            if ($url === null) {
                return false;
            }

            parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $parameters);

            return $contacts->total() === 10
                && $parameters == array_merge($conditions, ['page' => 2]);
        });

        // Act
        $contacts = $response->viewData('contacts');

        $secondResponse = $this->actingAs($user)
            ->get($contacts->nextPageUrl());

        // Assert
        $secondResponse->assertOk();

        $secondResponse->assertViewHas('contacts', function ($contacts) use ($conditions) {
            return $contacts->currentPage() === 2
                && $contacts->total() === 10
                && $contacts->count() === 3
                && $contacts->getCollection()->every(function ($contact) use ($conditions) {
                    return $contact->first_name === $conditions['keyword']
                        && (int) $contact->gender === $conditions['gender']
                        && $contact->category_id === $conditions['category_id']
                        && $contact->created_at->toDateString() === $conditions['date'];
                });
        });
    }

    public function test_contact_detail_page_is_displayed(): void
    {
        // Arrange
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        $contact = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        $contact->tags()->attach($tags->modelKeys());

        // Act
        $response = $this->actingAs($user)
            ->get('/admin/contacts/' . $contact->id);

        // Assert
        $response->assertOk();
        $response->assertViewIs('admin.show');

        $response->assertViewHas('contact', function ($actual) use ($contact, $category, $tags) {
            return $actual->id === $contact->id
                && $actual->relationLoaded('category')
                && $actual->relationLoaded('tags')
                && $actual->category->id === $category->id
                && $actual->tags->count() === 2
                && $actual->tags->diff($tags)->isEmpty();
        });
    }

    public function test_nonexistent_contact_detail_returns_not_found(): void
    {
        // Arrange
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $nonexistentId = $contact->id + 1;

        // Act
        $response = $this->actingAs($user)
            ->get('/admin/contacts/' . $nonexistentId);

        // Assert
        $response->assertNotFound();
    }

    public function test_contact_can_be_deleted(): void
    {
        // Arrange
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $anotherContact = Contact::factory()->create();

        // Act
        $response = $this->actingAs($user)
            ->delete('/admin/contacts/' . $contact->id);

        // Assert
        $response->assertRedirect('/admin');

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $anotherContact->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
    }

    public function test_contact_deletion_removes_tag_relationships(): void
    {
        // Arrange
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $anotherContact = Contact::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        $contact->tags()->attach($tags->modelKeys());
        $anotherContact->tags()->attach($tags->modelKeys());

        // Act
        $response = $this->actingAs($user)
            ->delete('/admin/contacts/' . $contact->id);

        // Assert
        $response->assertRedirect('/admin');

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
        ]);

        $this->assertDatabaseCount('contact_tag', 2);
        $this->assertDatabaseCount('tags', 2);

        foreach ($tags as $tag) {
            $this->assertDatabaseHas('tags', [
                'id' => $tag->id,
            ]);

            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $anotherContact->id,
                'tag_id' => $tag->id,
            ]);
        }
    }

    public function test_deleting_nonexistent_contact_returns_not_found(): void
    {
        // Arrange
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $nonexistentId = $contact->id + 1;

        // Act
        $response = $this->actingAs($user)
            ->delete('/admin/contacts/' . $nonexistentId);

        // Assert
        $response->assertNotFound();

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
    }
}