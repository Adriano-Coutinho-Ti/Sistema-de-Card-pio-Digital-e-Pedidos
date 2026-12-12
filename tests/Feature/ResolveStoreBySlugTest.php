<?php

namespace Tests\Feature;

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResolveStoreBySlugTest extends TestCase
{
    use RefreshDatabase;

    private function loja(string $slug, StoreStatus $status): Store
    {
        $store = new Store(['name' => "Loja {$slug}", 'slug' => $slug]);
        $store->status = $status;
        $store->save();

        return $store;
    }

    public function test_slug_inexistente_retorna_404_amigavel(): void
    {
        $this->get('/loja-teste')->assertNotFound()->assertSee('Página não encontrada');
    }

    public function test_loja_ativa_ou_em_teste_abre(): void
    {
        $this->loja('loja-ativa', StoreStatus::Active);
        $this->loja('loja-trial', StoreStatus::Trial);

        $this->get('/loja-ativa')->assertOk()->assertSee('Loja loja-ativa');
        $this->get('/LOJA-ATIVA')->assertOk();
        $this->get('/loja-trial')->assertOk();
    }

    public function test_loja_suspensa_vai_para_o_aviso(): void
    {
        $this->loja('loja-suspensa', StoreStatus::Suspended);

        $this->get('/loja-suspensa')->assertRedirect(route('store.unavailable'));
        $this->get('/loja-indisponivel')->assertOk()->assertSee('temporariamente indisponível');
    }

    public function test_loja_cancelada_ou_excluida_retorna_404(): void
    {
        $this->loja('loja-cancelada', StoreStatus::Cancelled);
        $this->loja('loja-excluida', StoreStatus::Active)->delete();

        $this->get('/loja-cancelada')->assertNotFound();
        $this->get('/loja-excluida')->assertNotFound();
    }

    public function test_slug_reservado_nunca_resolve_mesmo_gravado_direto_no_banco(): void
    {
        DB::table('stores')->insert(['uuid' => (string) Str::uuid(), 'name' => 'Invasora',
            'slug' => 'painel-dev', 'status' => 'active']);

        $this->get('/painel-dev')->assertNotFound();
    }

    public function test_loja_atual_nao_vaza_para_a_proxima_requisicao(): void
    {
        $this->loja('loja-ativa', StoreStatus::Active);

        $this->get('/loja-ativa')->assertOk();

        $this->assertFalse(app(CurrentStore::class)->has());
    }
}
