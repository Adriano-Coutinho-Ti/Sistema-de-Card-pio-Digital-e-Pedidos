<?php

namespace App\Enums;

/** Os 5 perfis. Só owner, staff e courier são vínculos com uma loja (tabela store_users). */
enum UserRole: string
{
    case PanelDev = 'panel_dev';   // users.is_platform_dev
    case Owner = 'owner';
    case Staff = 'staff';
    case Courier = 'courier';
    case Customer = 'customer';    // usuário sem vínculo
}
