<?php

namespace Tests\Feature;

use App\Models\ConsentLog;
use App\Models\Store;
use App\Models\User;
use App\Services\LgpdConsentService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class LgpdTest extends TestCase
{
    use RefreshDatabase;

    private const SENHA = 'Senha-Forte1';

    private function cliente(array $extra = []): array
    {
        return ['name' => 'Ana Lima', 'email' => 'ana@exemplo.com', 'birth_date' => '1995-03-02',
            'password' => self::SENHA, 'terms' => '1', ...$extra];
    }

    private function lojista(array $extra = []): array
    {
        return [...$this->cliente(), 'phone' => '11988887777', 'store_name' => 'Loja Ana', 'slug' => 'loja-ana', ...$extra];
    }

    private function responsavel(): array
    {
        return ['parental_name' => 'Carlos Lima', 'parental_relationship' => 'pai', 'parental_authorization' => '1'];
    }

    private function registros(): array
    {
        return ConsentLog::orderBy('id')->get()->mapWithKeys(fn (ConsentLog $log) => [$log->consent_type => $log->granted])->all();
    }

    public function test_cliente_se_cadastra_com_aceite_registrado_e_sem_marketing(): void
    {
        $this->get('/criar-conta')->assertOk()->assertSee('name="terms"', false)->assertDontSee('name="phone"', false);

        $this->post('/criar-conta', $this->cliente())->assertRedirect('/');

        $user = User::firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame(['terms_privacy' => true, 'marketing_email' => false], $this->registros());

        $log = ConsentLog::firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame(config('lgpd.policy_version'), $log->policy_version);
        $this->assertNotNull($log->created_at);
        $this->assertSame(64, strlen($log->ip_hash));
        $this->assertNotSame(hash('sha256', '127.0.0.1'), $log->ip_hash);
        $this->assertStringNotContainsString('127.0.0.1', json_encode(DB::table('consent_logs')->get()));
    }

    public function test_sem_aceite_nenhum_cadastro_e_concluido(): void
    {
        $this->post('/criar-conta', $this->cliente(['terms' => '']))->assertSessionHasErrors('terms');
        $this->post('/criar-loja', $this->lojista(['terms' => '']))->assertSessionHasErrors('terms');

        $this->assertSame(0, User::count() + ConsentLog::count() + Store::count());
    }

    public function test_menor_sem_responsavel_e_bloqueado_nos_dois_cadastros(): void
    {
        $menor = ['birth_date' => now()->subYears(17)->toDateString()];

        foreach (['/criar-conta' => $this->cliente($menor), '/criar-loja' => $this->lojista($menor)] as $url => $dados) {
            $this->post($url, $dados)->assertSessionHasErrors(['parental_name', 'parental_relationship', 'parental_authorization']);
        }
        $this->assertStringContainsString('menor de 18', session('errors')->first('parental_name'));
        $this->assertSame(0, User::count() + ConsentLog::count());
    }

    public function test_menor_com_responsavel_e_salvo_com_log_de_autorizacao(): void
    {
        $this->post('/criar-loja', $this->lojista([
            'birth_date' => now()->subYears(17)->toDateString(), ...$this->responsavel(),
        ]))->assertRedirect('/painel');

        $user = User::firstOrFail();
        $this->assertSame('Carlos Lima', $user->parental_consent_name);
        $this->assertSame('pai', $user->parental_consent_relationship);
        $this->assertNotNull($user->parental_consent_at);
        $this->assertTrue($this->registros()['parental_authorization']);
    }

    public function test_quem_tem_18_nao_guarda_dados_de_responsavel(): void
    {
        $this->post('/criar-conta', $this->cliente([
            'birth_date' => now()->subYears(18)->toDateString(), ...$this->responsavel(),
        ]))->assertRedirect('/');

        $this->assertNull(User::firstOrFail()->parental_consent_name);
        $this->assertArrayNotHasKey('parental_authorization', $this->registros());
    }

    public function test_datas_de_nascimento_invalidas_sao_recusadas_com_mensagem_clara(): void
    {
        foreach ([now()->addDay()->toDateString() => 'futuro', '1899-12-31' => 'válida', 'ontem' => 'válida'] as $data => $trecho) {
            $this->post('/criar-conta', $this->cliente(['birth_date' => $data]))->assertSessionHasErrors('birth_date');
            $this->assertStringContainsString($trecho, session('errors')->first('birth_date'));
        }
    }

    public function test_marketing_nunca_vem_marcado_e_o_aceite_e_registrado(): void
    {
        foreach (['/criar-conta', '/criar-loja'] as $url) {
            $html = $this->get($url)->getContent();
            preg_match('/<input[^>]*name="marketing_opt_in"[^>]*>/', $html, $campo);
            $this->assertStringNotContainsString('checked', $campo[0]);
        }

        $this->post('/criar-conta', $this->cliente(['marketing_opt_in' => '1']));
        $this->assertTrue($this->registros()['marketing_email']);
        $this->assertNotNull(User::firstOrFail()->marketing_opt_in_at);
    }

    public function test_registro_de_consentimento_nao_pode_ser_alterado_nem_apagado(): void
    {
        $this->post('/criar-conta', $this->cliente());
        $log = ConsentLog::firstOrFail();

        foreach ([fn () => $log->forceFill(['granted' => false])->save(), fn () => $log->delete()] as $tentativa) {
            try {
                $tentativa();
                $this->fail('A trilha de auditoria foi alterada.');
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }

        User::firstOrFail()->delete();
        $this->assertSame(2, ConsentLog::count());
    }

    public function test_link_de_descadastro_revoga_em_um_clique(): void
    {
        $user = User::factory()->create(['marketing_opt_in' => true]);
        $url = app(LgpdConsentService::class)->unsubscribeUrl($user);
        $this->assertStringStartsWith(config('app.url').'/descadastrar-marketing/', $url);
        $caminho = substr($url, strlen(config('app.url')));

        $this->get($caminho)->assertOk()->assertSee('não receberá');
        $this->assertFalse($user->fresh()->marketing_opt_in);
        $this->assertFalse($this->registros()['marketing_email']);

        $this->get($caminho)->assertOk();
        $this->assertSame(1, ConsentLog::count(), 'repetir o clique não duplica o registro');
    }

    public function test_link_de_descadastro_adulterado_e_recusado(): void
    {
        $user = User::factory()->create(['marketing_opt_in' => true]);
        $caminho = substr(app(LgpdConsentService::class)->unsubscribeUrl($user), strlen(config('app.url')));

        $this->get(preg_replace('/signature=\w+/', 'signature=errada', $caminho))->assertForbidden();
        $this->get('/descadastrar-marketing/'.$user->fresh()->marketing_unsubscribe_token)->assertForbidden();
        $this->assertTrue($user->fresh()->marketing_opt_in);
    }

    public function test_email_tem_link_de_descadastro_no_rodape(): void
    {
        $user = User::factory()->create();
        $mail = (new ResetPassword('token-de-teste'))->toMail($user);
        $html = (string) $mail->render();

        $this->assertStringContainsString('/descadastrar-marketing/'.$user->fresh()->marketing_unsubscribe_token, $html);
        $this->assertStringContainsString('/recuperar-senha/token-de-teste', $html);
    }

    public function test_visitante_ve_o_banner_e_o_link_no_rodape_sem_rastreadores(): void
    {
        $html = $this->get('/entrar')->assertOk()->assertSee('Recusar opcionais')->assertSee('Configurar preferências')
            ->assertSee('Aceitar selecionados')->assertSee('Aceitar todos')->assertSee('Preferências de Cookies')->getContent();

        preg_match_all('/<input[^>]*name="(analytics|marketing)"[^>]*>/', $html, $campos);
        $this->assertCount(2, $campos[0]);
        foreach ($campos[0] as $campo) {
            $this->assertStringNotContainsString('checked', $campo);
        }
        $this->assertDoesNotMatchRegularExpression('/<script[^>]+src="(https?:)?\/\/(?!localhost)/', $html);
    }

    public function test_recusar_e_aceitar_cookies_grava_a_escolha(): void
    {
        $this->from('/entrar')->post('/preferencias-cookies', ['choice' => 'reject', 'analytics' => '1'])
            ->assertRedirect('/entrar')->assertCookie('consentimento');
        $this->assertSame(['analytics_cookies' => false, 'marketing_pixels' => false], $this->registros());

        $this->postJson('/preferencias-cookies', ['choice' => 'selected', 'analytics' => '1'])
            ->assertOk()->assertJson(['analytics' => true, 'marketing' => false]);
        $this->postJson('/preferencias-cookies', ['choice' => 'all'])->assertJson(['analytics' => true, 'marketing' => true]);
        $this->postJson('/preferencias-cookies', ['choice' => 'qualquer'])->assertStatus(422);
        $this->assertSame(6, ConsentLog::count());
    }

    public function test_scripts_opcionais_ficam_inertes_ate_o_consentimento(): void
    {
        config(['lgpd.scripts' => ['analytics' => ['https://rastreador.exemplo/a.js']]]);

        $html = $this->get('/entrar')->getContent();

        $this->assertStringContainsString('<template data-consent="analytics">', $html);
        $this->assertSame(1, substr_count($html, 'rastreador.exemplo'));
    }
}
