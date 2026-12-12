<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const SENHA = 'Senha-Forte1';

    private function usuario(array $extra = []): User
    {
        return User::factory()->create(['password' => self::SENHA, ...$extra]);
    }

    private function cadastro(array $extra = []): array
    {
        return [
            'name' => 'Maria Souza', 'email' => 'Maria@Exemplo.com', 'phone' => '(11) 98888-7777',
            'birth_date' => '1990-05-10', 'password' => self::SENHA, 'store_name' => 'Pizzaria da Maria',
            'slug' => 'Pizzaria da Maria', 'terms' => '1', ...$extra,
        ];
    }

    public function test_telas_de_acesso_abrem_com_os_textos_pedidos(): void
    {
        $this->get('/entrar')->assertOk()->assertSee('Entrar no sistema')->assertSee('Esqueci minha senha')
            ->assertSee('Cadastrar minha loja');
        $this->get('/criar-loja')->assertOk()->assertSee('name="terms"', false)->assertSee('name="marketing_opt_in"', false);
        $this->get('/recuperar-senha')->assertOk();
        $this->get('/termos')->assertOk();
        $this->get('/privacidade')->assertOk();
    }

    public function test_o_primeiro_campo_com_erro_recebe_o_foco(): void
    {
        $html = $this->followingRedirects()->from('/criar-loja')
            ->post('/criar-loja', $this->cadastro(['phone' => '1', 'password' => 'x']))->getContent();

        $this->assertSame(1, substr_count($html, 'autofocus'));
        $this->assertMatchesRegularExpression('/id="phone"[^>]*autofocus/s', $html);
    }

    public function test_senha_e_gravada_com_argon2id(): void
    {
        $user = $this->usuario();
        $hash = DB::table('users')->where('id', $user->id)->value('password');

        $this->assertStringStartsWith('$argon2id$', $hash);
        $this->assertStringNotContainsString(self::SENHA, $hash);
        $this->assertTrue(Hash::check(self::SENHA, $hash));
    }

    public function test_cadastro_cria_usuario_loja_e_vinculo_de_dono(): void
    {
        $this->post('/criar-loja', $this->cadastro())->assertRedirect('/painel');

        $user = User::where('email', 'maria@exemplo.com')->firstOrFail();
        $store = Store::where('slug', 'pizzaria-da-maria')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Owner, $user->linkTo($store)->role);
        $this->assertSame($store->id, session('store_id'));
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertFalse($user->marketing_opt_in);
        $this->assertNull($user->marketing_opt_in_at);
        $this->assertSame('11988887777', $user->phone);
    }

    public function test_cadastro_ignora_campos_que_dariam_privilegio(): void
    {
        $this->post('/criar-loja', $this->cadastro([
            'is_platform_dev' => '1', 'role' => 'courier', 'status' => 'active', 'marketplace_fee_percent' => '0',
            'marketing_opt_in' => '1',
        ]));

        $user = User::firstOrFail();
        $store = Store::firstOrFail();
        $this->assertFalse($user->is_platform_dev);
        $this->assertSame(UserRole::Owner, $user->linkTo($store)->role);
        $this->assertSame('trial', $store->status->value);
        $this->assertSame('1.00', $store->marketplace_fee_percent);
        $this->assertNotNull($user->marketing_opt_in_at);
    }

    public function test_cadastro_recusa_dados_invalidos_sem_criar_nada(): void
    {
        $this->usuario(['email' => 'ja@existe.com']);
        $casos = [
            'password' => ['curta1A', 'semmaiuscula1', 'SEMMINUSCULA1', 'SemNumeroAqui'],
            'slug' => ['ab', 'painel', 'entrar', 'sair', 'criar-loja', 'painel-dev'],
            'email' => ['ja@existe.com', 'nao-e-email'],
            'birth_date' => [now()->subYears(17)->toDateString(), 'ontem'],
            'phone' => ['123'],
            'terms' => [''],
        ];

        foreach ($casos as $campo => $valores) {
            foreach ($valores as $valor) {
                $this->app['cache']->flush();
                $this->post('/criar-loja', $this->cadastro([$campo => $valor]))->assertSessionHasErrors($campo);
            }
        }

        $this->assertSame(1, User::count());
        $this->assertSame(0, Store::count());
        $this->assertGuest();
    }

    public function test_slug_ja_usado_ate_por_loja_excluida_e_recusado(): void
    {
        Store::create(['name' => 'X', 'slug' => 'pizzaria-da-maria'])->delete();

        $this->post('/criar-loja', $this->cadastro())->assertSessionHasErrors('slug');
    }

    public function test_login_e_logout(): void
    {
        $user = $this->usuario(['email' => 'a@b.com']);

        $this->post('/entrar', ['email' => 'A@B.com ', 'password' => self::SENHA])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post('/sair')->assertRedirect('/entrar');
        $this->assertGuest();
    }

    public function test_credenciais_invalidas_tem_a_mesma_mensagem(): void
    {
        $this->usuario(['email' => 'a@b.com']);

        foreach (['a@b.com', 'ninguem@b.com'] as $email) {
            $this->post('/entrar', ['email' => $email, 'password' => 'Errada123'])
                ->assertSessionHasErrors(['email' => 'E-mail ou senha inválidos.']);
        }
        $this->assertGuest();
    }

    public function test_bloqueia_apos_cinco_tentativas_por_email_e_por_ip(): void
    {
        $this->usuario(['email' => 'a@b.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/entrar', ['email' => 'a@b.com', 'password' => 'Errada123']);
        }
        $this->post('/entrar', ['email' => 'a@b.com', 'password' => self::SENHA]);
        $this->assertGuest();
        $this->assertStringContainsString('Muitas tentativas', session('error'));

        // mesmo e-mail a partir de outro IP, e outro e-mail a partir do mesmo IP
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])
            ->post('/entrar', ['email' => 'a@b.com', 'password' => self::SENHA]);
        $this->assertGuest();
        $this->usuario(['email' => 'c@d.com']);
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->post('/entrar', ['email' => 'c@d.com', 'password' => self::SENHA]);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/entrar', ['email' => 'a@b.com', 'password' => self::SENHA]);
        $this->assertAuthenticated();
    }

    public function test_recuperacao_de_senha_nao_revela_contas_e_troca_a_senha(): void
    {
        Notification::fake();
        $user = $this->usuario(['email' => 'a@b.com']);

        $existe = $this->post('/recuperar-senha', ['email' => 'a@b.com'])->getSession()->get('success');
        $naoExiste = $this->post('/recuperar-senha', ['email' => 'x@y.com'])->getSession()->get('success');
        $this->assertNotNull($existe);
        $this->assertSame($existe, $naoExiste);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token, $user) {
            $token = $n->token;
            $this->assertStringStartsWith(config('app.url').'/recuperar-senha/', $n->toMail($user)->actionUrl);

            return true;
        });

        $this->get("/recuperar-senha/{$token}?email=a@b.com")->assertOk();
        $this->post('/recuperar-senha/redefinir', ['token' => $token, 'email' => 'a@b.com', 'password' => 'Nova-Senha9'])
            ->assertRedirect('/entrar');
        $this->assertTrue(Hash::check('Nova-Senha9', $user->fresh()->password));

        $this->post('/recuperar-senha/redefinir', ['token' => $token, 'email' => 'a@b.com', 'password' => 'Outra-Senha9'])
            ->assertSessionHasErrors('email');
    }

    public function test_comando_cria_o_perfil_painel_dev_e_retoma_conta_existente(): void
    {
        $this->usuario(['email' => 'dev@b.com']);
        putenv('PANEL_DEV_EMAIL=dev@b.com');
        putenv('PANEL_DEV_PASSWORD=Chave-Muito-Forte9');

        try {
            $this->artisan('painel-dev:criar')->assertSuccessful();
        } finally {
            putenv('PANEL_DEV_EMAIL');
            putenv('PANEL_DEV_PASSWORD');
        }

        $user = User::where('email', 'dev@b.com')->firstOrFail();
        $this->assertTrue($user->is_platform_dev);
        $this->assertTrue(Hash::check('Chave-Muito-Forte9', $user->password));
        $this->assertSame(1, User::count());
    }
}
