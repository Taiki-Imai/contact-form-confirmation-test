<?php

namespace Tests\Unit;

use App\Http\Requests\StoreTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreTagRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_tag_name_passes(): void
    {
        // Arrange
        $data = ['name' => 'テストタグ'];
        $request = new StoreTagRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_tag_name_is_required(): void
    {
        // Arrange
        $data = [];
        $request = new StoreTagRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'Required',
            $validator->failed()['name'] ?? []
        );
    }

    public function test_empty_tag_name_fails(): void
    {
        // Arrange
        $data = ['name' => ''];
        $request = new StoreTagRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'Required',
            $validator->failed()['name'] ?? []
        );
    }

    public function test_tag_name_must_be_a_string(): void
    {
        // Arrange
        $data = ['name' => ['テストタグ']];
        $request = new StoreTagRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'String',
            $validator->failed()['name'] ?? []
        );
    }

    public function test_tag_name_with_50_characters_passes(): void
    {
        // Arrange
        $data = ['name' => str_repeat('あ', 50)];
        $request = new StoreTagRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_tag_name_with_51_characters_fails(): void
    {
        // Arrange
        $data = ['name' => str_repeat('あ', 51)];
        $request = new StoreTagRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'Max',
            $validator->failed()['name'] ?? []
        );
    }

    public function test_duplicate_tag_name_fails(): void
    {
        // Arrange
        Tag::factory()->create([
            'name' => '既存タグ',
        ]);

        $data = ['name' => '既存タグ'];
        $request = new StoreTagRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'Unique',
            $validator->failed()['name'] ?? []
        );
    }

    public function test_non_duplicate_tag_name_passes(): void
    {
        // Arrange
        Tag::factory()->create([
            'name' => '既存タグ',
        ]);

        $data = ['name' => '新規タグ'];
        $request = new StoreTagRequest();

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }
}