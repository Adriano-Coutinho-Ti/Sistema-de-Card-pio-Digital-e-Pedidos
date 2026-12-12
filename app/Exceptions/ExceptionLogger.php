<?php

namespace App\Exceptions;

use App\Support\LogSanitizer;
use App\Tenancy\CurrentStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use PDOException;
use Throwable;

/** Grava o erro completo no canal diário, sem credenciais. */
class ExceptionLogger
{
    public function log(Throwable $e): void
    {
        try {
            Log::channel('daily')->error(get_class($e).': '.str_replace(["\r", "\n"], ' ', $this->message($e)), $this->context($e));
        } catch (Throwable $failure) {
            error_log('Falha ao gravar log: '.get_class($failure).' | erro original: '.get_class($e)
                .' em '.$e->getFile().':'.$e->getLine());
        }
    }

    private function context(Throwable $e): array
    {
        $request = request();
        $route = $request->route();

        return [
            'user_id' => $this->userId(),
            'store_id' => app(CurrentStore::class)->id(),
            'ip' => $request->ip(),
            'method' => $request->method(),
            'route' => $route?->uri() ?? $request->path(),
            'payload' => LogSanitizer::data($request->all()),
            'exception' => $this->chain($e),
        ];
    }

    private function userId(): int|string|null
    {
        try {
            return Auth::id();
        } catch (Throwable) {
            return null; // o próprio banco pode ser a causa da falha
        }
    }

    private function message(Throwable $e): string
    {
        // A mensagem da QueryException traz os valores dentro do SQL; usamos a do driver.
        if ($e instanceof QueryException) {
            return LogSanitizer::sql(($e->getPrevious()?->getMessage() ?? 'Erro de banco').' | SQL: '.$e->getSql());
        }

        return $e instanceof PDOException ? LogSanitizer::sql($e->getMessage()) : LogSanitizer::text($e->getMessage());
    }

    private function chain(Throwable $e): array
    {
        $chain = [];

        for ($current = $e; $current !== null && count($chain) < 5; $current = $current->getPrevious()) {
            $chain[] = [
                'class' => get_class($current),
                'message' => $this->message($current),
                'at' => $current->getFile().':'.$current->getLine(),
                'trace' => $this->trace($current),
            ];
        }

        return $chain;
    }

    /** Pilha completa, sem os argumentos das funções (podem conter senhas). */
    private function trace(Throwable $e): array
    {
        $lines = [];

        foreach ($e->getTrace() as $i => $frame) {
            $lines[] = '#'.$i.' '.($frame['file'] ?? '[interno]').':'.($frame['line'] ?? 0).' '
                .($frame['class'] ?? '').($frame['type'] ?? '').$frame['function'].'()';
        }

        return $lines;
    }
}
