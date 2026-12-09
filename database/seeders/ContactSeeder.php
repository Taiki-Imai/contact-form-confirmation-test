<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Faker\Factory;
use Illuminate\Database\Seeder;

class ContactSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Factory::create('ja_JP');

        $categoryIds = Category::pluck('id');
        $tagIds = Tag::pluck('id');

        $details = [
            '商品の配送状況について確認したいです。',
            '購入した商品の交換を希望します。',
            '商品の使用方法について教えてください。',
            '注文内容を変更することは可能でしょうか。',
            '商品の在庫状況についてお問い合わせします。',
        ];

        for ($i = 0; $i < 20; $i++) {
            $contact = Contact::create([
                'category_id' => $categoryIds->random(),
                'first_name' => $faker->lastName(),
                'last_name' => $faker->firstName(),
                'gender' => $faker->numberBetween(1, 3),
                'email' => $faker->unique()->safeEmail(),
                'tel' => $faker->numerify('090########'),
                'address' => $faker->address(),
                'building' => $faker->optional()->secondaryAddress(),
                'detail' => $faker->randomElement($details),
                'created_at' => $faker->dateTimeBetween('-1 month', 'now'),
            ]);

            $contact->tags()->attach(
                $tagIds->random($faker->numberBetween(1, 3))->all()
            );
        }
    }
}