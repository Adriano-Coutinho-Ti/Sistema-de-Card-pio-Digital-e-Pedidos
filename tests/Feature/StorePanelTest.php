<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ConsentLog;
use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;
use App\Rules\ValidCnpj;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorePanelTest extends TestCase
{
    use RefreshDatabase;

    private const PARTIAL = ['X-Requested-With' => 'XMLHttpRequest'];

    private Store $loja;

    private User $dono;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loja = Store::create(['name' => 'Loja A', 'slug' => 'loja-a']);
        $this->dono = $this->membro(UserRole::Owner);
    }

    private function membro(UserRole $role, ?Store $loja = null): User
    {
        $user = User::factory()->create(['terms_accepted_at' => now()]);
        StoreUser::link($loja ?? $this->loja, $user, $role);

        return $user;
    }

    private function legal(array $extra = []): array
    {
        return ['legal_name' => 'Loja A Alimentos Ltda', 'cnpj' => '11.222.333/0001-81', 'zip_code' => '01310-100',
            'street' => 'Avenida Paulista', 'street_number' => '1000', 'address_complement' => 'Sala 2',
            'district' => 'Bela Vista', 'city' => 'São Paulo', 'state' => 'sp', 'privacy_email' => 'dpo@loja.com',
            'abuse_email' => 'denuncia@loja.com', 'support_phone' => '(11) 3333-4444', ...$extra];
    }

    private function horarios(array $dia = []): array
    {
        $days = [];
        foreach (range(0, 6) as $d) {
            $days[$d] = ['is_open' => '0', 'open_time' => '', 'close_time' => '', 'second_open_time' => '', 'second_close_time' => ''];
        }
        $days[1] = ['is_open' => '1', 'open_time' => '11:00', 'close_time' => '14:00',
            'second_open_time' => '18:00', 'second_close_time' => '02:00', ...$dia];

        return ['days' => $days];
    }

    public function test_validador_de_cnpj_aceita_numerico_e_alfanumerico(): void
    {
        foreach (['11.222.333/0001-81', '11222333000181', '12.ABC.345/01DE-35', '12abc34501de35'] as $valido) {
            $this->assertTrue(ValidCnpj::isValid($valido), $valido);
        }
        foreach (['11.222.333/0001-80', '00.000.000/0000-00', '11111111111111', '123', '', '12.ABC.345/01DE-36', '11.222.333/0001-81x'] as $invalido) {
            $this->assertFalse(ValidCnpj::isValid($invalido), $invalido);
        }
        $this->assertSame('12.ABC.345/01DE-35', ValidCnpj::format('12ABC34501DE35'));
    }

    public function test_so_o_dono_da_propria_loja_acessa(): void
    {
        $outra = Store::create(['name' => 'Loja B', 'slug' => 'loja-b']);
        $intrusos = [$this->membro(UserRole::Staff), $this->membro(UserRole::Courier), $this->membro(UserRole::Owner, $outra), User::factory()->create()];
        $alvo = StoreUser::where('user_id', $intrusos[0]->id)->first()->id;
        $rotas = [['get', '/painel/loja-a/configuracoes'], ['post', '/painel/loja-a/configuracoes/identidade'],
            ['patch', '/painel/loja-a/configuracoes/legal'], ['patch', '/painel/loja-a/configuracoes/horarios'],
            ['patch', '/painel/loja-a/configuracoes/recebimento'], ['get', '/painel/loja-a/equipe'],
            ['post', '/painel/loja-a/equipe'], ['get', "/painel/loja-a/equipe/$alvo/editar"],
            ['patch', "/painel/loja-a/equipe/$alvo"], ['patch', "/painel/loja-a/equipe/$alvo/acesso"],
            ['post', "/painel/loja-a/equipe/$alvo/senha"]];

        foreach ($rotas as [$verbo, $url]) {
            $this->$verbo($url)->assertRedirect('/entrar');
        }
        foreach ($intrusos as $intruso) {
            foreach ($rotas as [$verbo, $url]) {
                $this->actingAs($intruso)->$verbo($url, $this->legal())->assertForbidden();
            }
        }
        $this->actingAs($this->dono)->get('/painel/nao-existe/configuracoes')->assertForbidden();
        $this->assertNull($this->loja->fresh()->legal_name);
    }

    public function test_dono_ve_a_tela_e_o_caminho_antigo_leva_ate_ela(): void
    {
        $this->actingAs($this->dono)->get('/painel/loja-a/configuracoes')->assertOk()
            ->assertSee('data-task="T006"', false)->assertSee('Deixe sua loja pronta para vender 24h')
            ->assertSee('Configurações da Loja');
        $this->actingAs($this->dono)->withSession(['store_id' => $this->loja->id])
            ->get('/painel/configuracoes')->assertRedirect('/painel/loja-a/configuracoes');
    }

    public function test_salva_dados_legais_normalizados_e_sem_html(): void
    {
        $this->actingAs($this->dono)->patch('/painel/loja-a/configuracoes/legal',
            $this->legal(['legal_name' => '<script>alert(1)</script>Loja A <b>Ltda</b>']))
            ->assertSessionHas('updated', 'Configurações da loja atualizadas com sucesso.');

        $loja = $this->loja->fresh();
        $this->assertSame('alert(1)Loja A Ltda', $loja->legal_name);
        $this->assertSame('11222333000181', $loja->cnpj);
        $this->assertSame(['01310100', 'SP'], [$loja->zip_code, $loja->state]);
        $this->assertSame('1133334444', $loja->support_phone);
        $this->assertStringContainsString('Avenida Paulista, 1000', $loja->address);
    }

    public function test_cnpj_invalido_mostra_erro_sem_perder_os_dados(): void
    {
        $html = $this->actingAs($this->dono)->followingRedirects()->from('/painel/loja-a/configuracoes')
            ->patch('/painel/loja-a/configuracoes/legal', $this->legal(['cnpj' => '11.222.333/0001-80']))->getContent();

        $this->assertStringContainsString('Informe um CNPJ válido.', $html);
        $this->assertStringContainsString('value="Avenida Paulista"', $html);
        $this->assertStringContainsString('value="11.222.333/0001-80"', $html);
        $this->assertNull($this->loja->fresh()->legal_name);
    }

    public function test_campos_legais_obrigatorios(): void
    {
        foreach (['legal_name', 'cnpj', 'zip_code', 'street', 'street_number', 'district', 'city', 'state', 'privacy_email', 'abuse_email'] as $campo) {
            $this->actingAs($this->dono)->patch('/painel/loja-a/configuracoes/legal', $this->legal([$campo => '']))
                ->assertSessionHasErrors($campo);
        }
        $this->actingAs($this->dono)->patch('/painel/loja-a/configuracoes/legal', $this->legal(['state' => 'XX']))->assertSessionHasErrors('state');
    }

    public function test_vitrine_mostra_os_dados_legais_no_rodape_e_na_pagina_legal(): void
    {
        $this->actingAs($this->dono)->patch('/painel/loja-a/configuracoes/legal', $this->legal());

        foreach (['/loja-a', '/loja-a/privacidade'] as $url) {
            $this->get($url)->assertOk()->assertSee('Loja A Alimentos Ltda')->assertSee('11.222.333/0001-81')
                ->assertSee('Avenida Paulista, 1000')->assertSee('dpo@loja.com')->assertSee('denuncia@loja.com');
        }
    }

    public function test_identidade_com_imagens_e_cor_permitida(): void
    {
        Storage::fake('public');
        $url = '/painel/loja-a/configuracoes/identidade';

        $this->actingAs($this->dono)->patch($url, ['name' => 'Cantina <i>A</i>', 'slogan' => 'Feito na hora', 'primary_color' => '#C2410C',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200), 'banner' => UploadedFile::fake()->image('b.jpg', 1200, 400)])
            ->assertSessionHas('updated');

        $loja = $this->loja->fresh();
        $this->assertSame(['Cantina A', 'Feito na hora', '#c2410c'], [$loja->name, $loja->slogan, $loja->primary_color]);
        $this->assertSame('loja-a', $loja->slug);
        Storage::disk('public')->assertExists([$loja->logo_path, $loja->banner_path]);

        $antigo = $loja->logo_path;
        $this->patch($url, ['name' => 'Cantina A', 'logo' => UploadedFile::fake()->image('novo.png')]);
        Storage::disk('public')->assertMissing($antigo);

        foreach (['#7c3aed', '#4f46e5', '#a855f7', '#c026d3', '#6366f1', 'vermelho', '#fff'] as $cor) {
            $this->patch($url, ['name' => 'Cantina A', 'primary_color' => $cor])->assertSessionHasErrors('primary_color');
        }
        foreach (['#2563eb', '#047857', '#db2777', '#475569'] as $cor) {
            $this->patch($url, ['name' => 'Cantina A', 'primary_color' => $cor])->assertSessionHasNoErrors();
        }
        foreach ([UploadedFile::fake()->create('x.svg', 10, 'image/svg+xml'), UploadedFile::fake()->create('x.php', 10),
            UploadedFile::fake()->image('grande.png')->size(3000)] as $arquivo) {
            $this->patch($url, ['name' => 'Cantina A', 'logo' => $arquivo])->assertSessionHasErrors('logo');
        }
    }

    public function test_horarios_com_dois_turnos_e_virada_de_dia(): void
    {
        $url = '/painel/loja-a/configuracoes/horarios';
        $this->actingAs($this->dono)->patch($url, $this->horarios())->assertSessionHas('updated');
        $loja = $this->loja->fresh();
        $this->assertSame(7, $loja->hours()->count());

        // 2026-12-14 é segunda-feira
        foreach (['2026-12-14 12:00' => true, '2026-12-14 15:00' => false, '2026-12-14 23:59' => true,
            '2026-12-15 01:30' => true, '2026-12-15 02:00' => false, '2026-12-15 12:00' => false] as $quando => $aberta) {
            $this->travelTo($quando);
            $this->assertSame($aberta, $loja->isOpenNow(), $quando);
        }

        foreach ([['open_time' => ''], ['open_time' => '14:00', 'close_time' => '14:00'], ['second_close_time' => ''],
            ['second_open_time' => '13:00'], ['open_time' => '25:00']] as $erro) {
            $this->patch($url, $this->horarios($erro))->assertSessionHasErrors();
        }
        $this->assertSame(7, $loja->hours()->count());
    }

    public function test_abrir_e_pausar_na_hora(): void
    {
        $url = '/painel/loja-a/configuracoes/recebimento';
        $this->travelTo('2026-12-15 12:00');

        $this->actingAs($this->dono)->patch($url, ['mode' => 'open']);
        $this->assertTrue($this->loja->fresh()->isOpenNow());
        $this->get('/loja-a')->assertSee('Aberta agora');

        $this->patch($url, ['mode' => 'paused']);
        $this->assertFalse($this->loja->fresh()->isOpenNow());
        $this->get('/loja-a')->assertSee('Fechada');

        $this->patch($url, ['mode' => 'auto']);
        $this->assertNull($this->loja->fresh()->manual_status);
    }

    public function test_dono_cria_atendente_com_senha_temporaria_e_primeiro_acesso(): void
    {
        $resposta = $this->actingAs($this->dono)->post('/painel/loja-a/equipe',
            ['name' => 'Bia', 'email' => 'Bia@Loja.com', 'function' => 'cashier']);
        $resposta->assertSessionHas('success')->assertSessionHas('temporary_password');
        $senha = session('temporary_password')['password'];

        $bia = User::where('email', 'bia@loja.com')->firstOrFail();
        $link = $bia->linkTo($this->loja);
        $this->assertSame([UserRole::Staff, 'cashier', true], [$link->role, $link->position, $link->created_account]);
        $this->assertTrue(Hash::check($senha, $bia->password));
        $this->assertTrue($bia->must_change_password);

        $this->post('/sair');
        $this->flushSession();
        $this->post('/entrar', ['email' => 'bia@loja.com', 'password' => $senha]);
        $this->get('/painel')->assertRedirect('/primeiro-acesso');
        $this->get('/primeiro-acesso')->assertOk()->assertSee('name="terms"', false);

        $this->post('/primeiro-acesso', ['password' => 'Minha-Senha9'])->assertSessionHasErrors(['terms', 'birth_date']);
        $this->post('/primeiro-acesso', ['password' => $senha, 'birth_date' => '1999-01-01', 'terms' => '1'])
            ->assertSessionHasErrors('password');
        $this->post('/primeiro-acesso', ['password' => 'Minha-Senha9', 'birth_date' => '1999-01-01', 'terms' => '1'])
            ->assertRedirect('/painel');

        $this->assertFalse($bia->fresh()->must_change_password);
        $this->assertNotNull($bia->fresh()->terms_accepted_at);
        $this->assertSame(2, ConsentLog::where('user_id', $bia->id)->count());
        $this->get('/painel')->assertOk();
        $this->get('/painel/loja-a/configuracoes')->assertForbidden();
    }

    public function test_entregador_criado_pelo_dono_so_entra_nas_entregas(): void
    {
        $this->actingAs($this->dono)->post('/painel/loja-a/equipe', ['name' => 'Rui', 'email' => 'rui@loja.com', 'function' => 'courier']);
        $rui = User::where('email', 'rui@loja.com')->firstOrFail();
        $this->assertSame(UserRole::Courier, $rui->linkTo($this->loja)->role);
        $rui->forceFill(['must_change_password' => false])->save();

        $this->flushSession();
        $this->actingAs($rui)->withSession(['store_id' => $this->loja->id])->get('/entregador')->assertOk();
        $this->get('/painel')->assertForbidden();
        $this->get('/painel/loja-a/equipe')->assertForbidden();
    }

    public function test_nao_reaproveita_conta_que_ja_existe(): void
    {
        $alheio = User::factory()->create(['email' => 'alguem@x.com']);
        $hash = $alheio->password;

        $this->actingAs($this->dono)->post('/painel/loja-a/equipe', ['name' => 'X', 'email' => 'alguem@x.com', 'function' => 'courier'])
            ->assertSessionHasErrors('email');

        $this->assertNull($alheio->linkTo($this->loja));
        $this->assertSame($hash, $alheio->fresh()->password);
    }

    public function test_edita_funcao_desativa_e_redefine_senha_da_equipe(): void
    {
        $this->actingAs($this->dono)->post('/painel/loja-a/equipe', ['name' => 'Bia', 'email' => 'bia@loja.com', 'function' => 'attendant']);
        $bia = User::where('email', 'bia@loja.com')->firstOrFail();
        $id = $bia->linkTo($this->loja)->id;
        $antes = $bia->password;

        $this->get('/painel/loja-a/equipe')->assertOk()->assertSee('data-ui="skeleton-table"', false)->assertSee('data-task="T006"', false);
        $this->get('/painel/loja-a/equipe', self::PARTIAL)->assertSee('Bia')->assertSee('Atendente')->assertDontSee('<html', false);

        $this->patch("/painel/loja-a/equipe/$id", ['function' => 'courier'])->assertSessionHas('updated');
        $this->assertSame(UserRole::Courier, $bia->linkTo($this->loja)->role);

        $this->patch("/painel/loja-a/equipe/$id/acesso", ['active' => '0']);
        $this->assertFalse($bia->linkTo($this->loja)->is_active);

        $this->post("/painel/loja-a/equipe/$id/senha")->assertSessionHas('temporary_password');
        $this->assertNotSame($antes, $bia->fresh()->password);
    }

    public function test_dono_nao_mexe_em_dono_nem_em_equipe_de_outra_loja(): void
    {
        $outra = Store::create(['name' => 'Loja B', 'slug' => 'loja-b']);
        $donoId = $this->dono->linkTo($this->loja)->id;
        $alheio = $this->membro(UserRole::Staff, $outra)->linkTo($outra)->id;

        foreach ([$donoId, $alheio, 999999] as $id) {
            $this->actingAs($this->dono)->patch("/painel/loja-a/equipe/$id", ['function' => 'courier'])->assertNotFound();
            $this->patch("/painel/loja-a/equipe/$id/acesso", ['active' => '0'])->assertNotFound();
            $this->post("/painel/loja-a/equipe/$id/senha")->assertNotFound();
        }
    }

    public function test_nao_redefine_senha_de_conta_que_a_loja_nao_criou(): void
    {
        $antigo = $this->membro(UserRole::Staff);
        $outra = Store::create(['name' => 'Loja B', 'slug' => 'loja-b']);
        $this->actingAs($this->dono)->post('/painel/loja-a/equipe', ['name' => 'Bia', 'email' => 'bia@loja.com', 'function' => 'attendant']);
        $bia = User::where('email', 'bia@loja.com')->firstOrFail();
        StoreUser::link($outra, $bia, UserRole::Owner);

        foreach ([$antigo, $bia] as $conta) {
            $hash = $conta->fresh()->password;
            $this->post('/painel/loja-a/equipe/'.$conta->linkTo($this->loja)->id.'/senha')->assertSessionHas('error');
            $this->assertSame($hash, $conta->fresh()->password);
        }
    }
}
