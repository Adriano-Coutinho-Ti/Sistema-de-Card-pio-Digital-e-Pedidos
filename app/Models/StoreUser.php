<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class StoreUser extends Model
{
    /** Funções que o dono pode dar. */
    public const FUNCTIONS = ['attendant' => 'Atendente', 'cashier' => 'Caixa', 'kitchen' => 'Cozinha', 'courier' => 'Entregador'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['role' => UserRole::class, 'is_active' => 'boolean', 'created_account' => 'boolean'];
    }

    /** Único caminho para dar acesso a uma loja. */
    public static function link(Store $store, User $user, UserRole $role, bool $active = true): self
    {
        if (! in_array($role, [UserRole::Owner, UserRole::Staff, UserRole::Courier], true)) {
            throw new InvalidArgumentException('Este perfil não é um vínculo de loja.');
        }

        $link = static::where('store_id', $store->id)->where('user_id', $user->id)->first() ?? new static;
        $link->forceFill(['store_id' => $store->id, 'user_id' => $user->id, 'role' => $role, 'is_active' => $active])->save();

        return $link;
    }

    public function functionKey(): ?string
    {
        return $this->role === UserRole::Courier ? 'courier' : $this->position;
    }

    public function functionLabel(): string
    {
        return $this->role === UserRole::Owner ? 'Dono' : (self::FUNCTIONS[$this->functionKey()] ?? 'Equipe');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
