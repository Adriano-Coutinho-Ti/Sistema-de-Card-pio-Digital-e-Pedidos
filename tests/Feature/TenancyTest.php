<?php

namespace Tests\Feature;

use App\Models\Concerns\BelongsToStore;
use App\Models\Store;
use App\Tenancy\CurrentStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class TenantItem extends Model
{
    use BelongsToStore;

    protected $guarded = [];

    public $timestamps = false;
}

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    private Store $a;

    private Store $b;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('tenant_items', function (Blueprint $table) {
            $table->temporary();
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
        });

        $this->a = Store::create(['name' => 'A', 'slug' => 'loja-a']);
        $this->b = Store::create(['name' => 'B', 'slug' => 'loja-b']);
    }

    private function como(Store $store): void
    {
        app(CurrentStore::class)->set($store);
    }

    public function test_cada_loja_enxerga_apenas_os_proprios_dados(): void
    {
        $this->como($this->a);
        TenantItem::create(['name' => 'item-a']);
        $this->como($this->b);
        TenantItem::create(['name' => 'item-b']);

        $this->assertSame(['item-b'], TenantItem::pluck('name')->all());
        $this->como($this->a);
        $this->assertSame(['item-a'], TenantItem::pluck('name')->all());
    }

    public function test_sem_loja_definida_nada_e_retornado_nem_gravado(): void
    {
        $this->como($this->a);
        TenantItem::create(['name' => 'item-a']);
        app(CurrentStore::class)->clear();

        $this->assertSame(0, TenantItem::count());
        $this->expectException(LogicException::class);
        TenantItem::create(['name' => 'sem-loja']);
    }

    public function test_nao_grava_para_outra_loja(): void
    {
        $this->como($this->a);

        $this->expectException(LogicException::class);
        TenantItem::create(['name' => 'x', 'tenant_id' => $this->b->id]);
    }

    public function test_nao_troca_o_dono_de_um_registro(): void
    {
        $this->como($this->a);
        $item = TenantItem::create(['name' => 'x']);

        $this->expectException(LogicException::class);
        $item->update(['tenant_id' => $this->b->id]);
    }

    public function test_vinculo_de_rota_respeita_a_loja_da_url(): void
    {
        Route::middleware(['web', 'store'])->get('/{slug}/itens/{item}', fn (string $slug, TenantItem $item) => $item->name);

        $this->como($this->a);
        $item = TenantItem::create(['name' => 'segredo-da-a']);
        app(CurrentStore::class)->clear();

        $this->get("/loja-a/itens/{$item->id}")->assertOk()->assertSee('segredo-da-a');
        $this->get("/loja-b/itens/{$item->id}")->assertNotFound();
    }
}
