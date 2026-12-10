<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function validData(): array
    {
        $category = Category::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        return [
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'tel1' => '090',
            'tel2' => '1234',
            'tel3' => '5678',
            'address' => '東京都千代田区',
            'building' => 'テストビル',
            'category_id' => $category->id,
            'detail' => 'テストのお問い合わせです',
            'tag_ids' => $tags->modelKeys(),
        ];
    }

    public function test_contact_form_is_displayed(): void
    {
        // Arrange
        Category::factory()->create();
        Tag::factory()->create();

        // Act
        $response = $this->get('/');

        // Assert
        $response->assertOk();
        $response->assertViewIs('contact.index');
    }

    public function test_contact_form_receives_categories_and_tags(): void
    {
        // Arrange
        $categories = Category::factory()->count(3)->create();
        $tags = Tag::factory()->count(3)->create();

        // Act
        $response = $this->get('/');

        // Assert
        $response->assertOk();

        $response->assertViewHas('categories', function ($actual) use ($categories) {
            return $actual->count() === 3
                && $actual->diff($categories)->isEmpty();
        });

        $response->assertViewHas('tags', function ($actual) use ($tags) {
            return $actual->count() === 3
                && $actual->diff($tags)->isEmpty();
        });
    }

    public function test_thanks_page_is_displayed(): void
    {
        // Arrange
        $url = '/thanks';

        // Act
        $response = $this->get($url);

        // Assert
        $response->assertOk();
        $response->assertViewIs('contact.thanks');
    }

    public function test_valid_contact_data_displays_confirmation_page(): void
    {
        // Arrange
        $data = $this->validData();

        // Act
        $response = $this->post('/contacts/confirm', $data);

        // Assert
        $response->assertOk();
        $response->assertViewIs('contact.confirm');

        $response->assertViewHas('validated', function ($validated) use ($data) {
            $expected = collect($data)
                ->except(['tel1', 'tel2', 'tel3'])
                ->all();

            return $validated == $expected;
        });

        $response->assertViewHas('category', function ($category) use ($data) {
            return $category->id === $data['category_id'];
        });

        $response->assertViewHas('tags', function ($tags) use ($data) {
            return $tags->count() === count($data['tag_ids'])
                && $tags->whereIn('id', $data['tag_ids'])->count()
                === count($data['tag_ids']);
        });

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_contact_input_is_flashed_to_session(): void
    {
        // Arrange
        $data = $this->validData();

        // Act
        $response = $this->post('/contacts/confirm', $data);

        // Assert
        $response->assertOk();

        foreach ($data as $key => $value) {
            $response->assertSessionHas(
                '_old_input.' . $key,
                $value
            );
        }
    }

    public function test_invalid_contact_data_cannot_display_confirmation_page(): void
    {
        // Arrange
        $data = $this->validData();
        $data['first_name'] = '';
        $data['tel'] = '090-1234-5678';

        // Act
        $response = $this->from('/')
            ->post('/contacts/confirm', $data);

        // Assert
        $response->assertRedirect('/');
        $response->assertSessionHasErrors([
            'first_name',
            'tel',
        ]);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_valid_contact_data_is_stored(): void
    {
        // Arrange
        $data = $this->validData();

        // Act
        $response = $this->post('/contacts', $data);

        // Assert
        $response->assertRedirect('/thanks');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('contacts', 1);

        $this->assertDatabaseHas(
            'contacts',
            collect($data)
                ->except([
                    'tag_ids',
                    'tel1',
                    'tel2',
                    'tel3',
                ])
                ->all()
        );
    }

    public function test_contact_is_stored_with_tags(): void
    {
        // Arrange
        $data = $this->validData();

        // Act
        $response = $this->post('/contacts', $data);

        // Assert
        $response->assertRedirect('/thanks');

        $contact = Contact::firstOrFail();

        $this->assertCount(2, $contact->tags);

        $this->assertEqualsCanonicalizing(
            $data['tag_ids'],
            $contact->tags->modelKeys()
        );

        $this->assertDatabaseCount('contact_tag', 2);

        foreach ($data['tag_ids'] as $tagId) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tagId,
            ]);
        }
    }

    public function test_contact_can_be_stored_without_optional_fields(): void
    {
        // Arrange
        $data = $this->validData();

        unset($data['building'], $data['tag_ids']);

        // Act
        $response = $this->post('/contacts', $data);

        // Assert
        $response->assertRedirect('/thanks');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('contacts', 1);

        $this->assertDatabaseHas('contacts', [
            'email' => $data['email'],
            'building' => null,
        ]);

        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_invalid_contact_data_is_not_stored(): void
    {
        // Arrange
        $data = $this->validData();
        $data['email'] = 'invalid-email';
        $data['detail'] = str_repeat('あ', 121);

        // Act
        $response = $this->from('/')
            ->post('/contacts', $data);

        // Assert
        $response->assertRedirect('/');
        $response->assertSessionHasErrors([
            'email',
            'detail',
        ]);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }
}