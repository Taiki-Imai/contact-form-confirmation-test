<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// 仮ルート
Route::middleware('auth')->group(function () {
    Route::get('/admin', fn () => '管理画面（準備中）')->name('admin.index');
});

// お問い合わせ入力画面
Route::get('/', [ContactController::class, 'index']);

// お問い合わせ確認画面
Route::post('/contacts/confirm', [ContactController::class, 'confirm']);

// お問い合わせ保存
Route::post('/contacts', [ContactController::class, 'store']);

// サンクスページ
Route::get('/thanks', [ContactController::class, 'thanks']);

// お問い合わせ管理画面
Route::middleware('auth')->group(function () {
    Route::get('/admin', [AdminController::class, 'index']);
    Route::get('/admin/contacts/{contact}', [AdminController::class, 'show']);
    Route::delete('/admin/contacts/{contact}', [AdminController::class, 'destroy']);
});
