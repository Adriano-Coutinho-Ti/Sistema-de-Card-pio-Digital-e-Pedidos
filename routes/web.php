<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\PrivacyPreferenceController;
use App\Support\PanelMenu;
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

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/entrar', [AuthController::class, 'login']);
    Route::get('/criar-loja', [AuthController::class, 'showRegisterStore'])->name('register.store');
    Route::post('/criar-loja', [AuthController::class, 'registerStore'])->middleware('throttle:6,1,criar-loja');
    Route::get('/criar-conta', [AuthController::class, 'showRegisterCustomer'])->name('register.customer');
    Route::post('/criar-conta', [AuthController::class, 'registerCustomer'])->middleware('throttle:6,1,criar-conta');
    Route::get('/recuperar-senha', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/recuperar-senha', [AuthController::class, 'sendResetLink'])->middleware('throttle:6,1,recuperar');
    Route::get('/recuperar-senha/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/recuperar-senha/redefinir', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:6,1,redefinir')->name('password.update');
});

Route::post('/sair', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/preferencias-cookies', [PrivacyPreferenceController::class, 'show'])->name('cookies.show');
Route::post('/preferencias-cookies', [PrivacyPreferenceController::class, 'store'])
    ->middleware('throttle:20,1,cookies')->name('cookies.store');
Route::get('/descadastrar-marketing/{token}', [PrivacyPreferenceController::class, 'unsubscribe'])
    ->middleware(['signed:relative', 'throttle:20,1,descadastro'])->name('marketing.unsubscribe');

Route::view('/termos', 'legal.draft', ['title' => 'Termos de Uso']);
Route::view('/privacidade', 'legal.draft', ['title' => 'Política de Privacidade']);

Route::middleware('panel.dev')->get('/painel-dev', fn () => view('panel.dev'));

// Área da loja. O menu muda por papel, mas quem decide o acesso é o middleware.
Route::middleware('auth')->group(function () {
    $panel = fn (string $title) => fn (Request $request, CurrentStore $current) => view('panel.page', [
        'title' => $title,
        'store' => $current->get(),
        'home' => $request->is('entregador') ? '/entregador' : '/painel',
        'links' => PanelMenu::for($request->attributes->get('store_link')->role),
    ]);

    Route::middleware('store.role:owner,staff')->get('/painel', $panel('Início'));
    Route::middleware('store.role:courier')->get('/entregador', $panel('Entregas'));

    Route::middleware('store.role:owner')->prefix('painel')->group(function () use ($panel) {
        foreach (PanelMenu::OWNER_ONLY as $path => $title) {
            Route::get($path, $panel($title));
        }
    });
});

Route::middleware('store')->prefix('{slug}')->where(['slug' => '[A-Za-z0-9\-]+'])->group(function () {
    Route::get('/', fn (CurrentStore $current) => view('stores.show', ['store' => $current->get()]))
        ->name('store.show');
});
