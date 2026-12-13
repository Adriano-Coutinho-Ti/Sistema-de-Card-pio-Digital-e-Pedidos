<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\FirstAccessController;
use App\Http\Controllers\PanelDev\DashboardController;
use App\Http\Controllers\PanelDev\IntegrationSettingsController;
use App\Http\Controllers\PanelDev\PlanController;
use App\Http\Controllers\PanelDev\StoreManagementController;
use App\Http\Controllers\PrivacyPreferenceController;
use App\Http\Controllers\StorePanel\StoreSettingsController;
use App\Http\Controllers\StorePanel\StoreTeamController;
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

// Painel da plataforma: todas as ações exigem login e o perfil painel-dev.
Route::middleware(['auth', 'panel.dev'])->prefix('painel-dev')->name('panel-dev.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/lojas', [StoreManagementController::class, 'index'])->name('stores.index');
    Route::get('/lojas/{store}', [StoreManagementController::class, 'show'])->whereNumber('store')->name('stores.show');
    Route::patch('/lojas/{store}/taxa', [StoreManagementController::class, 'updateFee'])->whereNumber('store')->name('stores.fee');
    Route::patch('/lojas/{store}/status', [StoreManagementController::class, 'updateStatus'])->whereNumber('store')->name('stores.status');

    Route::get('/planos', [PlanController::class, 'index'])->name('plans.index');
    Route::get('/planos/novo', [PlanController::class, 'create'])->name('plans.create');
    Route::post('/planos', [PlanController::class, 'store'])->name('plans.store');
    Route::get('/planos/{plan}/editar', [PlanController::class, 'edit'])->whereNumber('plan')->name('plans.edit');
    Route::patch('/planos/{plan}', [PlanController::class, 'update'])->whereNumber('plan')->name('plans.update');
    Route::delete('/planos/{plan}', [PlanController::class, 'destroy'])->whereNumber('plan')->name('plans.destroy');

    Route::get('/integracoes', [IntegrationSettingsController::class, 'edit'])->name('integrations.edit');
    Route::post('/integracoes', [IntegrationSettingsController::class, 'update'])->name('integrations.update');
    Route::post('/integracoes/testar', [IntegrationSettingsController::class, 'test'])
        ->middleware('throttle:10,1,evolution-teste')->name('integrations.test');
});

// Área da loja. O menu muda por papel, mas quem decide o acesso é o middleware.
Route::middleware('auth')->group(function () {
    $panel = fn (string $title) => fn (Request $request, CurrentStore $current) => view('panel.page', [
        'title' => $title,
        'store' => $current->get(),
        'home' => $request->is('entregador') ? '/entregador' : '/painel',
        'links' => PanelMenu::for($request->attributes->get('store_link')->role, $current->get()),
    ]);

    Route::middleware('store.role:owner,staff')->get('/painel', $panel('Início'));
    Route::middleware('store.role:courier')->get('/entregador', $panel('Entregas'));

    Route::middleware('store.role:owner')->prefix('painel')->group(function () use ($panel) {
        foreach (PanelMenu::OWNER_ONLY as $path => $title) {
            Route::get($path, $panel($title));
        }

        // Endereços antigos: levam à tela de configurações da loja em uso.
        foreach (['configuracoes', 'dados-institucionais'] as $path) {
            Route::get($path, fn (CurrentStore $current) => redirect('/painel/'.$current->get()->slug.'/configuracoes'));
        }
    });
});

// Painel da loja: só o dono. A loja do endereço é conferida com o vínculo no banco.
Route::middleware(['auth', 'store.role:owner'])->prefix('painel/{slug}')->where(['slug' => '[A-Za-z0-9\-]+'])->group(function () {
    Route::get('/configuracoes', [StoreSettingsController::class, 'index']);
    Route::match(['post', 'patch'], '/configuracoes/identidade', [StoreSettingsController::class, 'identity']);
    Route::patch('/configuracoes/legal', [StoreSettingsController::class, 'legal']);
    Route::patch('/configuracoes/horarios', [StoreSettingsController::class, 'hours']);
    Route::patch('/configuracoes/recebimento', [StoreSettingsController::class, 'ordering']);

    Route::get('/equipe', [StoreTeamController::class, 'index']);
    Route::post('/equipe', [StoreTeamController::class, 'store'])->middleware('throttle:20,1,equipe');
    Route::get('/equipe/{member}/editar', [StoreTeamController::class, 'edit'])->whereNumber('member');
    Route::patch('/equipe/{member}', [StoreTeamController::class, 'update'])->whereNumber('member');
    Route::patch('/equipe/{member}/acesso', [StoreTeamController::class, 'access'])->whereNumber('member');
    Route::post('/equipe/{member}/senha', [StoreTeamController::class, 'resetPassword'])
        ->whereNumber('member')->middleware('throttle:20,1,equipe-senha');
});

Route::middleware('auth')->group(function () {
    Route::get('/primeiro-acesso', [FirstAccessController::class, 'show']);
    Route::post('/primeiro-acesso', [FirstAccessController::class, 'store'])->middleware('throttle:10,1,primeiro-acesso');
});

Route::middleware('store')->prefix('{slug}')->where(['slug' => '[A-Za-z0-9\-]+'])->group(function () {
    Route::get('/', fn (CurrentStore $current) => view('stores.show', ['store' => $current->get()]))
        ->name('store.show');
    Route::get('/privacidade', fn (CurrentStore $current) => view('stores.privacy', ['store' => $current->get()]))
        ->name('store.privacy');
});
