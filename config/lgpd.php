<?php

return [
    // Mude sempre que o texto dos Termos ou da Política mudar. Vale para aceites e cookies.
    'policy_version' => '2026-12-rascunho',

    // Sal do hash de IP. Sem ele é usada a APP_KEY.
    'ip_salt' => env('LGPD_IP_SALT'),

    /*
     | Scripts opcionais. Só são carregados depois do "sim" do visitante na categoria.
     | Ex.: 'analytics' => ['https://www.googletagmanager.com/gtag/js?id=...']
     */
    'scripts' => [
        'analytics' => [],
        'marketing' => [],
    ],
];
