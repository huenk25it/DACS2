<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\BrowseController;
use App\Http\Controllers\Mother\DashboardController;
use App\Http\Controllers\Mother\JournalController;
use App\Http\Controllers\Mother\KickController;
use App\Http\Controllers\Mother\ProfileController;
use App\Http\Controllers\Mother\ReportController;
use App\Http\Controllers\Mother\SavedMealController;
use App\Http\Controllers\Mother\SettingsController;
use App\Http\Middleware\ActivePregnancy;
use App\Http\Middleware\EnabledAccount;
use App\Http\Middleware\Role;
use App\Services\PregnancyWeekGuide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [BrowseController::class, 'home'])->name('home');
Route::view('/bao-mat', 'site.privacy')->name('privacy');
Route::view('/dieu-khoan', 'site.terms')->name('terms');

Route::middleware('guest')->group(function () {
    Route::view('/dang-nhap', 'auth.form', ['mode' => 'login'])->name('login');
    Route::post('/dang-nhap', [AccountController::class, 'login'])->middleware('throttle:6,1');
    Route::view('/dang-ky', 'auth.form', ['mode' => 'register'])->name('register');
    Route::post('/dang-ky', [AccountController::class, 'register'])->middleware('throttle:6,1');
    Route::view('/quen-mat-khau', 'auth.form', ['mode' => 'forgot'])->name('password.request');
    Route::post('/quen-mat-khau', [AccountController::class, 'emailReset'])->middleware('throttle:4,1')->name('password.email');
    Route::get('/dat-lai-mat-khau/{token}', fn (Request $request, string $token) => view('auth.form', ['mode' => 'reset', 'token' => $token]))->name('password.reset');
    Route::post('/dat-lai-mat-khau', [AccountController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware(['auth', EnabledAccount::class])->group(function () {
    Route::post('/dang-xuat', [AccountController::class, 'logout'])->name('logout');
    Route::match(['get', 'post'], '/xac-thuc-email/{id?}/{hash?}', fn () => redirect()->route('workspace'));

    Route::get('/khong-gian', fn (Request $request) => redirect()->route($request->user()->role === 'admin' ? 'admin.dashboard' : 'mother.dashboard'))->name('workspace');

    Route::get('/thuc-pham', [BrowseController::class, 'foods'])->name('foods');
    Route::get('/api/thuc-pham', [BrowseController::class, 'foods'])->middleware('throttle:60,1')->name('api.foods');
    Route::get('/thuc-pham/{food}', [BrowseController::class, 'food'])->middleware('throttle:60,1')->name('food');
    Route::get('/kien-thuc', [BrowseController::class, 'articles'])->name('articles');
    Route::get('/kien-thuc/{article}', [BrowseController::class, 'article'])->whereNumber('article')->name('article');
    Route::get('/tro-ly', [BrowseController::class, 'assistant'])->middleware('throttle:30,1')->name('assistant');
    Route::get('/hanh-trinh/tuan-{week}', function (int $week, PregnancyWeekGuide $guide) {
        abort_unless($week >= 0 && $week <= 41, 404);

        return view('site.pregnancy-week', ['guide' => $guide->week($week)]);
    })->whereNumber('week')->name('pregnancy.week');

    Route::middleware(Role::class.':mother')->prefix('me')->name('mother.')->group(function () {
        Route::get('/ho-so', [ProfileController::class, 'index'])->name('profile');
        Route::post('/ho-so', [ProfileController::class, 'store'])->name('profile.store');
        Route::get('/ho-so/{profile}/sua', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/ho-so/{profile}', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('/ho-so/{profile}/ket-thuc', [ProfileController::class, 'end'])->name('profile.end');
        Route::get('/cai-dat', [SettingsController::class, 'index'])->name('settings');
        Route::put('/cai-dat', [SettingsController::class, 'save'])->name('settings.save');
        Route::delete('/tai-khoan', [SettingsController::class, 'delete'])->name('account.delete');
        Route::post('/thong-bao/doc', [SettingsController::class, 'read'])->name('notifications.read');
        Route::get('/thuc-pham-da-luu', [SettingsController::class, 'activity'])->name('food.activity');
        Route::post('/thuc-pham/{food}/yeu-thich', [SettingsController::class, 'favorite'])->name('food.favorite');
        Route::post('/thuc-pham/{food}/phan-hoi', [SettingsController::class, 'feedback'])->name('food.feedback');
        Route::get('/anh/{entry}', [JournalController::class, 'photo'])->whereNumber('entry')->name('photo');

        Route::middleware(ActivePregnancy::class)->group(function () {
            Route::get('/', DashboardController::class)->name('dashboard');
            Route::get('/thong-ke', [DashboardController::class, 'analytics'])->name('analytics');
            Route::get('/goi-y', [DashboardController::class, 'suggestions'])->name('suggestions');
            Route::post('/muc-tieu', [SettingsController::class, 'goals'])->name('goals');
            Route::get('/cu-dong', [KickController::class, 'index'])->name('kicks');
            Route::post('/cu-dong', [KickController::class, 'update'])->middleware('throttle:120,1')->name('kicks.update');
            Route::get('/bao-cao', ReportController::class)->name('report');
            Route::post('/nhat-ky/sao-chep', [JournalController::class, 'copy'])->name('journal.copy');
            Route::post('/bua-thuong-dung', [SavedMealController::class, 'store'])->name('saved-meals.store');
            Route::post('/bua-thuong-dung/{entry}', [SavedMealController::class, 'use'])->whereNumber('entry')->name('saved-meals.use');
            Route::delete('/bua-thuong-dung/{entry}', [SavedMealController::class, 'delete'])->whereNumber('entry')->name('saved-meals.delete');
            Route::post('/nhat-ky/hoan-tac-nuoc', [JournalController::class, 'undoWater'])->name('water.undo');
            Route::get('/nhat-ky/{section}', [JournalController::class, 'index'])->name('journal');
            Route::post('/nhat-ky/{section}', [JournalController::class, 'save'])->middleware('throttle:90,1')->name('journal.store');
            Route::put('/nhat-ky/{section}/{entry}', [JournalController::class, 'save'])->whereNumber('entry')->name('journal.update');
            Route::delete('/nhat-ky/{section}/{entry}', [JournalController::class, 'delete'])->whereNumber('entry')->name('journal.delete');
        });
    });

    Route::middleware(Role::class.':admin')->prefix('quan-tri')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('dashboard');
        Route::post('/thong-bao', [AdminController::class, 'broadcast'])->middleware('throttle:5,1')->name('broadcast');
        Route::patch('/users/{entry}/enabled', [AdminController::class, 'accountStatus'])->whereNumber('entry')->name('users.status');
        Route::post('/menus/{entry}/items', [AdminController::class, 'menuItem'])->whereNumber('entry')->name('menus.items.store');
        Route::delete('/menus/{entry}/items/{item}', [AdminController::class, 'menuItem'])->whereNumber(['entry', 'item'])->name('menus.items.delete');
        Route::get('/{resource}', [AdminController::class, 'resource'])->name('resource');
        Route::post('/{resource}', [AdminController::class, 'save'])->name('store');
        Route::put('/{resource}/{entry}', [AdminController::class, 'save'])->whereNumber('entry')->name('update');
        Route::delete('/{resource}/{entry}', [AdminController::class, 'delete'])->whereNumber('entry')->name('delete');
    });
});
