<?php

namespace Tests\Unit;

use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreContactRequestTest extends TestCase
{
    use RefreshDatabase;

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
            'address' => '東京都千代田区',
            'building' => 'テストビル',
            'category_id' => $category->id,
            'detail' => 'テストのお問い合わせです',
            'tag_ids' => [$tag->id],
        ];
    }

    public function test_valid_contact_data_passes(): void
    {
        // Arrange
        $data = $this->validData();
        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_optional_fields_can_be_omitted(): void
    {
        // Arrange
        $data = $this->validData();
        unset($data['building'], $data['tag_ids']);

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_required_fields_are_validated(): void
    {
        // Arrange
        $data = [];
        $request = new StoreContactRequest();

        $requiredFields = [
            'first_name',
            'last_name',
            'gender',
            'email',
            'tel',
            'address',
            'category_id',
            'detail',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());

        foreach ($requiredFields as $field) {
            $this->assertTrue(
                $validator->errors()->has($field)
            );
        }
    }

    public function test_string_fields_must_be_strings(): void
    {
        // Arrange
        $data = $this->validData();
        $request = new StoreContactRequest();

        $fields = [
            'first_name',
            'last_name',
            'email',
            'tel',
            'address',
            'building',
            'detail',
        ];

        foreach ($fields as $field) {
            $data[$field] = ['invalid'];
        }

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());

        foreach ($fields as $field) {
            $this->assertTrue(
                $validator->errors()->has($field)
            );
        }
    }

    public function test_string_fields_with_255_characters_pass(): void
    {
        // Arrange
        $data = $this->validData();
        $request = new StoreContactRequest();

        $fields = [
            'first_name',
            'last_name',
            'address',
            'building',
        ];

        foreach ($fields as $field) {
            $data[$field] = str_repeat('あ', 255);
        }

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_string_fields_with_256_characters_fail(): void
    {
        // Arrange
        $data = $this->validData();
        $request = new StoreContactRequest();

        $fields = [
            'first_name',
            'last_name',
            'address',
            'building',
            'email',
        ];

        foreach ($fields as $field) {
            $data[$field] = str_repeat('a', 256);
        }

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());

        foreach ($fields as $field) {
            $this->assertArrayHasKey(
                'Max',
                $validator->failed()[$field] ?? []
            );
        }
    }

    public function test_valid_gender_values_pass(): void
    {
        // Arrange
        $data = $this->validData();
        $request = new StoreContactRequest();
        $genders = [1, 2, 3];

        foreach ($genders as $gender) {
            $data['gender'] = $gender;

            // Act
            $validator = Validator::make($data, $request->rules());

            // Assert
            $this->assertTrue($validator->passes());
        }
    }

    public function test_invalid_gender_values_fail(): void
    {
        // Arrange
        $data = $this->validData();
        $request = new StoreContactRequest();
        $genders = [0, 4, 'male'];

        foreach ($genders as $gender) {
            $data['gender'] = $gender;

            // Act
            $validator = Validator::make($data, $request->rules());

            // Assert
            $this->assertTrue($validator->fails());
            $this->assertTrue(
                $validator->errors()->has('gender')
            );
        }
    }

    public function test_invalid_email_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['email'] = 'invalid-email';

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('email')
        );
    }

    public function test_valid_phone_numbers_pass(): void
    {
        // Arrange
        $data = $this->validData();
        $request = new StoreContactRequest();

        $phoneNumbers = [
            '0312345678',
            '09012345678',
        ];

        foreach ($phoneNumbers as $phoneNumber) {
            $data['tel'] = $phoneNumber;

            // Act
            $validator = Validator::make($data, $request->rules());

            // Assert
            $this->assertTrue($validator->passes());
        }
    }

    public function test_invalid_phone_numbers_fail(): void
    {
        // Arrange
        $data = $this->validData();
        $request = new StoreContactRequest();

        $phoneNumbers = [
            '123456789',
            '090123456789',
            '090-1234-5678',
            '090abcdefgh',
        ];

        foreach ($phoneNumbers as $phoneNumber) {
            $data['tel'] = $phoneNumber;

            // Act
            $validator = Validator::make($data, $request->rules());

            // Assert
            $this->assertTrue($validator->fails());
            $this->assertTrue(
                $validator->errors()->has('tel')
            );
        }
    }

    public function test_nonexistent_category_id_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['category_id'] = Category::max('id') + 1;

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('category_id')
        );
    }

    public function test_category_id_must_be_an_integer(): void
    {
        // Arrange
        $data = $this->validData();
        $data['category_id'] = 'invalid';

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('category_id')
        );
    }

    public function test_detail_with_120_characters_passes(): void
    {
        // Arrange
        $data = $this->validData();
        $data['detail'] = str_repeat('あ', 120);

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_detail_with_121_characters_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['detail'] = str_repeat('あ', 121);

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('detail')
        );
    }

    public function test_multiple_valid_tag_ids_pass(): void
    {
        // Arrange
        $data = $this->validData();
        $tags = Tag::factory()->count(3)->create();

        $data['tag_ids'] = $tags->modelKeys();

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_empty_tag_ids_pass(): void
    {
        // Arrange
        $data = $this->validData();
        $data['tag_ids'] = [];

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_tag_ids_must_be_an_array(): void
    {
        // Arrange
        $data = $this->validData();
        $data['tag_ids'] = 'invalid';

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('tag_ids')
        );
    }

    public function test_nonexistent_tag_id_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['tag_ids'] = [Tag::max('id') + 1];

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('tag_ids.0')
        );
    }

    public function test_each_tag_id_must_be_an_integer(): void
    {
        // Arrange
        $data = $this->validData();
        $data['tag_ids'] = ['invalid'];

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('tag_ids.0')
        );
    }

    public function test_nullable_fields_accept_null(): void
    {
        // Arrange
        $data = $this->validData();
        $data['building'] = null;
        $data['tag_ids'] = null;

        $request = new StoreContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }
}