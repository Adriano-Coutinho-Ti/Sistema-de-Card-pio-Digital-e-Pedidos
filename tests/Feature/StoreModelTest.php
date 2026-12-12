<?php

namespace Tests\Feature;

use App\Enums\StoreStatus;
use App\Exceptions\InvalidStoreSlug;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_loja_com_uuid_e_padroes(): void
    {
        $store = Store::create(['name' => 'Loja do Zé', 'slug' => 'Loja do Zé'])->refresh();

        $this->assertTrue(Str::isUuid($store->uuid));
        $this->assertSame('loja-do-ze', $store->slug);
        $this->assertSame(StoreStatus::Trial, $store->status);
        $this->assertSame('1.00', $store->marketplace_fee_percent);
        $this->assertSame('disconnected', $store->evolution_status);
    }

    public function test_bloqueia_slug_reservado(): void
    {
        $this->expectException(InvalidStoreSlug::class);

        Store::create(['name' => 'X', 'slug' => 'Painel-Dev']);
    }

    public function test_tokens_sao_gravados_criptografados_e_nao_sao_expostos(): void
    {
        $store = Store::create(['name' => 'X', 'slug' => 'loja-x']);
        $store->mp_access_token_encrypted = 'token-de-teste-123';
        $store->mp_refresh_token_encrypted = 'refresh-de-teste-456';
        $store->save();

        $raw = DB::table('stores')->where('id', $store->id)->first();
        $this->assertStringNotContainsString('token-de-teste-123', $raw->mp_access_token_encrypted);
        $this->assertStringNotContainsString('refresh-de-teste-456', $raw->mp_refresh_token_encrypted);
        $this->assertSame('token-de-teste-123', $store->fresh()->mp_access_token_encrypted);
        $this->assertArrayNotHasKey('mp_access_token_encrypted', $store->toArray());
        $this->assertArrayNotHasKey('mp_refresh_token_encrypted', $store->toArray());
    }

    public function test_campos_sensiveis_nao_entram_por_atribuicao_em_massa(): void
    {
        $store = Store::create([
            'name' => 'X', 'slug' => 'loja-x',
            'status' => 'active', 'marketplace_fee_percent' => 0, 'mp_access_token_encrypted' => 'abc',
        ])->refresh();

        $this->assertSame(StoreStatus::Trial, $store->status);
        $this->assertSame('1.00', $store->marketplace_fee_percent);
        $this->assertNull($store->mp_access_token_encrypted);
    }

    public function test_exclusao_e_logica(): void
    {
        $store = Store::create(['name' => 'X', 'slug' => 'loja-x']);
        $store->delete();

        $this->assertSoftDeleted($store);
    }
}
