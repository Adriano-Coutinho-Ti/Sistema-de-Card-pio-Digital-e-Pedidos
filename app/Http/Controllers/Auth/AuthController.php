<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;
use App\Support\HomePath;
use App\Support\SecurityLog;
use App\Support\StoreSlug;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const INVALID = 'E-mail ou senha inválidos.';

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        // Dois contadores, para barrar força bruta tanto em uma conta quanto a partir de um endereço.
        $keys = ['login:email:'.sha1($data['email']), 'login:ip:'.$request->ip()];

        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                SecurityLog::warning('Login bloqueado por excesso de tentativas', $request,
                    ['email' => SecurityLog::maskEmail($data['email'])]);

                return $this->rejected('Muitas tentativas. Aguarde '.RateLimiter::availableIn($key).' segundos.');
            }
        }

        if (! Auth::attempt($data)) {
            foreach ($keys as $key) {
                RateLimiter::hit($key, 60);
            }
            SecurityLog::warning('Login recusado', $request, ['email' => SecurityLog::maskEmail($data['email'])]);

            return $this->rejected(self::INVALID);
        }

        // Só o contador da conta é zerado: entrar na própria conta não pode liberar o endereço.
        RateLimiter::clear($keys[0]);
        $request->session()->regenerate();

        return redirect()->intended(HomePath::for($request, $request->user()));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Você saiu do sistema.');
    }

    public function showRegisterStore(): View
    {
        return view('auth.register-store');
    }

    public function registerStore(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $request->merge([
            'slug' => StoreSlug::normalize((string) $request->input('slug')),
            'phone' => preg_replace('/\D+/', '', (string) $request->input('phone')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'regex:/^\d{10,13}$/'],
            'birth_date' => ['required', 'date', 'after:1900-01-01', 'before_or_equal:'.now()->subYears(18)->toDateString()],
            'password' => ['required', 'max:200', $this->passwordRule()],
            'store_name' => ['required', 'string', 'max:120'],
            'slug' => ['required', function (string $attribute, mixed $value, Closure $fail) {
                if (! StoreSlug::isValid((string) $value)) {
                    $fail('Escolha um endereço de 3 a 60 letras, números ou hifens que não seja reservado.');
                }
            }, 'unique:stores,slug'],
            'terms' => ['accepted'],
        ]);

        try {
            [$user, $store] = DB::transaction(function () use ($data, $request) {
                $user = new User([
                    ...collect($data)->only(['name', 'email', 'phone', 'birth_date', 'password'])->all(),
                    'marketing_opt_in' => $request->boolean('marketing_opt_in'),
                ]);
                $user->forceFill([
                    'terms_accepted_at' => now(),
                    'privacy_accepted_at' => now(),
                    'marketing_opt_in_at' => $request->boolean('marketing_opt_in') ? now() : null,
                ])->save();

                $store = Store::create(['name' => $data['store_name'], 'slug' => $data['slug']]);
                StoreUser::link($store, $user, UserRole::Owner);

                return [$user, $store];
            });
        } catch (UniqueConstraintViolationException) {
            // Duas pessoas pegaram o mesmo e-mail ou endereço ao mesmo tempo.
            throw ValidationException::withMessages(['slug' => 'Este e-mail ou endereço acabou de ser usado. Tente outro.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('store_id', $store->id);

        return redirect('/painel')->with('success', 'Loja criada. Bem-vindo ao seu painel.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        // Enviado depois da resposta, para o tempo não revelar se a conta existe.
        defer(fn () => Password::sendResetLink($data));

        return back()->with('success', 'Se o e-mail estiver cadastrado, você receberá o link para criar uma nova senha.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'max:200', $this->passwordRule()],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Link inválido ou expirado. Peça um novo.']);
        }

        return redirect()->route('login')->with('updated', 'Senha alterada. Entre com a nova senha.');
    }

    private function rejected(string $message): RedirectResponse
    {
        return back()->withInput(request()->only('email'))->withErrors(['email' => $message])->with('error', $message);
    }

    private function passwordRule(): PasswordRule
    {
        return PasswordRule::min(8)->mixedCase()->numbers();
    }

    private function normalizeEmail(Request $request): void
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
    }
}
