<?php

namespace Tests\Feature;

use App\Enums\StoreStatus;
use App\Enums\UserRole;
use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private const RESTRITAS = ['/painel/financeiro', '/painel/assinatura', '/painel/mercado-pago',
        '/painel/configuracoes', '/painel/dados-institucionais'];

    private string $log;

    private Store $loja;

    protected function setUp(): void
    {
        parent::setUp();

        $this->log = storage_path('framework/testing/seguranca-'.uniqid().'.log');
        config(['logging.channels.security.driver' => 'single', 'logging.channels.security.path' => $this->log]);
        Log::forgetChannel('security');

        $this->loja = Store::create(['name' => 'Loja A', 'slug' => 'loja-a']);
    }

    protected function tearDown(): void
    {
        @unlink($this->log);
        parent::tearDown();
    }

    private function membro(UserRole $role, ?Store $loja = null, bool $ativo = true): User
    {
        $user = User::factory()->create();
        StoreUser::link($loja ?? $this->loja, $user, $role, $ativo);

        return $user;
    }

    private function como(User $user, ?Store $loja = null): static
    {
        return $this->actingAs($user)->withSession(['store_id' => ($loja ?? $this->loja)->id]);
    }

    public function test_visitante_vai_para_o_login(): void
    {
        foreach (['/painel', '/entregador', ...self::RESTRITAS] as $url) {
            $this->get($url)->assertRedirect('/entrar');
        }
    }

    public function test_dono_acessa_tudo_da_propria_loja(): void
    {
        $dono = $this->membro(UserRole::Owner);

        foreach (['/painel', ...self::RESTRITAS] as $url) {
            $resposta = $this->como($dono)->get($url);
            in_array($url, ['/painel/configuracoes', '/painel/dados-institucionais']) ? $resposta->assertRedirect('/painel/loja-a/configuracoes') : $resposta->assertOk();
        }
    }

    public function test_equipe_nao_acessa_financeiro_nem_configuracoes(): void
    {
        $equipe = $this->membro(UserRole::Staff);

        $this->como($equipe)->get('/painel')->assertOk()->assertDontSee('/painel/financeiro');
        foreach (self::RESTRITAS as $url) {
            $this->como($equipe)->get($url)->assertForbidden();
        }

        $log = file_get_contents($this->log);
        $this->assertStringContainsString('painel/financeiro', $log);
        $this->assertStringContainsString('"user_id":'.$equipe->id, $log);
    }

    public function test_entregador_e_cliente_ficam_fora_do_painel(): void
    {
        $entregador = $this->membro(UserRole::Courier);
        $cliente = User::factory()->create();

        $this->como($entregador)->get('/entregador')->assertOk();
        $this->como($entregador)->get('/painel')->assertForbidden();
        $this->como($cliente)->get('/painel')->assertForbidden();
        $this->como($cliente)->get('/entregador')->assertForbidden();
    }

    public function test_bloqueia_acesso_cruzado_entre_lojas(): void
    {
        $outra = Store::create(['name' => 'Loja B', 'slug' => 'loja-b']);
        $donoA = $this->membro(UserRole::Owner);
        $equipeAqueEDonoDeB = $this->membro(UserRole::Staff);
        StoreUser::link($outra, $equipeAqueEDonoDeB, UserRole::Owner);

        // sessão apontando para loja sem vínculo; parâmetros na URL são ignorados
        $this->como($donoA, $outra)->get('/painel/financeiro')->assertForbidden();
        $this->como($donoA)->get('/painel?store_id='.$outra->id.'&role=owner')->assertOk()->assertSee('Loja A')
            ->assertDontSee('Loja B');
        // o papel é o da loja da sessão, não o maior que a pessoa tiver
        $this->como($equipeAqueEDonoDeB, $this->loja)->get('/painel/financeiro')->assertForbidden();
        $this->como($equipeAqueEDonoDeB, $outra)->get('/painel/financeiro')->assertOk();
    }

    public function test_vinculo_desativado_e_loja_cancelada_perdem_o_acesso(): void
    {
        $inativo = $this->membro(UserRole::Owner, ativo: false);
        $this->como($inativo)->get('/painel')->assertForbidden();

        $dono = $this->membro(UserRole::Owner);
        $equipe = $this->membro(UserRole::Staff);

        $this->loja->forceFill(['status' => StoreStatus::Suspended])->save();
        $this->como($dono)->get('/painel')->assertOk();
        $this->como($equipe)->get('/painel')->assertForbidden();

        $this->loja->forceFill(['status' => StoreStatus::Cancelled])->save();
        $this->como($dono)->get('/painel')->assertForbidden();
    }

    public function test_a_loja_da_sessao_nao_vaza_para_a_proxima_requisicao(): void
    {
        $this->como($this->membro(UserRole::Owner))->get('/painel')->assertOk();

        $this->assertFalse(app(CurrentStore::class)->has());
    }

    public function test_painel_dev_so_para_o_perfil_dev(): void
    {
        $this->get('/painel-dev')->assertRedirect('/entrar');
        $this->como($this->membro(UserRole::Owner))->get('/painel-dev')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/painel-dev?is_platform_dev=1')->assertForbidden();
        $this->actingAs(User::factory()->platformDev()->create())->get('/painel-dev')->assertOk();

        $this->assertStringContainsString('painel-dev', file_get_contents($this->log));
    }

    public function test_login_leva_cada_perfil_ao_seu_lugar(): void
    {
        $perfis = [
            '/painel-dev' => User::factory()->platformDev()->create(),
            '/painel' => $this->membro(UserRole::Staff),
            '/entregador' => $this->membro(UserRole::Courier),
            '/' => User::factory()->create(),
        ];

        foreach ($perfis as $destino => $user) {
            $this->post('/entrar', ['email' => $user->email, 'password' => 'Senha-Forte1'])->assertRedirect($destino);
            $this->post('/sair');
            $this->flushSession();
        }
    }

    public function test_quem_ja_entrou_nao_ve_o_login_e_vai_para_a_sua_area(): void
    {
        $this->actingAs($this->membro(UserRole::Staff))->get('/entrar')->assertRedirect('/painel');
        $this->actingAs($this->membro(UserRole::Courier))->get('/criar-loja')->assertRedirect('/entregador');
    }
}
