<?php

namespace App\Exceptions;

use App\Models\Contact;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * バリデーションエラー時にセッションへ保存しない入力項目
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * 例外処理のコールバックを登録
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * 例外をHTTPレスポンスに変換
     */
    public function render($request, Throwable $e)
    {
        if ($request->is('api/*')) {

            // お問い合わせが存在しない場合
            if (
                $e instanceof ModelNotFoundException
                && $e->getModel() === Contact::class
            ) {
                return response()->json([
                    'error' => 'お問い合わせが見つかりませんでした。',
                ], 404);
            }

            // バリデーションエラー
            if ($e instanceof ValidationException) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            // その他のAPIエラーもJSON形式で返却
            $request->headers->set('Accept', 'application/json');
        }

        return parent::render($request, $e);
    }
}