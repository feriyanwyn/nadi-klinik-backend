<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerobatController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\PatientHistoryController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('berobat.index')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('berobat')->name('berobat.')->group(function () {
        Route::get('/', [BerobatController::class, 'index'])->name('index');
        Route::get('/umum/registrasi', [BerobatController::class, 'createUmum'])->name('umum.create');
        Route::get('/kecantikan/registrasi', [BerobatController::class, 'createKecantikan'])->name('kecantikan.create');
        Route::post('/{type}/registrasi', [BerobatController::class, 'storeRegistration'])->name('storeRegistration');

        Route::get('/kunjungan/{visit}/keluhan', [BerobatController::class, 'showComplaint'])->name('complaint');
        Route::post('/kunjungan/{visit}/keluhan', [BerobatController::class, 'storeComplaint'])->name('complaint.store');

        Route::get('/kunjungan/{visit}/tindakan', [BerobatController::class, 'showTreatment'])->name('treatment');
        Route::post('/kunjungan/{visit}/tindakan', [BerobatController::class, 'storeTreatment'])->name('treatment.store');

        Route::get('/kunjungan/{visit}/rujukan', [BerobatController::class, 'showReferral'])->name('referral');
        Route::post('/kunjungan/{visit}/rujukan', [BerobatController::class, 'storeReferral'])->name('referral.store');

        Route::get('/kunjungan/{visit}/pembayaran', [BerobatController::class, 'showPayment'])->name('payment');
        Route::post('/kunjungan/{visit}/pembayaran', [BerobatController::class, 'storePayment'])->name('payment.store');

        Route::get('/kunjungan/{visit}/resume', [BerobatController::class, 'resume'])->name('resume');
        Route::get('/kunjungan/{visit}/struk-pdf', [BerobatController::class, 'receiptPdf'])->name('pdf');
        Route::get('/kunjungan/{visit}/lanjutkan', [BerobatController::class, 'continue'])->name('continue');
    });

    Route::prefix('stok-obat')->name('medicines.')->group(function () {
        Route::get('/', [MedicineController::class, 'index'])->name('index');
        Route::post('/tambah-stok', [MedicineController::class, 'storeStock'])->name('stock.store');
        Route::get('/pembelian', [MedicineController::class, 'createPurchase'])->name('purchase.create');
        Route::post('/pembelian', [MedicineController::class, 'storePurchase'])->name('purchase.store');
        Route::get('/pembelian/{purchase}/laporan', [MedicineController::class, 'purchaseReport'])->name('purchase.report');
        Route::get('/pembelian/{purchase}/struk-pdf', [MedicineController::class, 'purchaseReceiptPdf'])->name('purchase.pdf');
    });
    Route::prefix('riwayat-pasien')->name('patients.')->group(function () {
        Route::get('/', [PatientHistoryController::class, 'index'])->name('index');
        Route::get('/{patient}', [PatientHistoryController::class, 'show'])->name('show');
    });

    Route::prefix('catatan-keuangan')->name('finance.')->middleware('role:admin,resepsionis')->group(function () {
        Route::get('/', [FinanceController::class, 'index'])->name('index');
        Route::post('/piutang/{receivable}/cicilan', [FinanceController::class, 'storeInstallment'])->name('installment.store');
    });
    Route::prefix('pengaturan')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::post('/profil', [SettingsController::class, 'updateProfile'])->name('profile');
        Route::post('/klinik', [SettingsController::class, 'updateClinic'])->name('clinic');
        Route::post('/users', [SettingsController::class, 'storeUser'])->name('users.store');
        Route::post('/users/{user}/toggle', [SettingsController::class, 'toggleUser'])->name('users.toggle');
        Route::post('/promos', [SettingsController::class, 'storePromo'])->name('promo.store');
        Route::post('/promos/{promo}/toggle', [SettingsController::class, 'togglePromo'])->name('promo.toggle');
    });
});
