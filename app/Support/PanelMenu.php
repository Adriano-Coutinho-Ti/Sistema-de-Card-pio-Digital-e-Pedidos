<?php

namespace App\Support;

use App\Enums\UserRole;

final class PanelMenu
{
    /** Áreas que só o dono acessa: financeiro, assinatura, Mercado Pago, configurações e LGPD. */
    public const OWNER_ONLY = [
        'financeiro' => 'Financeiro',
        'assinatura' => 'Assinatura',
        'mercado-pago' => 'Mercado Pago',
        'configuracoes' => 'Configurações',
        'dados-institucionais' => 'Dados e LGPD',
    ];

    public static function dev(): array
    {
        return [
            ['label' => 'Visão geral', 'url' => '/painel-dev'],
            ['label' => 'Lojas', 'url' => '/painel-dev/lojas'],
            ['label' => 'Planos', 'url' => '/painel-dev/planos'],
            ['label' => 'Integrações', 'url' => '/painel-dev/integracoes'],
        ];
    }

    public static function for(UserRole $role): array
    {
        if ($role === UserRole::Courier) {
            return [];
        }

        $links = [['label' => 'Início', 'url' => '/painel']];

        foreach ($role === UserRole::Owner ? self::OWNER_ONLY : [] as $path => $label) {
            $links[] = ['label' => $label, 'url' => '/painel/'.$path];
        }

        return $links;
    }
}
