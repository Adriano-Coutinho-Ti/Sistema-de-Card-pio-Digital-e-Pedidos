<?php

namespace App\Models;

use App\Enums\StoreStatus;
use App\Exceptions\InvalidStoreSlug;
use App\Support\StoreSlug;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Store extends Model
{
    use SoftDeletes;

    /* status, taxa e credenciais ficam de fora: só o sistema altera, nunca um formulário. */
    protected $fillable = [
        'name', 'slug', 'legal_name', 'cnpj', 'address', 'privacy_email', 'abuse_email',
        'evolution_instance_name', 'settings_json', 'slogan', 'zip_code', 'street', 'street_number',
        'address_complement', 'district', 'city', 'state', 'support_phone',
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

    public function hours(): HasMany
    {
        return $this->hasMany(StoreHour::class);
    }

    /** Aberta agora? A escolha manual do dono vence os horários. */
    public function isOpenNow(): bool
    {
        if ($this->manual_status !== null) {
            return $this->manual_status === 'open';
        }

        $now = now();
        $time = $now->format('H:i');
        $hours = $this->hours()->get()->keyBy('day_of_week');

        foreach ($hours->get($now->dayOfWeek)?->shifts() ?? [] as [$open, $close]) {
            // Fechamento menor que a abertura: o turno passa da meia-noite.
            if ($time >= $open && ($close < $open || $time < $close)) {
                return true;
            }
        }

        foreach ($hours->get(($now->dayOfWeek + 6) % 7)?->shifts() ?? [] as [$open, $close]) {
            if ($close < $open && $time < $close) {
                return true;
            }
        }

        return false;
    }

    public function fullAddress(): ?string
    {
        if ($this->street === null) {
            return null;
        }

        return $this->street.', '.$this->street_number
            .($this->address_complement ? ' - '.$this->address_complement : '')
            .', '.$this->district.', '.$this->city.'/'.$this->state
            .', CEP '.substr($this->zip_code, 0, 5).'-'.substr($this->zip_code, 5);
    }

    protected function slug(): Attribute
    {
        return Attribute::set(fn (string $value) => StoreSlug::normalize($value));
    }
}
