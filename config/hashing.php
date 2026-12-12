<?php

return [
    'driver' => env('HASH_DRIVER', 'argon2id'),

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 12),
        'verify' => true,
        'limit' => 72,
    ],

    // Mínimo recomendado pela OWASP para Argon2id: 19 MiB, 2 iterações, 1 thread.
    'argon' => [
        'memory' => env('ARGON_MEMORY', 19456),
        'threads' => env('ARGON_THREADS', 1),
        'time' => env('ARGON_TIME', 2),
        'verify' => true,
    ],

    'rehash_on_login' => true,
];
