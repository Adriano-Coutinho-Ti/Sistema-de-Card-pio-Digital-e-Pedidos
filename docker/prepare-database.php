<?php

/*
 | Cria o banco e o usuário do sistema na primeira inicialização.
 | Só roda quando DB_ROOT_PASSWORD está definida. Pode rodar várias vezes: não apaga
 | nada e não troca a senha de um usuário que já existe.
 */

$env = fn (string $name, string $default = '') => (string) (getenv($name) === false ? $default : getenv($name));

$fail = function (string $message): never {
    fwrite(STDERR, "[banco] {$message}\n");
    exit(1);
};

$host = $env('DB_HOST');
$port = $env('DB_PORT', '3306');
$database = $env('DB_DATABASE');
$user = $env('DB_USERNAME');
$password = $env('DB_PASSWORD');

if ($host === '' || ! preg_match('/^[A-Za-z0-9_]{1,64}$/D', $database)) {
    $fail('Defina DB_HOST e DB_DATABASE (somente letras, números e _).');
}
if (! preg_match('/^[A-Za-z0-9_]{1,32}$/D', $user) || $user === 'root') {
    $fail('DB_USERNAME deve ser um usuário próprio do sistema (não root).');
}
if ($password === '') {
    $fail('Defina DB_PASSWORD.');
}

$pdo = null;
for ($attempt = 1; $pdo === null; $attempt++) {
    try {
        $pdo = new PDO("mysql:host={$host};port={$port}", $env('DB_ROOT_USERNAME', 'root'), $env('DB_ROOT_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    } catch (PDOException $e) {
        // 1045 = senha do root errada: não adianta insistir.
        if ($e->getCode() === 1045 || $attempt >= 30) {
            $fail("Não foi possível entrar em {$host}:{$port} como administrador (código {$e->getCode()}).");
        }
        sleep(2);
    }
}

try {
    $account = $pdo->quote($user)."@'%'";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("CREATE USER IF NOT EXISTS {$account} IDENTIFIED BY ".$pdo->quote($password));
    // Acesso somente a este banco ("_" é curinga no GRANT, por isso o escape).
    $pdo->exec('GRANT ALL PRIVILEGES ON `'.str_replace('_', '\\_', $database)."`.* TO {$account}");
} catch (PDOException $e) {
    // Sem a mensagem original: ela poderia repetir a senha.
    $fail("Falha ao criar banco ou usuário (código {$e->getCode()}).");
}

echo "[banco] Banco '{$database}' e usuário '{$user}' prontos.\n";
