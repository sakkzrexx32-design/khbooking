<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/villas', [SiteController::class, 'villas'])->name('villas.index');
Route::get('/villas/{villa}', [SiteController::class, 'show'])->name('villas.show');
Route::post('/villas/{villa}/book', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
Route::get('/photos/{photo}', [SiteController::class, 'photo'])->whereNumber('photo')->name('photos.show');
Route::get('/lang/{locale}', [SiteController::class, 'locale'])->whereIn('locale', ['en', 'km'])->name('locale');

Route::get('/my-booking', [BookingController::class, 'lookupForm'])->name('bookings.lookup');
Route::post('/my-booking', [BookingController::class, 'lookup'])->middleware('throttle:10,1');
Route::get('/bookings/{reference}', [BookingController::class, 'show'])->name('bookings.show');

Route::post('/bookings/{reference}/deposit', [DepositController::class, 'start'])->middleware('throttle:10,1')->name('deposit.start');
Route::post('/bookings/{reference}/deposit-proof', [DepositController::class, 'proof'])->middleware('throttle:10,1')->name('deposit.proof');
Route::get('/payment-qr', [SiteController::class, 'paymentQr'])->name('payment.qr');
Route::get('/bookings/{reference}/deposit/return', [DepositController::class, 'back'])->name('deposit.return');
Route::post('/payway/callback', [DepositController::class, 'callback'])->middleware('throttle:120,1')->name('payway.callback');
Route::post('/cron/deposit-reminders', [\App\Http\Controllers\CronController::class, 'depositReminders'])->middleware('throttle:30,1');

Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::redirect('/admin/login', '/login');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account', [AuthController::class, 'account'])->name('account');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\BookingController::class, 'index'])->name('dashboard');
    Route::patch('/bookings/{booking}', [Admin\BookingController::class, 'update'])->name('bookings.update');
    Route::get('/bookings/{booking}/proof', [Admin\BookingController::class, 'proof'])->name('bookings.proof');
    Route::post('/bookings/{booking}/deposit', [Admin\BookingController::class, 'markDeposit'])->name('bookings.deposit');
    Route::delete('/bookings/{booking}/deposit', [Admin\BookingController::class, 'undoDeposit'])->name('bookings.deposit.undo');
    Route::resource('villas', Admin\VillaController::class)->except('show');
    Route::delete('/photos/{photo}', [Admin\VillaController::class, 'destroyPhoto'])->name('photos.destroy');
    Route::get('/admins', [Admin\AdminController::class, 'index'])->name('admins.index');
    Route::post('/admins', [Admin\AdminController::class, 'store'])->name('admins.store');
    Route::delete('/admins/invite', [Admin\AdminController::class, 'cancelInvite'])->name('admins.invite.destroy');
    Route::delete('/admins/{user}', [Admin\AdminController::class, 'destroy'])->name('admins.destroy');
    Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings');
    Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/test', [Admin\SettingsController::class, 'test'])->middleware('throttle:3,1')->name('settings.test');
    Route::post('/telegram/link', [Admin\TelegramController::class, 'link'])->middleware('throttle:6,1')->name('telegram.link');
    Route::post('/telegram/test', [Admin\TelegramController::class, 'test'])->middleware('throttle:3,1')->name('telegram.test');
    Route::delete('/telegram', [Admin\TelegramController::class, 'unlink'])->name('telegram.unlink');
});
