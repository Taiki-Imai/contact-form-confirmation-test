<?php

namespace Tests\Unit\Api\V1;

use App\Http\Requests\Api\V1\IndexContactRequest;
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

        $request = new IndexContactRequest();

        $data = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-01',
            'page' => 1,
            'per_page' => 20,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_empty_search_conditions_pass(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_null_search_conditions_pass(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'keyword' => null,
            'gender' => null,
            'category_id' => null,
            'date' => null,
            'page' => null,
            'per_page' => null,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_keyword_with_255_characters_passes(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'keyword' => str_repeat('あ', 255),
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_keyword_with_256_characters_fails(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'keyword' => str_repeat('あ', 256),
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'Max',
            $validator->failed()['keyword'] ?? []
        );

        $this->assertSame(
            'キーワードは255文字以内で入力してください',
            $validator->errors()->first('keyword')
        );
    }

    public function test_keyword_must_be_a_string(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'keyword' => ['山田', '田中'],
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'String',
            $validator->failed()['keyword'] ?? []
        );

        $this->assertSame(
            'キーワードは文字列で入力してください',
            $validator->errors()->first('keyword')
        );
    }

    public function test_valid_gender_values_pass(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $validGenders = [1, 2, 3];

        foreach ($validGenders as $gender) {
            // Act
            $validator = Validator::make(
                ['gender' => $gender],
                $request->rules(),
                $request->messages()
            );

            // Assert
            $this->assertTrue($validator->passes());
        }
    }

    public function test_gender_zero_fails(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'gender' => 0,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'In',
            $validator->failed()['gender'] ?? []
        );

        $this->assertSame(
            '性別の値が不正です',
            $validator->errors()->first('gender')
        );
    }

    public function test_invalid_gender_value_fails(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'gender' => 4,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'In',
            $validator->failed()['gender'] ?? []
        );

        $this->assertSame(
            '性別の値が不正です',
            $validator->errors()->first('gender')
        );
    }

    public function test_gender_must_be_an_integer(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'gender' => 'male',
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'Integer',
            $validator->failed()['gender'] ?? []
        );

        $this->assertSame(
            '性別の値が不正です',
            $validator->errors()->first('gender')
        );
    }

    public function test_existing_category_id_passes(): void
    {
        // Arrange
        $category = Category::factory()->create();

        $request = new IndexContactRequest();

        $data = [
            'category_id' => $category->id,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_nonexistent_category_id_fails(): void
    {
        // Arrange
        $category = Category::factory()->create();

        $request = new IndexContactRequest();

        $data = [
            'category_id' => $category->id + 1,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'Exists',
            $validator->failed()['category_id'] ?? []
        );

        $this->assertSame(
            '選択されたカテゴリーが存在しません',
            $validator->errors()->first('category_id')
        );
    }

    public function test_category_id_must_be_an_integer(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'category_id' => 'invalid',
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'Integer',
            $validator->failed()['category_id'] ?? []
        );

        $this->assertSame(
            'カテゴリーIDは整数で入力してください',
            $validator->errors()->first('category_id')
        );
    }

    public function test_valid_date_passes(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'date' => '2026-12-01',
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_invalid_date_fails(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'date' => '2026-13-32',
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'Date',
            $validator->failed()['date'] ?? []
        );

        $this->assertSame(
            '日付を正しく入力してください',
            $validator->errors()->first('date')
        );
    }

    public function test_page_one_passes(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'page' => 1,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_page_zero_fails(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'page' => 0,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'Min',
            $validator->failed()['page'] ?? []
        );

        $this->assertSame(
            'ページ番号は1以上で入力してください',
            $validator->errors()->first('page')
        );
    }

    public function test_page_must_be_an_integer(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'page' => 1.5,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'Integer',
            $validator->failed()['page'] ?? []
        );

        $this->assertSame(
            'ページ番号は整数で入力してください',
            $validator->errors()->first('page')
        );
    }

    public function test_valid_per_page_values_pass(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $validPerPageValues = [1, 20, 100];

        foreach ($validPerPageValues as $perPage) {
            // Act
            $validator = Validator::make(
                ['per_page' => $perPage],
                $request->rules(),
                $request->messages()
            );

            // Assert
            $this->assertTrue($validator->passes());
        }
    }

    public function test_per_page_zero_fails(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'per_page' => 0,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'Min',
            $validator->failed()['per_page'] ?? []
        );

        $this->assertSame(
            '表示件数は1件以上で指定してください',
            $validator->errors()->first('per_page')
        );
    }

    public function test_per_page_over_100_fails(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'per_page' => 101,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'Max',
            $validator->failed()['per_page'] ?? []
        );

        $this->assertSame(
            '表示件数は100件以下で指定してください',
            $validator->errors()->first('per_page')
        );
    }

    public function test_per_page_must_be_an_integer(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $data = [
            'per_page' => 10.5,
        ];

        // Act
        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // Assert
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            'Integer',
            $validator->failed()['per_page'] ?? []
        );

        $this->assertSame(
            '表示件数は整数で入力してください',
            $validator->errors()->first('per_page')
        );
    }

    public function test_request_is_authorized_without_authentication(): void
    {
        // Arrange
        $request = new IndexContactRequest();

        $this->assertGuest();

        // Act
        $authorized = $request->authorize();

        // Assert
        $this->assertTrue($authorized);
    }
}