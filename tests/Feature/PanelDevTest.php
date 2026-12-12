<?php

namespace Tests\Feature;

use App\Enums\StoreStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PlatformSetting;
use App\Models\SaasPlan;
use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use LogicException;
use Tests\TestCase;

class PanelDevTest extends TestCase
{
    use RefreshDatabase;

    private const PARTIAL = ['X-Requested-With' => 'XMLHttpRequest'];

    private User $dev;

    private Store $loja;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->dev = User::factory()->platformDev()->create();
        $this->loja = Store::create(['name' => 'Cantina Bela', 'slug' => 'cantina-bela', 'cnpj' => '12.345.678/0001-90']);
    }

    private function plano(array $extra = []): array
    {
        return ['name' => 'Essencial', 'description' => 'Cardápio e pedidos.', 'price_monthly' => '79,90',
            'billing_cycle_days' => '30', 'trial_days' => '7', 'max_products' => '', 'is_active' => '1', ...$extra];
    }

    private function integracoes(array $extra = []): array
    {
        return ['evolution_url' => 'https://evo.exemplo.com', 'evolution_api_key' => 'chave-evolution-123456ab',
            'mp_public_key' => 'APP_USR-publica', 'mp_access_token' => 'APP_USR-segredo-99887766',
            'mp_client_id' => '123456', 'mp_client_secret' => 'segredo-oauth-55443322',
            'n8n_webhook_url' => 'https://n8n.exemplo.com/webhook', ...$extra];
    }

    public function test_so_o_painel_dev_acessa_qualquer_rota(): void
    {
        $plano = SaasPlan::create(['name' => 'X', 'price_monthly' => 10]);
        $dono = User::factory()->create();
        StoreUser::link($this->loja, $dono, UserRole::Owner);
        $id = $this->loja->id;
        $rotas = [
            ['get', '/painel-dev'], ['get', '/painel-dev/lojas'], ['get', "/painel-dev/lojas/$id"],
            ['get', '/painel-dev/lojas/999999'], ['patch', "/painel-dev/lojas/$id/taxa"],
            ['patch', "/painel-dev/lojas/$id/status"], ['get', '/painel-dev/planos'], ['get', '/painel-dev/planos/novo'],
            ['post', '/painel-dev/planos'], ['get', "/painel-dev/planos/{$plano->id}/editar"],
            ['patch', "/painel-dev/planos/{$plano->id}"], ['delete', "/painel-dev/planos/{$plano->id}"],
            ['get', '/painel-dev/integracoes'], ['post', '/painel-dev/integracoes'], ['post', '/painel-dev/integracoes/testar'],
        ];

        foreach ($rotas as [$verbo, $url]) {
            $this->$verbo($url)->assertRedirect('/entrar');
        }
        foreach ($rotas as [$verbo, $url]) {
            $this->actingAs($dono)->withSession(['store_id' => $id])->$verbo($url, ['marketplace_fee_percent' => '9'])->assertForbidden();
        }

        $this->assertSame('1.00', $this->loja->fresh()->marketplace_fee_percent);
        $this->assertSame(0, PlatformSetting::count() + AuditLog::count());
    }

    public function test_dashboard_mostra_quatro_indicadores(): void
    {
        $this->actingAs($this->dev)->get('/painel-dev')->assertOk()->assertSee('Lojas ativas')
            ->assertSee('Lojas inadimplentes')->assertSee('Receita de assinaturas')->assertSee('Volume transacionado');
    }

    public function test_lista_abre_com_esqueleto_e_os_dados_vem_na_parte_carregada(): void
    {
        $this->actingAs($this->dev)->get('/painel-dev/lojas')->assertOk()->assertSee('data-ui="skeleton-table"', false);

        $this->actingAs($this->dev)->get('/painel-dev/lojas', self::PARTIAL)->assertOk()
            ->assertSee('Cantina Bela')->assertSee('1,00%')->assertDontSee('<html', false);
        $this->actingAs($this->dev)->get('/painel-dev/lojas?sem_js=1')->assertOk()->assertSee('Cantina Bela');
    }

    public function test_busca_por_nome_slug_e_cnpj_e_filtro_por_status(): void
    {
        Store::create(['name' => 'Pastel do Zé', 'slug' => 'pastel-do-ze'])->forceFill(['status' => StoreStatus::Overdue])->save();
        $ver = fn (string $query) => $this->actingAs($this->dev)->get('/painel-dev/lojas?'.$query, self::PARTIAL)->assertOk();

        foreach (['q=cantina', 'q=cantina-be', 'q=12345678000190', 'q=12.345.678', 'status=trial'] as $query) {
            $ver($query)->assertSee('Cantina Bela')->assertDontSee('Pastel do Zé');
        }
        $ver('status=overdue')->assertSee('Pastel do Zé')->assertDontSee('Cantina Bela');
        $ver('q=%25')->assertSee('Nenhuma loja encontrada');
        $ver('status=qualquer')->assertSee('Cantina Bela')->assertSee('Pastel do Zé');
    }

    public function test_altera_a_taxa_com_auditoria_e_aviso(): void
    {
        $this->actingAs($this->dev)->from('/painel-dev/lojas')
            ->patch("/painel-dev/lojas/{$this->loja->id}/taxa", ['marketplace_fee_percent' => '2,5'])
            ->assertRedirect('/painel-dev/lojas')->assertSessionHas('updated');

        $this->assertSame('2.50', $this->loja->fresh()->marketplace_fee_percent);
        $log = AuditLog::firstOrFail();
        $this->assertSame('store.fee', $log->action);
        $this->assertSame($this->dev->id, $log->user_id);
        $this->assertEquals(['from' => '1.00', 'to' => '2.50'], $log->details);
    }

    public function test_taxa_fora_da_faixa_e_recusada(): void
    {
        foreach (['-1', '50.01', '101', '2.555', 'abc', ''] as $valor) {
            $this->actingAs($this->dev)->patch("/painel-dev/lojas/{$this->loja->id}/taxa", ['marketplace_fee_percent' => $valor])
                ->assertSessionHasErrors('marketplace_fee_percent');
        }
        foreach (['0', '50'] as $valor) {
            $this->actingAs($this->dev)->patch("/painel-dev/lojas/{$this->loja->id}/taxa", ['marketplace_fee_percent' => $valor])
                ->assertSessionHasNoErrors();
        }
    }

    public function test_suspende_e_reativa_voltando_ao_status_anterior(): void
    {
        $url = "/painel-dev/lojas/{$this->loja->id}/status";

        $this->actingAs($this->dev)->patch($url, ['action' => 'suspend'])->assertSessionHas('updated');
        $this->assertSame(StoreStatus::Suspended, $this->loja->fresh()->status);
        $this->get('/cantina-bela')->assertRedirect('/loja-indisponivel');

        $this->actingAs($this->dev)->patch($url, ['action' => 'suspend']);
        $this->actingAs($this->dev)->patch($url, ['action' => 'reactivate']);
        $this->assertSame(StoreStatus::Trial, $this->loja->fresh()->status);
        $this->assertSame(2, AuditLog::count(), 'repetir a mesma ação não gera registro');

        $this->actingAs($this->dev)->patch($url, ['action' => 'apagar'])->assertSessionHasErrors('action');
        $this->loja->forceFill(['status' => StoreStatus::Cancelled])->save();
        $this->actingAs($this->dev)->patch($url, ['action' => 'reactivate']);
        $this->assertSame(StoreStatus::Cancelled, $this->loja->fresh()->status);
    }

    public function test_cria_edita_e_exclui_planos(): void
    {
        $this->actingAs($this->dev)->post('/painel-dev/planos', $this->plano())->assertRedirect('/painel-dev/planos');

        $plano = SaasPlan::firstOrFail();
        $this->assertSame('79.90', $plano->price_monthly);
        $this->assertNull($plano->max_products);
        $this->get('/painel-dev/planos')->assertSee('R$ 79,90')->assertSee('7 dias de teste')
            ->assertSee('arrependimento')->assertSee('taxa de marketplace')->assertSee('Sem taxas ocultas');

        $this->patch("/painel-dev/planos/{$plano->id}", $this->plano(['name' => 'Pro', 'price_monthly' => '129', 'is_active' => null]));
        $this->assertSame(['Pro', '129.00', false], [$plano->fresh()->name, $plano->fresh()->price_monthly, $plano->fresh()->is_active]);

        foreach (['price_monthly' => '-1', 'name' => '', 'billing_cycle_days' => '0', 'trial_days' => '-3', 'max_products' => '0'] as $campo => $valor) {
            $this->post('/painel-dev/planos', $this->plano([$campo => $valor]))->assertSessionHasErrors($campo);
        }

        $this->delete("/painel-dev/planos/{$plano->id}")->assertSessionHas('deleted');
        $this->assertSame(0, SaasPlan::count());
        $this->assertSame(3, AuditLog::count());
    }

    public function test_integracoes_sao_criptografadas_e_nunca_voltam_para_a_pagina(): void
    {
        $this->actingAs($this->dev)->post('/painel-dev/integracoes', $this->integracoes())->assertSessionHas('updated');

        $banco = json_encode(DB::table('platform_settings')->get());
        foreach (['chave-evolution-123456ab', 'APP_USR-segredo-99887766', 'segredo-oauth-55443322', 'evo.exemplo.com'] as $texto) {
            $this->assertStringNotContainsString($texto, $banco);
        }
        $this->assertSame('APP_USR-segredo-99887766', PlatformSetting::value('mp_access_token'));
        $this->assertSame($this->dev->id, PlatformSetting::where('key', 'mp_access_token')->value('updated_by'));

        $html = $this->get('/painel-dev/integracoes')->assertOk()->assertSee('••••••••56ab')->assertSee('••••••••7766')
            ->assertSee('https://evo.exemplo.com')->getContent();
        foreach (['chave-evolution-123456ab', 'APP_USR-segredo-99887766', 'segredo-oauth-55443322'] as $segredo) {
            $this->assertStringNotContainsString($segredo, $html);
        }
        $this->assertStringNotContainsString('segredo', json_encode(AuditLog::all()));
    }

    public function test_campo_secreto_vazio_mantem_o_valor_e_remover_apaga(): void
    {
        $this->actingAs($this->dev)->post('/painel-dev/integracoes', $this->integracoes());

        $this->post('/painel-dev/integracoes', $this->integracoes(['evolution_api_key' => '', 'mp_access_token' => '',
            'mp_client_secret' => '', 'remove' => ['mp_client_secret'], 'n8n_webhook_url' => '']));

        $this->assertSame('chave-evolution-123456ab', PlatformSetting::value('evolution_api_key'));
        $this->assertSame('APP_USR-segredo-99887766', PlatformSetting::value('mp_access_token'));
        $this->assertNull(PlatformSetting::value('mp_client_secret'));
        $this->assertNull(PlatformSetting::value('n8n_webhook_url'));
    }

    public function test_trocar_o_endereco_da_evolution_exige_a_chave_de_novo(): void
    {
        $this->actingAs($this->dev)->post('/painel-dev/integracoes', $this->integracoes());

        $this->post('/painel-dev/integracoes', $this->integracoes(['evolution_url' => 'https://outro.exemplo.com', 'evolution_api_key' => '']))
            ->assertSessionHasErrors('evolution_api_key');
        $this->assertSame('https://evo.exemplo.com', PlatformSetting::value('evolution_url'));
    }

    public function test_segredo_nao_fica_na_sessao_quando_ha_erro(): void
    {
        $this->actingAs($this->dev)->post('/painel-dev/integracoes', $this->integracoes(['evolution_url' => 'nao-e-url']))
            ->assertSessionHasErrors('evolution_url');

        foreach (['evolution_api_key', 'mp_access_token', 'mp_client_secret'] as $campo) {
            $this->assertNull(session()->getOldInput($campo));
        }
    }

    public function test_teste_de_conexao_da_evolution(): void
    {
        $this->actingAs($this->dev)->post('/painel-dev/integracoes/testar')->assertSessionHas('error');
        $this->post('/painel-dev/integracoes', $this->integracoes());

        Http::fake(['evo.exemplo.com/instance/fetchInstances' => Http::sequence()->push([], 200)->push('chave-evolution-123456ab', 401)]);
        $this->post('/painel-dev/integracoes/testar')->assertSessionHas('success');
        Http::assertSent(fn ($request) => $request->hasHeader('apikey', 'chave-evolution-123456ab'));

        $this->post('/painel-dev/integracoes/testar')->assertSessionHas('error');
        $this->assertStringNotContainsString('chave-evolution', session('error'));

        Http::fake(fn () => throw new ConnectionException('falha com chave-evolution-123456ab'));
        $this->post('/painel-dev/integracoes/testar')->assertSessionHas('error');
        $this->assertStringNotContainsString('chave-evolution', session('error'));
    }

    public function test_auditoria_nao_pode_ser_alterada(): void
    {
        $this->actingAs($this->dev)->patch("/painel-dev/lojas/{$this->loja->id}/taxa", ['marketplace_fee_percent' => '3']);

        $this->expectException(LogicException::class);
        AuditLog::firstOrFail()->delete();
    }
}
