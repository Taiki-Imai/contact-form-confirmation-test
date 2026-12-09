<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    /**
     * お問い合わせ入力画面を表示
     */
    public function index()
    {
        $categories = Category::all();
        $tags = Tag::all();

        return view('contact.index', compact('categories', 'tags'));
    }

    /**
     * お問い合わせ確認画面を表示
     */
    public function confirm(StoreContactRequest $request)
    {
        $validated = $request->validated();

        $category = Category::findOrFail($validated['category_id']);

        $tags = Tag::whereIn('id', $validated['tag_ids'] ?? [])->get();

        // 修正時に入力内容を復元するため、一時的に保存
        $request->flashOnly([
            'first_name',
            'last_name',
            'gender',
            'email',
            'tel',
            'tel1',
            'tel2',
            'tel3',
            'address',
            'building',
            'category_id',
            'tag_ids',
            'detail',
        ]);

        return view('contact.confirm', compact('validated', 'category', 'tags'));
    }

    /**
     * お問い合わせ内容を保存
     */
    public function store(StoreContactRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $contact = Contact::create(
                collect($validated)->except('tag_ids')->all()
            );

            $contact->tags()->sync($validated['tag_ids'] ?? []);
        });

        return redirect('/thanks');
    }

    /**
     * サンクスページを表示
     */
    public function thanks()
    {
        return view('contact.thanks');
    }
}
