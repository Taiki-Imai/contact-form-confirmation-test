<?php

namespace Tests\Unit;

use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateTagRequestTest extends TestCase
{
    use RefreshDatabase;

    private function createRequest(Tag $tag): UpdateTagRequest
    {
        $request = new UpdateTagRequest();

        $request->setRouteResolver(function () use ($tag) {
            return new class ($tag) {
                public function __construct(private Tag $tag)
                {
                }

                public function parameter($key, $default = null)
                {
                    return $key === 'tag' ? $this->tag : $default;
                }
            };
        });

        return $request;
    }

    public function test_valid_tag_name_passes(): void
    {
        // Arrange
        $tag = Tag::factory()->create([
            'name' => '既存タグ',
        ]);

        $data = ['name' => '変更後タグ'];
        $request = $this->createRequest($tag);

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_tag_name_is_required(): void
    {
        // Arrange
        $tag = Tag::factory()->create();

        $data = [];
        $request = $this->createRequest($tag);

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
        $tag = Tag::factory()->create();

        $data = ['name' => ''];
        $request = $this->createRequest($tag);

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
        $tag = Tag::factory()->create();

        $data = ['name' => ['テストタグ']];
        $request = $this->createRequest($tag);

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
        $tag = Tag::factory()->create();

        $data = ['name' => str_repeat('あ', 50)];
        $request = $this->createRequest($tag);

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_tag_name_with_51_characters_fails(): void
    {
        // Arrange
        $tag = Tag::factory()->create();

        $data = ['name' => str_repeat('あ', 51)];
        $request = $this->createRequest($tag);

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'Max',
            $validator->failed()['name'] ?? []
        );
    }

    public function test_same_tag_name_passes(): void
    {
        // Arrange
        $tag = Tag::factory()->create([
            'name' => '既存タグ',
        ]);

        $data = ['name' => '既存タグ'];
        $request = $this->createRequest($tag);

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_duplicate_name_of_another_tag_fails(): void
    {
        // Arrange
        $tag = Tag::factory()->create([
            'name' => '質問',
        ]);

        Tag::factory()->create([
            'name' => '要望',
        ]);

        $data = ['name' => '要望'];
        $request = $this->createRequest($tag);

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'Unique',
            $validator->failed()['name'] ?? []
        );
    }
}