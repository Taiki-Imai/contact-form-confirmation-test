<?php

namespace Tests\Unit\Api\V1;

use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Tests\TestCase;

class StoreContactRequestTest extends TestCase
{
    use RefreshDatabase;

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
     * バリデーターを生成
     */
    private function makeValidator(array $data): ValidatorContract
    {
        $request = new StoreContactRequest();

        return Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );
    }

    /**
     * バリデーションエラーを検証
     */
    private function assertValidationError(
        ValidatorContract $validator,
        string $field,
        string $rule,
        string $message
    ): void {
        $this->assertTrue($validator->fails());

        $this->assertArrayHasKey(
            $rule,
            $validator->failed()[$field] ?? []
        );

        $this->assertContains(
            $message,
            $validator->errors()->get($field)
        );
    }

    public function test_valid_data_passes(): void
    {
        // Arrange
        $data = $this->validData();

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_required_fields_only_pass(): void
    {
        // Arrange
        $data = $this->validData();

        unset($data['building'], $data['tag_ids']);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_nullable_fields_accept_null(): void
    {
        // Arrange
        $data = $this->validData();

        $data['building'] = null;
        $data['tag_ids'] = null;

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_required_fields_cannot_be_omitted(): void
    {
        // Arrange
        $data = [];

        $requiredFields = [
            'first_name' => '姓を入力してください',
            'last_name' => '名を入力してください',
            'gender' => '性別を選択してください',
            'email' => 'メールアドレスを入力してください',
            'tel' => '電話番号を入力してください',
            'address' => '住所を入力してください',
            'category_id' => 'お問い合わせの種類を選択してください',
            'detail' => 'お問い合わせ内容を入力してください',
        ];

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->fails());

        foreach ($requiredFields as $field => $message) {
            $this->assertArrayHasKey(
                'Required',
                $validator->failed()[$field] ?? []
            );

            $this->assertSame(
                $message,
                $validator->errors()->first($field)
            );
        }

        $this->assertFalse(
            $validator->errors()->has('building')
        );

        $this->assertFalse(
            $validator->errors()->has('tag_ids')
        );
    }

    public function test_first_name_with_255_characters_passes(): void
    {
        // Arrange
        $data = $this->validData();
        $data['first_name'] = str_repeat('あ', 255);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_first_name_with_256_characters_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['first_name'] = str_repeat('あ', 256);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'first_name',
            'Max',
            '姓は255文字以内で入力してください'
        );
    }

    public function test_first_name_must_be_a_string(): void
    {
        // Arrange
        $data = $this->validData();
        $data['first_name'] = 123;

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'first_name',
            'String',
            '姓は文字列で入力してください'
        );
    }

    public function test_last_name_with_255_characters_passes(): void
    {
        // Arrange
        $data = $this->validData();
        $data['last_name'] = str_repeat('あ', 255);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_last_name_with_256_characters_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['last_name'] = str_repeat('あ', 256);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'last_name',
            'Max',
            '名は255文字以内で入力してください'
        );
    }

    public function test_last_name_must_be_a_string(): void
    {
        // Arrange
        $data = $this->validData();
        $data['last_name'] = 123;

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'last_name',
            'String',
            '名は文字列で入力してください'
        );
    }

    public function test_valid_gender_values_pass(): void
    {
        // Arrange
        $data = $this->validData();
        $validGenders = [1, 2, 3];

        foreach ($validGenders as $gender) {
            $data['gender'] = $gender;

            // Act
            $validator = $this->makeValidator($data);

            // Assert
            $this->assertTrue($validator->passes());
        }
    }

    public function test_invalid_gender_values_fail(): void
    {
        // Arrange
        $data = $this->validData();
        $invalidGenders = [0, 4];

        foreach ($invalidGenders as $gender) {
            $data['gender'] = $gender;

            // Act
            $validator = $this->makeValidator($data);

            // Assert
            $this->assertValidationError(
                $validator,
                'gender',
                'In',
                '性別の値が不正です'
            );
        }
    }

    public function test_gender_must_be_an_integer(): void
    {
        // Arrange
        $data = $this->validData();
        $data['gender'] = 'male';

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'gender',
            'Integer',
            '性別の値が不正です'
        );
    }

    public function test_invalid_email_format_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['email'] = 'invalid-email';

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'email',
            'Email',
            'メールアドレスはメール形式で入力してください'
        );
    }

    public function test_email_over_255_characters_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['email'] = str_repeat('a', 256) . '@example.com';

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'email',
            'Max',
            'メールアドレスは255文字以内で入力してください'
        );
    }

    public function test_email_must_be_a_string(): void
    {
        // Arrange
        $data = $this->validData();
        $data['email'] = 123;

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'email',
            'String',
            'メールアドレスは文字列で入力してください'
        );
    }

    public function test_phone_number_with_10_or_11_digits_passes(): void
    {
        // Arrange
        $data = $this->validData();

        $validPhoneNumbers = [
            '0312345678',
            '09012345678',
        ];

        foreach ($validPhoneNumbers as $tel) {
            $data['tel'] = $tel;

            // Act
            $validator = $this->makeValidator($data);

            // Assert
            $this->assertTrue($validator->passes());
        }
    }

    public function test_phone_number_with_invalid_length_fails(): void
    {
        // Arrange
        $data = $this->validData();

        $invalidPhoneNumbers = [
            '012345678',
            '012345678901',
        ];

        foreach ($invalidPhoneNumbers as $tel) {
            $data['tel'] = $tel;

            // Act
            $validator = $this->makeValidator($data);

            // Assert
            $this->assertValidationError(
                $validator,
                'tel',
                'Regex',
                '電話番号はハイフンなしの10〜11桁で入力してください'
            );
        }
    }

    public function test_phone_number_with_hyphens_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['tel'] = '090-1234-5678';

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'tel',
            'Regex',
            '電話番号はハイフンなしの10〜11桁で入力してください'
        );
    }

    public function test_phone_number_with_letters_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['tel'] = '0901234abcd';

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'tel',
            'Regex',
            '電話番号はハイフンなしの10〜11桁で入力してください'
        );
    }

    public function test_phone_number_must_be_a_string(): void
    {
        // Arrange
        $data = $this->validData();
        $data['tel'] = 9012345678;

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'tel',
            'String',
            '電話番号はハイフンなしの10〜11桁で入力してください'
        );
    }

    public function test_address_with_255_characters_passes(): void
    {
        // Arrange
        $data = $this->validData();
        $data['address'] = str_repeat('あ', 255);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_address_with_256_characters_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['address'] = str_repeat('あ', 256);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'address',
            'Max',
            '住所は255文字以内で入力してください'
        );
    }

    public function test_address_must_be_a_string(): void
    {
        // Arrange
        $data = $this->validData();
        $data['address'] = 123;

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'address',
            'String',
            '住所は文字列で入力してください'
        );
    }

    public function test_building_with_255_characters_passes(): void
    {
        // Arrange
        $data = $this->validData();
        $data['building'] = str_repeat('あ', 255);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_building_with_256_characters_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['building'] = str_repeat('あ', 256);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'building',
            'Max',
            '建物名は255文字以内で入力してください'
        );
    }

    public function test_building_must_be_a_string(): void
    {
        // Arrange
        $data = $this->validData();
        $data['building'] = 123;

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'building',
            'String',
            '建物名は文字列で入力してください'
        );
    }

    public function test_nonexistent_category_id_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['category_id'] = Category::max('id') + 1;

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'category_id',
            'Exists',
            '選択されたカテゴリーが存在しません'
        );
    }

    public function test_category_id_must_be_an_integer(): void
    {
        // Arrange
        $data = $this->validData();
        $data['category_id'] = 'invalid';

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'category_id',
            'Integer',
            'カテゴリーIDは整数で入力してください'
        );
    }

    public function test_detail_with_120_characters_passes(): void
    {
        // Arrange
        $data = $this->validData();
        $data['detail'] = str_repeat('あ', 120);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_detail_with_121_characters_fails(): void
    {
        // Arrange
        $data = $this->validData();
        $data['detail'] = str_repeat('あ', 121);

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'detail',
            'Max',
            'お問い合わせ内容は120文字以内で入力してください'
        );
    }

    public function test_detail_must_be_a_string(): void
    {
        // Arrange
        $data = $this->validData();
        $data['detail'] = 123;

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'detail',
            'String',
            'お問い合わせ内容は文字列で入力してください'
        );
    }

    public function test_multiple_valid_tag_ids_pass(): void
    {
        // Arrange
        $data = $this->validData();

        $tags = Tag::factory()->count(3)->create();

        $data['tag_ids'] = $tags->pluck('id')->all();

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_empty_tag_ids_array_passes(): void
    {
        // Arrange
        $data = $this->validData();
        $data['tag_ids'] = [];

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_tag_ids_must_be_an_array(): void
    {
        // Arrange
        $data = $this->validData();
        $data['tag_ids'] = $data['tag_ids'][0];

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'tag_ids',
            'Array',
            'タグは配列で指定してください'
        );
    }

    public function test_nonexistent_tag_id_fails(): void
    {
        // Arrange
        $data = $this->validData();

        $data['tag_ids'] = [
            Tag::max('id') + 1,
        ];

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'tag_ids.0',
            'Exists',
            '選択されたタグが存在しません'
        );
    }

    public function test_each_tag_id_must_be_an_integer(): void
    {
        // Arrange
        $data = $this->validData();
        $data['tag_ids'] = ['invalid'];

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'tag_ids.0',
            'Integer',
            'タグIDは整数で入力してください'
        );
    }

    public function test_mixed_valid_and_invalid_tag_ids_fail(): void
    {
        // Arrange
        $data = $this->validData();

        $data['tag_ids'][] = Tag::max('id') + 1;

        // Act
        $validator = $this->makeValidator($data);

        // Assert
        $this->assertValidationError(
            $validator,
            'tag_ids.1',
            'Exists',
            '選択されたタグが存在しません'
        );

        $this->assertFalse(
            $validator->errors()->has('tag_ids.0')
        );
    }

    public function test_request_is_authorized_without_authentication(): void
    {
        // Arrange
        $request = new StoreContactRequest();

        $this->assertGuest();

        // Act
        $authorized = $request->authorize();

        // Assert
        $this->assertTrue($authorized);
    }
}