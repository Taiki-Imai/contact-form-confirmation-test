<?php

namespace Tests\Unit;

use App\Http\Requests\IndexContactRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class IndexContactRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_search_conditions_pass(): void
    {
        // Arrange
        $category = Category::factory()->create();

        $data = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-01',
        ];

        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_empty_search_conditions_pass(): void
    {
        // Arrange
        $data = [];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_keyword_with_255_characters_passes(): void
    {
        // Arrange
        $data = ['keyword' => str_repeat('あ', 255)];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_keyword_with_256_characters_fails(): void
    {
        // Arrange
        $data = ['keyword' => str_repeat('あ', 256)];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('keyword'));
    }

    public function test_keyword_must_be_a_string(): void
    {
        // Arrange
        $data = ['keyword' => ['山田']];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('keyword'));
    }

    public function test_valid_gender_values_pass(): void
    {
        // Arrange
        $genders = [0, 1, 2, 3];
        $request = new IndexContactRequest();

        foreach ($genders as $gender) {
            // Act
            $validator = Validator::make(
                ['gender' => $gender],
                $request->rules()
            );

            // Assert
            $this->assertTrue($validator->passes());
        }
    }

    public function test_invalid_gender_value_fails(): void
    {
        // Arrange
        $data = ['gender' => 4];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('gender'));
    }

    public function test_gender_must_be_an_integer(): void
    {
        // Arrange
        $data = ['gender' => 'male'];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('gender'));
    }

    public function test_existing_category_id_passes(): void
    {
        // Arrange
        $category = Category::factory()->create();

        $data = ['category_id' => $category->id];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_nonexistent_category_id_fails(): void
    {
        // Arrange
        $category = Category::factory()->create();

        $data = ['category_id' => $category->id + 1];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('category_id'));
    }

    public function test_category_id_must_be_an_integer(): void
    {
        // Arrange
        $data = ['category_id' => 'invalid'];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('category_id'));
    }

    public function test_valid_date_passes(): void
    {
        // Arrange
        $data = ['date' => '2026-12-01'];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_invalid_date_fails(): void
    {
        // Arrange
        $data = ['date' => '2026-13-32'];
        $request = new IndexContactRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('date'));
    }
}