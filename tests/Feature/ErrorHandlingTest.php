<?php

namespace Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    private const GENERICA = 'Não foi possível concluir a operação';

    private string $log;

    protected function setUp(): void
    {
        parent::setUp();

        $this->log = storage_path('framework/testing/erros-'.uniqid().'.log');
        config(['app.debug' => false, 'logging.channels.daily.driver' => 'single',
            'logging.channels.daily.path' => $this->log]);
        Log::forgetChannel('daily');

        Route::middleware('web')->group(function () {
            Route::post('/t/falha/{token}', fn () => throw new RuntimeException('Falha simulada token=abc-secreto'));
            Route::get('/t/banco', fn () => DB::select("select * from tabela_que_nao_existe where x = 'valor-secreto' and y = ?", ['outro-secreto']));
            Route::get('/t/status/{code}', fn (string $code) => abort((int) $code, 'detalhe-interno'));
        });
    }

    protected function tearDown(): void
    {
        @unlink($this->log);
        parent::tearDown();
    }

    public function test_usuario_recebe_mensagem_generica_e_o_log_recebe_tudo(): void
    {
        $user = (new User)->forceFill(['id' => 77]);

        $this->actingAs($user)
            ->post('/t/falha/tk-da-url', ['nome' => 'Maria', 'password' => 'senha-secreta',
                'dados' => ['mp_access_token' => 'APP_USR-123-secreto']])
            ->assertStatus(500)
            ->assertSee(self::GENERICA)
            ->assertDontSee('Falha simulada')
            ->assertDontSee('RuntimeException');

        $log = file_get_contents($this->log);
        foreach (['Falha simulada', 'RuntimeException', 'ErrorHandlingTest.php', '#0 ', '"user_id":77',
            '127.0.0.1', 't/falha/{token}', 'Maria'] as $esperado) {
            $this->assertStringContainsString($esperado, $log);
        }
        foreach (['abc-secreto', 'senha-secreta', 'APP_USR-123-secreto', 'tk-da-url'] as $proibido) {
            $this->assertStringNotContainsString($proibido, $log);
        }
    }

    public function test_falha_de_banco_retorna_500_generico_sem_valores_no_log(): void
    {
        $this->get('/t/banco')->assertStatus(500)->assertSee(self::GENERICA)->assertDontSee('tabela_que_nao_existe');

        $log = file_get_contents($this->log);
        $this->assertStringContainsString('tabela_que_nao_existe', $log);
        $this->assertStringNotContainsString('valor-secreto', $log);
        $this->assertStringNotContainsString('outro-secreto', $log);
    }

    public function test_resposta_json_tambem_e_generica(): void
    {
        $this->getJson('/t/banco')->assertStatus(500)->assertExactJson(
            ['message' => 'Não foi possível concluir a operação. Tente novamente em instantes.']);
    }

    public function test_mensagem_de_erro_nao_cria_linhas_falsas_no_log(): void
    {
        Route::get('/t/linhas', fn () => throw new RuntimeException("a\nERRO-FORJADO"));

        $this->get('/t/linhas')->assertStatus(500);

        $this->assertCount(1, file($this->log));
    }

    public function test_paginas_de_erro_padronizadas(): void
    {
        foreach ([403 => 'Acesso negado', 404 => 'Página não encontrada', 419 => 'Sua sessão expirou',
            500 => self::GENERICA, 429 => 'Muitas tentativas', 503 => 'Em manutenção'] as $code => $texto) {
            $this->get("/t/status/{$code}")->assertStatus($code)->assertSee($texto)->assertDontSee('detalhe-interno');
        }
    }

    public function test_producao_nunca_liga_o_debug(): void
    {
        $original = [$_ENV['APP_ENV'] ?? null, $_SERVER['APP_ENV'] ?? null, $_ENV['APP_DEBUG'] ?? null, $_SERVER['APP_DEBUG'] ?? null];
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'production';
        $_ENV['APP_DEBUG'] = $_SERVER['APP_DEBUG'] = 'true';

        try {
            $this->assertFalse((require config_path('app.php'))['debug']);
        } finally {
            [$_ENV['APP_ENV'], $_SERVER['APP_ENV'], $_ENV['APP_DEBUG'], $_SERVER['APP_DEBUG']] = $original;
        }
    }
}
