<?php

namespace App\Providers;

use App\Services\LgpdConsentService;
use App\Support\PanelMenu;
use App\Tenancy\CurrentStore;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\View;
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
        View::composer('panel-dev.*', fn ($view) => $view->with('links', PanelMenu::dev()));

        ResetPassword::toMailUsing(function (object $user, string $token) {
            $url = rtrim(config('app.url'), '/').'/recuperar-senha/'.$token.'?email='.urlencode($user->getEmailForPasswordReset());

            return (new MailMessage)
                ->subject('Recuperação de senha')
                ->view('emails.reset-password', [
                    'unsubscribeUrl' => app(LgpdConsentService::class)->unsubscribeUrl($user),
                ])
                ->action('Criar nova senha', $url);
        });
    }
}
