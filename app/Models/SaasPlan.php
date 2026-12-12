<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasPlan extends Model
{
    protected $fillable = ['name', 'description', 'price_monthly', 'billing_cycle_days', 'trial_days', 'max_products', 'is_active'];

    protected $attributes = ['billing_cycle_days' => 30, 'trial_days' => 7, 'is_active' => true];

    protected function casts(): array
    {
        return ['price_monthly' => 'decimal:2', 'is_active' => 'boolean'];
    }
}
