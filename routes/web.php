<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DrinkSaleController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RateController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\TrainerController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureOwner;
use App\Http\Middleware\IdleTimeout;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$groups = 'paket|bulanan|harian|keliling';

Route::middleware(SecurityHeaders::class)->group(function () use ($groups) {

/* ---------- Belum login ---------- */
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.store');

    Route::get('lupa-sandi', [PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('lupa-sandi', [PasswordResetController::class, 'sendLink'])->name('password.email');
    Route::get('reset-sandi/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('reset-sandi', [PasswordResetController::class, 'reset'])->name('password.update');
});

/* ---------- Sudah login (Owner & Admin) ---------- */
Route::middleware(['auth', IdleTimeout::class])->group(function () use ($groups) {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Owner -> Dashboard, Admin -> langsung ke input Paket Sesi
    Route::get('/', function (Request $request) {
        return $request->user()->isOwner()
            ? redirect()->route('dashboard')
            : redirect()->route('transaksi.index', 'paket');
    })->name('home');

    Route::get('profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::put('profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');

    // Paket Sesi, Regular Bulanan, Member Harian, Tiros Keliling (input & edit)
    Route::prefix('transaksi/{group}')->where(['group' => $groups])->group(function () {
        Route::get('/', [TransactionController::class, 'index'])->name('transaksi.index');
        Route::post('/', [TransactionController::class, 'store'])->name('transaksi.store');
        Route::get('{transaction}/edit', [TransactionController::class, 'edit'])->name('transaksi.edit');
        Route::put('{transaction}', [TransactionController::class, 'update'])->name('transaksi.update');
    });

    Route::resource('minum', DrinkSaleController::class)
        ->parameters(['minum' => 'sale'])
        ->except(['create', 'show', 'destroy']);

    Route::resource('pengeluaran', ExpenseController::class)
        ->parameters(['pengeluaran' => 'expense'])
        ->except(['create', 'show', 'destroy']);

    Route::resource('member', MemberController::class)->except(['create', 'destroy']);

    /* ---------- Khusus Owner ---------- */
    Route::middleware(EnsureOwner::class)->group(function () use ($groups) {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Hapus data
        Route::delete('transaksi/{group}/{transaction}', [TransactionController::class, 'destroy'])
            ->where(['group' => $groups])->name('transaksi.destroy');
        Route::delete('minum/{sale}', [DrinkSaleController::class, 'destroy'])->name('minum.destroy');
        Route::delete('pengeluaran/{expense}', [ExpenseController::class, 'destroy'])->name('pengeluaran.destroy');
        Route::delete('member/{member}', [MemberController::class, 'destroy'])->name('member.destroy');

        // Tarif & bagi hasil, diatur dari tiap menu pemasukan
        Route::post('tarif/{group}', [RateController::class, 'update'])
            ->where(['group' => $groups . '|minum'])->name('tarif.update');

        Route::get('penggajian', [PayrollController::class, 'index'])->name('penggajian.index');
        Route::post('penggajian/insentif', [PayrollController::class, 'saveIncentives'])->name('penggajian.insentif');

        Route::get('rekap', [RekapController::class, 'index'])->name('rekap.index');
        Route::get('rekap/pdf', [RekapController::class, 'pdf'])->name('rekap.pdf');

        Route::resource('pt', TrainerController::class)
            ->parameters(['pt' => 'trainer'])
            ->except(['create', 'show', 'destroy']);
        Route::patch('pt/{trainer}/toggle', [TrainerController::class, 'toggle'])->name('pt.toggle');

        Route::resource('akun', UserController::class)->except(['create', 'show']);

        Route::get('log', [ActivityLogController::class, 'index'])->name('log.index');
    });
});

});
