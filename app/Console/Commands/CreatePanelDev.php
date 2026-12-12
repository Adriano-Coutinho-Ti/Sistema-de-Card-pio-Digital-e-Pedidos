<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreatePanelDev extends Command
{
    protected $signature = 'painel-dev:criar';

    protected $description = 'Cria o perfil painel-dev com PANEL_DEV_EMAIL e PANEL_DEV_PASSWORD';

    public function handle(): int
    {
        $data = ['email' => Str::lower(trim((string) getenv('PANEL_DEV_EMAIL'))),
            'password' => (string) getenv('PANEL_DEV_PASSWORD')];

        $validator = Validator::make($data, [
            'email' => ['required', 'email'],
            'password' => ['required', Password::min(12)->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            $this->error('[painel-dev] '.$validator->errors()->first());

            return self::FAILURE;
        }

        // Se a conta já existia (até criada por outra pessoa), a senha passa a ser a do servidor.
        $user = User::firstOrNew(['email' => $data['email']]);
        $user->name ??= 'Painel Dev';
        $user->forceFill(['password' => $data['password'], 'is_platform_dev' => true,
            'remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $this->info('[painel-dev] Conta pronta.');

        return self::SUCCESS;
    }
}
