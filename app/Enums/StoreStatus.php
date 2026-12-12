<?php

namespace App\Enums;

enum StoreStatus: string
{
    case Active = 'active';
    case Overdue = 'overdue';   // inadimplente: ainda funciona; a cobrança decidirá o que bloquear
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';
    case Trial = 'trial';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativa',
            self::Overdue => 'Inadimplente',
            self::Suspended => 'Suspensa',
            self::Cancelled => 'Cancelada',
            self::Trial => 'Em teste',
        };
    }
}
