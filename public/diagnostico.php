<?php

/*
 | TEMPORÁRIO: apagar assim que o erro da implantação for resolvido.
 | Não exibe senhas, chaves nem variáveis de ambiente; só o resultado das verificações.
 */

header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';

$check = function (string $name, Closure $test): void {
    try {
        echo str_pad($name, 22).'OK    '.$test().PHP_EOL;
    } catch (Throwable $e) {
        $text = class_exists(App\Support\LogSanitizer::class)
            ? App\Support\LogSanitizer::sql($e->getMessage()) : 'sem detalhe';
        echo str_pad($name, 22).'FALHA '.get_class($e).': '.mb_substr($text, 0, 300).PHP_EOL;
    }
};

$check('Inicialização', function () use ($app) {
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    return 'ambiente='.config('app.env').', config em cache='.($app->configurationIsCached() ? 'sim' : 'não');
});

$check('APP_KEY (formato)', function () {
    $key = (string) config('app.key');
    $base64 = str_starts_with($key, 'base64:');
    $raw = $base64 ? base64_decode(substr($key, 7), true) : $key;

    if ($raw === false || strlen($raw) !== 32) {
        throw new RuntimeException('inválida: prefixo base64='.($base64 ? 'sim' : 'não')
            .', tamanho total='.strlen($key).' (esperado 51)');
    }

    return 'válida';
});

$check('Criptografia', fn () => decrypt(encrypt('teste')) === 'teste' ? '' : throw new RuntimeException('não confere'));
$check('Banco de dados', fn () => Illuminate\Support\Facades\DB::table('migrations')->count().' migrations');
$check('Tabela de sessões', fn () => Illuminate\Support\Facades\DB::table('sessions')->count().' sessões');
$check('Cache', function () {
    Illuminate\Support\Facades\Cache::put('diagnostico', 1, 10);

    return '';
});
$check('Pastas graváveis', function () {
    foreach (['storage/logs', 'storage/framework/views', 'storage/framework/cache', 'bootstrap/cache'] as $dir) {
        is_writable(base_path($dir)) || throw new RuntimeException("sem permissão em {$dir}");
    }

    return '';
});
$check('Página inicial', fn () => strlen(view('welcome')->render()).' bytes');

$check('Último erro no log', function () {
    $files = glob(storage_path('logs/*.log'));
    if (! $files) {
        return 'nenhum log';
    }
    sort($files);
    $lines = file(end($files), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $entry = json_decode((string) end($lines), true);

    // Só a mensagem, que já passou pelo filtro de dados sensíveis.
    return mb_substr((string) ($entry['message'] ?? 'linha fora do formato esperado'), 0, 400);
});
