<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::livewire('/', 'pages-front::dashboard')->name('dashboard');
Route::livewire('/armada', 'pages-front::armada')->name('armada');
Route::livewire('/armada/{slug}', 'pages-front::armada-detail')->name('armada_detail');
Route::livewire('/booking/sukses/{kode_booking}', 'pages-front::booking-sukses')->name('booking_sukses');
Route::livewire('/cek-booking', 'pages-front::cek-booking')->name('cek_booking');
Route::livewire('/faq', 'pages-front::faq')->name('faq');
Route::livewire('/syarat-ketentuan', 'pages-front::syarat-ketentuan')->name('syarat_ketentuan');
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['id', 'en'], true)) {
        session(['locale' => $locale]);
    }

    return back();
})->name('lang.switch');

Route::redirect('/admin', '/admin/dashboard');
Route::livewire('/admin/login', 'pages-admin::login')->name('admin_login');
Route::prefix('/admin')->middleware('auth')->group(function () {

    Route::get('/logout', function () {
        Auth::logout();
        return redirect()->route('admin_login');
    })->name('admin_logout');

    Route::livewire('/dashboard', 'pages-admin::dashboard')->name('admin_dashboard');


    Route::livewire('/user', 'pages-admin::user.list')->name('user_list');
    Route::livewire('/user/add', 'pages-admin::user.ae')->name('user_add');
    Route::livewire('/user/edit/{id}', 'pages-admin::user.ae')->name('user_edit');

    Route::livewire('/galeri', 'pages-admin::galeri.list')->name('galeri_list');
    Route::livewire('/galeri/add', 'pages-admin::galeri.ae')->name('galeri_add');
    Route::livewire('/galeri/edit/{id}', 'pages-admin::galeri.ae')->name('galeri_edit');

    Route::livewire('/our-service', 'pages-admin::our-service.list')->name('our_service_list');
    Route::livewire('/our-service/add', 'pages-admin::our-service.ae')->name('our_service_add');
    Route::livewire('/our-service/edit/{id}', 'pages-admin::our-service.ae')->name('our_service_edit');

    Route::livewire('/paket', 'pages-admin::paket.list')->name('paket_list');
    Route::livewire('/paket/add', 'pages-admin::paket.ae')->name('paket_add');
    Route::livewire('/paket/edit/{id}', 'pages-admin::paket.ae')->name('paket_edit');

    Route::livewire('/mobil', 'pages-admin::mobil.list')->name('mobil_list');
    Route::livewire('/mobil/add', 'pages-admin::mobil.ae')->name('mobil_add');
    Route::livewire('/mobil/edit/{id}', 'pages-admin::mobil.ae')->name('mobil_edit');

    Route::livewire('/unit', 'pages-admin::unit.list')->name('unit_list');

    Route::livewire('/zona', 'pages-admin::zona.list')->name('zona_list');
    Route::livewire('/zona/add', 'pages-admin::zona.ae')->name('zona_add');
    Route::livewire('/zona/edit/{id}', 'pages-admin::zona.ae')->name('zona_edit');

    Route::livewire('/pengaturan', 'pages-admin::pengaturan.index')->name('pengaturan_index');

    Route::livewire('/booking', 'pages-admin::booking.list')->name('booking_list');
    Route::livewire('/booking/add', 'pages-admin::booking.add')->name('booking_add');
    Route::livewire('/booking/{id}', 'pages-admin::booking.detail')->name('booking_detail');
    Route::livewire('/kalender', 'pages-admin::kalender.index')->name('kalender_index');

    Route::livewire('/testimoni', 'pages-admin::testimoni.list')->name('testimoni_list');
    Route::livewire('/testimoni/add', 'pages-admin::testimoni.ae')->name('testimoni_add');
    Route::livewire('/testimoni/edit/{id}', 'pages-admin::testimoni.ae')->name('testimoni_edit');

    Route::livewire('/promo', 'pages-admin::promo.list')->name('promo_list');
    Route::livewire('/promo/add', 'pages-admin::promo.ae')->name('promo_add');
    Route::livewire('/promo/edit/{id}', 'pages-admin::promo.ae')->name('promo_edit');

    Route::livewire('/faq', 'pages-admin::faq.list')->name('faq_list');
    Route::livewire('/faq/add', 'pages-admin::faq.ae')->name('faq_add');
    Route::livewire('/faq/edit/{id}', 'pages-admin::faq.ae')->name('faq_edit');
});

