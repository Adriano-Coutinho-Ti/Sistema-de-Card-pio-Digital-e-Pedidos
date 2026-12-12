<?php

namespace App\Models;

use App\Enums\StoreStatus;
use App\Exceptions\InvalidStoreSlug;
use App\Support\StoreSlug;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Store extends Model
{
    use SoftDeletes;

    /* status, taxa e credenciais ficam de fora: só o sistema altera, nunca um formulário. */
    protected $fillable = [
        'name', 'slug', 'legal_name', 'cnpj', 'address', 'privacy_email', 'abuse_email',
        'evolution_instance_name', 'settings_json',
    ];

    protected $hidden = ['mp_access_token_encrypted', 'mp_refresh_token_encrypted'];

    protected function casts(): array
    {
        return [
            'status' => StoreStatus::class,
            'marketplace_fee_percent' => 'decimal:2',
            'mp_access_token_encrypted' => 'encrypted',
            'mp_refresh_token_encrypted' => 'encrypted',
            'mp_token_expires_at' => 'datetime',
            'settings_json' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Store $store) {
            $store->uuid ??= (string) Str::uuid();
        });

        static::saving(function (Store $store) {
            if ((! $store->exists || $store->isDirty('slug')) && ! StoreSlug::isValid((string) $store->slug)) {
                throw new InvalidStoreSlug('Endereço de loja inválido ou reservado.');
            }
        });
    }

    protected function slug(): Attribute
    {
        return Attribute::set(fn (string $value) => StoreSlug::normalize($value));
    }
}
