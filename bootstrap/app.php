<?php

use App\Exceptions\ExceptionLogger;
use App\Http\Middleware\EnsurePanelDev;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureStoreRole;
use App\Http\Middleware\ResolveStoreBySlug;
use App\Support\HomePath;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'store' => ResolveStoreBySlug::class,
            'store.role' => EnsureStoreRole::class,
            'panel.dev' => EnsurePanelDev::class,
        ]);

        $middleware->web(append: [EnsurePasswordChanged::class]);
        $middleware->redirectGuestsTo('/entrar');
        $middleware->redirectUsersTo(fn (Request $request) => HomePath::for($request, $request->user()));
        // Trocar a senha derruba as outras sessões da conta.
        $middleware->authenticateSessions();

        // A loja precisa estar definida antes de o Laravel buscar os models da rota.
        $middleware->prependToPriorityList(SubstituteBindings::class, ResolveStoreBySlug::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureStoreRole::class);
        // Quem não é do painel recebe 403 antes da busca, sem descobrir quais lojas existem.
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsurePanelDev::class);

        $middleware->trustProxies(at: array_filter(explode(',', (string) env(
            'TRUSTED_PROXIES', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'
        ))));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // stop(): impede o log padrão, que gravaria valores sensíveis sem filtro.
        $exceptions->report(fn (Throwable $e) => app(ExceptionLogger::class)->log($e))->stop();

        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'senha', 'token',
            'evolution_api_key', 'mp_access_token', 'mp_client_secret']);

        $exceptions->render(function (Throwable $e, Request $request) {
            if (config('app.debug') || ! ($request->is('api/*') || $request->expectsJson())
                || $e instanceof ValidationException || $e instanceof AuthenticationException) {
                return null; // HTML usa resources/views/errors
            }

            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            return response()->json(
                ['message' => __('errors.'.(in_array($status, [403, 404, 419, 429, 503]) ? $status : 500))],
                $status,
                $e instanceof HttpExceptionInterface ? $e->getHeaders() : [],
            );
        });
    })->create();
