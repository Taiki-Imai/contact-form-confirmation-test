<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Http\Requests\Api\V1\UpdateContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    /**
     * お問い合わせ一覧を取得
     */
    public function index(IndexContactRequest $request)
    {
        $validated = $request->validated();

        $query = Contact::with(['category', 'tags']);

        // キーワード検索
        if (isset($validated['keyword'])) {
            $keyword = $validated['keyword'];

            $query->where(function ($query) use ($keyword) {
                $query->where('first_name', 'like', "%{$keyword}%")
                    ->orWhere('last_name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        // 性別検索
        if (isset($validated['gender'])) {
            $query->where('gender', $validated['gender']);
        }

        // カテゴリ検索
        if (isset($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        // 日付検索
        if (isset($validated['date'])) {
            $query->whereDate('created_at', $validated['date']);
        }

        // ページネーション
        $perPage = $validated['per_page'] ?? 20;

        $contacts = $query->latest()
            ->paginate($perPage)
            ->withQueryString();

        return ContactResource::collection($contacts);
    }

    /**
     * お問い合わせ詳細を取得
     */
    public function show(Contact $contact)
    {
        return new ContactResource(
            $contact->load(['category', 'tags'])
        );
    }

    /**
     * お問い合わせを新規登録
     */
    public function store(StoreContactRequest $request)
    {
        $validated = $request->validated();

        $tagIds = $validated['tag_ids'] ?? [];

        $contact = DB::transaction(function () use ($validated, $tagIds) {
            $contact = Contact::create(
                Arr::except($validated, ['tag_ids'])
            );

            $contact->tags()->attach(array_unique($tagIds));

            return $contact;
        });

        return (new ContactResource(
            $contact->load(['category', 'tags'])
        ))->response()->setStatusCode(201);
    }

    /**
     * お問い合わせを更新
     */
    public function update(UpdateContactRequest $request, Contact $contact)
    {
        $validated = $request->validated();

        $tagIds = $validated['tag_ids'] ?? [];

        DB::transaction(function () use ($contact, $validated, $tagIds) {
            $contact->update(
                Arr::except($validated, ['tag_ids'])
            );

            $contact->tags()->sync($tagIds);
        });

        return new ContactResource(
            $contact->refresh()->load(['category', 'tags'])
        );
    }

    /**
     * お問い合わせを削除
     */
    public function destroy(Contact $contact)
    {
        $contact->delete();

        return response()->json(null, 204);
    }
}