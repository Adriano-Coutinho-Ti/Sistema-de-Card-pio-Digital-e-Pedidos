<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /* is_platform_dev e os aceites ficam de fora: só o sistema grava. */
    protected $fillable = ['name', 'email', 'phone', 'birth_date', 'password', 'marketing_opt_in'];

    protected $hidden = ['password', 'remember_token', 'parental_consent_document_hash', 'marketing_unsubscribe_token'];

    protected $attributes = ['is_platform_dev' => false, 'marketing_opt_in' => false, 'must_change_password' => false];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'is_platform_dev' => 'boolean',
            'must_change_password' => 'boolean',
            'marketing_opt_in' => 'boolean',
            'marketing_opt_in_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'parental_consent_at' => 'datetime',
        ];
    }

    public function storeLinks(): HasMany
    {
        return $this->hasMany(StoreUser::class);
    }

    public function linkTo(Store $store): ?StoreUser
    {
        return $this->storeLinks()->where('store_id', $store->id)->first();
    }
}
