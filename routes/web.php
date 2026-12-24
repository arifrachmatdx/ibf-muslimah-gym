<?php

use App\Http\Controllers\FrontController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::post('/logout', function () {
    auth()->logout();

    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

Route::get('/realtime/badges', function () {
    $user = auth()->user();

    if (! $user || ! $user->hasAnyRole(['super_admin', 'panel_user', 'member', 'trainer', 'owner'])) {
        abort(403);
    }

    $payload = [
        'notifications' => $user->unreadNotifications()->count(),
        'registrations' => 0,
        'package_changes' => 0,
        'pending_excuses' => 0,
    ];

    if ($user->hasAnyRole(['super_admin', 'panel_user'])) {
        $payload['registrations'] = \App\Models\MembershipRegistration::query()
            ->where('payment_status', \App\Models\MembershipRegistration::PAYMENT_SUBMITTED)
            ->count();
        $payload['package_changes'] = \App\Models\MembershipPackageChange::query()
            ->where('status', \App\Models\MembershipPackageChange::STATUS_PENDING)
            ->count();
        $payload['pending_excuses'] = \App\Models\MemberScheduleBooking::query()
            ->where('status', \App\Models\MemberScheduleBooking::STATUS_EXCUSED)
            ->where('excuse_status', \App\Models\MemberScheduleBooking::EXCUSE_PENDING)
            ->count();
    } elseif ($user->hasRole('member')) {
        $payload['package_changes'] = \App\Models\MembershipPackageChange::query()
            ->where('user_id', $user->id)
            ->where('status', \App\Models\MembershipPackageChange::STATUS_PENDING)
            ->count();
    }

    return response()->json($payload);
})->middleware('auth')->name('realtime.badges');

Route::controller(FrontController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/about', 'about')->name('about');
    Route::get('/schedule', 'schedule')->name('schedule');
    Route::get('/trainer', 'trainer')->name('trainer');
    Route::get('/contact', 'contact')->name('contact');
});

Route::redirect('/classes', '/daftar');
Route::redirect('/package', '/daftar');
Route::redirect('/daftar/gym', '/daftar?program=gym');
Route::redirect('/daftar/workout', '/daftar?program=workout');

Route::controller(RegistrationController::class)->prefix('daftar')->name('register.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/sukses', 'success')->name('success');
    Route::post('/cek-email', 'checkEmail')->name('check-email');
    Route::get('/pembayaran', 'payment')->name('payment');
    Route::get('/ubah', 'editRegistration')->name('edit');
    Route::put('/ubah', 'updateRegistration')->name('update');
    Route::post('/pembayaran/konfirmasi', 'confirmPayment')->name('payment.confirm');
    Route::get('/buat-akun', 'createAccount')->name('account');
    Route::post('/buat-akun', 'storeAccount')->name('account.store');
    Route::get('/{type}/{package}', 'create')->name('form')->where('type', 'gym|workout');
    Route::post('/', 'store')->name('store');
});
