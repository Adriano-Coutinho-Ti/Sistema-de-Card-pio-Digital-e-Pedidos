<?php

use App\Tenancy\CurrentStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rotas fixas vêm ANTES de {slug}, e cada nova precisa entrar em config/reserved_slugs.php.
Route::view('/', 'welcome');
Route::view('/loja-indisponivel', 'stores.unavailable')->name('store.unavailable');

// Guia dos componentes: só existe no ambiente local.
Route::get('/guia-visual', function (Request $request) {
    abort_unless(app()->isLocal(), 404);

    if ($request->boolean('flash')) {
        session()->now('success', 'Aviso enviado pelo servidor.');
    }

    $panel = $request->query('tema') === 'claro';

    return view('guia-visual', [
        'panel' => $panel,
        'layout' => $panel ? 'layouts.panel' : 'layouts.app',
        'links' => [
            ['label' => 'Destaque', 'url' => '#destaque'],
            ['label' => 'Produtos', 'url' => '#produtos'],
            ['label' => 'Serviços', 'url' => '#servicos'],
            ['label' => 'Carregamento', 'url' => '#carregamento'],
        ],
    ]);
});

Route::middleware('store')->prefix('{slug}')->where(['slug' => '[A-Za-z0-9\-]+'])->group(function () {
    Route::get('/', fn (CurrentStore $current) => view('stores.show', ['store' => $current->get()]))
        ->name('store.show');
});
