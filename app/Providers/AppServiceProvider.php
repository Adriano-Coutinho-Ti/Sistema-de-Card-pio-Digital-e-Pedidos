<?php

namespace App\Providers;

use App\Tenancy\CurrentStore;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CurrentStore::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // O link usa sempre APP_URL, nunca o endereço que veio na requisição.
        ResetPassword::toMailUsing(function (object $user, string $token) {
            $url = rtrim(config('app.url'), '/').'/recuperar-senha/'.$token.'?email='.urlencode($user->getEmailForPasswordReset());

            return (new MailMessage)
                ->subject('Recuperação de senha')
                ->line('Recebemos um pedido para criar uma nova senha.')
                ->action('Criar nova senha', $url)
                ->line('O link vale por 60 minutos. Se você não pediu, ignore este e-mail.');
        });
    }
}
