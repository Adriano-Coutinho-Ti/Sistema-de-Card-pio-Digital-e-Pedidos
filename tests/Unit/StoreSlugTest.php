<?php

namespace Tests\Unit;

use App\Support\StoreSlug;
use Tests\TestCase;

class StoreSlugTest extends TestCase
{
    public function test_normaliza_para_minusculo_com_hifens(): void
    {
        $this->assertSame('loja-do-ze', StoreSlug::normalize('  Loja do Zé  '));
    }

    public function test_aceita_slug_valido_nos_limites(): void
    {
        foreach (['abc', 'loja-teste', 'pizza-2', str_repeat('a', 60)] as $slug) {
            $this->assertTrue(StoreSlug::isValid($slug), $slug);
        }
    }

    public function test_rejeita_formato_invalido(): void
    {
        foreach (['ab', str_repeat('a', 61), '-loja', 'loja-', 'loja--x', 'Loja', 'loja_x', 'loja x', "loja\n"] as $slug) {
            $this->assertFalse(StoreSlug::isValid($slug), var_export($slug, true));
        }
    }

    public function test_rejeita_todos_os_slugs_reservados(): void
    {
        $obrigatorios = ['painel-dev', 'admin', 'administrator', 'login', 'logout', 'register', 'cadastro',
            'recuperar-senha', 'reset-password', 'dashboard', 'painel', 'cozinha', 'balcao', 'entregador',
            'delivery', 'api', 'webhooks', 'privacidade', 'termos', 'denuncia', 'planos', 'assinatura',
            'checkout', 'storage', 'assets', 'build', 'livewire', 'sanctum', 'loja-indisponivel'];

        foreach ($obrigatorios as $slug) {
            $this->assertContains($slug, config('reserved_slugs'));
            $this->assertFalse(StoreSlug::isValid($slug), $slug);
        }
    }
}
