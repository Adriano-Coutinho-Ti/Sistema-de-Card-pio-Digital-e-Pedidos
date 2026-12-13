<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LgpdConsentService;
use App\Support\HomePath;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Primeiro acesso com senha temporária: senha própria e, se ainda faltar, os aceites da LGPD. */
class FirstAccessController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->must_change_password) {
            return redirect(HomePath::for($request, $user));
        }

        return view('auth.first-access', ['needsConsent' => $user->terms_accepted_at === null]);
    }

    public function store(Request $request, LgpdConsentService $consents): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->must_change_password, 403);

        $needsConsent = $user->terms_accepted_at === null;

        $data = $request->validate([
            ...($needsConsent ? [
                'birth_date' => $consents->birthDateRules(),
                ...$consents->parentalRules($request->input('birth_date')),
                'terms' => ['accepted'],
            ] : []),
            'password' => ['required', 'max:200', Password::min(8)->mixedCase()->numbers(),
                function (string $attribute, mixed $value, Closure $fail) use ($user) {
                    if (Hash::check((string) $value, $user->password)) {
                        $fail('Escolha uma senha diferente da temporária.');
                    }
                }],
        ], $consents->messages());

        DB::transaction(function () use ($request, $consents, $user, $data, $needsConsent) {
            $user->forceFill(['password' => $data['password'], 'must_change_password' => false,
                'remember_token' => Str::random(60), 'birth_date' => $data['birth_date'] ?? $user->birth_date])->save();

            if ($needsConsent) {
                $consents->recordSignup($request, $user, $data);
            }
        });

        $request->session()->regenerate();

        return redirect(HomePath::for($request, $user))->with('updated', 'Senha definida.');
    }
}
