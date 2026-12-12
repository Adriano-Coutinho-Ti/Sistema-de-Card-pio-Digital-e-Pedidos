<?php

use App\Tenancy\CurrentStore;
use Illuminate\Support\Facades\Route;

// Rotas fixas vêm ANTES de {slug}, e cada nova precisa entrar em config/reserved_slugs.php.
Route::view('/', 'welcome');
Route::view('/loja-indisponivel', 'stores.unavailable')->name('store.unavailable');

Route::middleware('store')->prefix('{slug}')->where(['slug' => '[A-Za-z0-9\-]+'])->group(function () {
    Route::get('/', fn (CurrentStore $current) => view('stores.show', ['store' => $current->get()]))
        ->name('store.show');
});
