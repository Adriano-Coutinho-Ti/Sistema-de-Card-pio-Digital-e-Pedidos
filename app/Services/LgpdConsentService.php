<?php

namespace App\Services;

use App\Models\ConsentLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LgpdConsentService
{
    public const COOKIE = 'consentimento';

    public const RELATIONSHIPS = ['mae' => 'Mãe', 'pai' => 'Pai', 'tutor' => 'Tutor ou guardião legal', 'outro' => 'Outro responsável legal'];

    public function isMinor(mixed $birthDate): bool
    {
        if (! is_string($birthDate) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate)) {
            return false;
        }

        return CarbonImmutable::parse($birthDate)->startOfDay()->greaterThan(today()->subYears(18));
    }

    public function birthDateRules(): array
    {
        return ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'];
    }

    /** Campos do responsável: exigidos só para menor, e não são guardados para maiores. */
    public function parentalRules(mixed $birthDate): array
    {
        if (! $this->isMinor($birthDate)) {
            return [];
        }

        return [
            'parental_name' => ['required', 'string', 'max:120'],
            'parental_relationship' => ['required', 'in:'.implode(',', array_keys(self::RELATIONSHIPS))],
            'parental_authorization' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        $minor = 'Você é menor de 18 anos: ';

        return [
            'birth_date.date_format' => 'Informe uma data de nascimento válida.',
            'birth_date.after' => 'Informe uma data de nascimento válida.',
            'birth_date.before_or_equal' => 'A data de nascimento não pode ser no futuro.',
            'parental_name.required' => $minor.'informe o nome completo do seu responsável legal.',
            'parental_relationship.required' => $minor.'informe o grau de parentesco do responsável.',
            'parental_relationship.in' => 'Escolha o grau de parentesco na lista.',
            'parental_authorization.accepted' => $minor.'o responsável precisa autorizar o cadastro.',
        ];
    }

    /** Grava os aceites do cadastro. Chamar dentro da mesma transação que cria o usuário. */
    public function recordSignup(Request $request, User $user, array $data): void
    {
        $marketing = $request->boolean('marketing_opt_in');
        $minor = $this->isMinor($data['birth_date']);

        $user->forceFill([
            'terms_accepted_at' => now(),
            'privacy_accepted_at' => now(),
            'marketing_opt_in' => $marketing,
            'marketing_opt_in_at' => $marketing ? now() : null,
            'parental_consent_name' => $minor ? $data['parental_name'] : null,
            'parental_consent_relationship' => $minor ? $data['parental_relationship'] : null,
            'parental_consent_at' => $minor ? now() : null,
        ])->save();

        $this->record($request, 'terms_privacy', true, $user->id);
        $this->record($request, 'marketing_email', $marketing, $user->id);

        if ($minor) {
            $this->record($request, 'parental_authorization', true, $user->id);
        }
    }

    public function record(Request $request, string $type, bool $granted, ?int $userId = null, ?string $visitor = null): void
    {
        if (! in_array($type, ConsentLog::TYPES, true)) {
            throw new InvalidArgumentException('Tipo de consentimento desconhecido.');
        }

        $visitor ??= $this->preferences($request)['id']
            ?? ($request->hasSession() ? hash('sha256', $request->session()->getId()) : null);

        (new ConsentLog)->forceFill([
            'user_id' => $userId,
            'session_token' => $visitor,
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) (config('lgpd.ip_salt') ?: config('app.key'))),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 512),
            'consent_type' => $type,
            'granted' => $granted,
            'policy_version' => config('lgpd.policy_version'),
        ])->save();
    }

    /** Escolha de cookies ainda válida (mesma versão da política) ou null. */
    public function preferences(Request $request): ?array
    {
        $saved = json_decode((string) $request->cookie(self::COOKIE), true);

        if (! is_array($saved) || ($saved['v'] ?? null) !== config('lgpd.policy_version')) {
            return null;
        }

        return ['analytics' => (bool) ($saved['a'] ?? false), 'marketing' => (bool) ($saved['m'] ?? false),
            'id' => is_string($saved['id'] ?? null) ? mb_substr($saved['id'], 0, 64) : null];
    }

    /** Registra a escolha e devolve o valor do cookie. */
    public function saveCookieChoice(Request $request, bool $analytics, bool $marketing): string
    {
        $visitor = $this->preferences($request)['id'] ?? Str::random(40);
        $userId = $request->user()?->id;

        DB::transaction(function () use ($request, $analytics, $marketing, $userId, $visitor) {
            $this->record($request, 'analytics_cookies', $analytics, $userId, $visitor);
            $this->record($request, 'marketing_pixels', $marketing, $userId, $visitor);
        });

        return json_encode(['v' => config('lgpd.policy_version'), 'a' => $analytics, 'm' => $marketing, 'id' => $visitor]);
    }

    /** Link assinado, sempre com APP_URL, para o rodapé dos e-mails. */
    public function unsubscribeUrl(User $user): string
    {
        if ($user->marketing_unsubscribe_token === null) {
            $user->forceFill(['marketing_unsubscribe_token' => Str::random(48)])->save();
        }

        return rtrim(config('app.url'), '/').URL::signedRoute('marketing.unsubscribe',
            ['token' => $user->marketing_unsubscribe_token], absolute: false);
    }

    public function revokeMarketing(Request $request, User $user): void
    {
        if (! $user->marketing_opt_in) {
            return;
        }

        DB::transaction(function () use ($request, $user) {
            $user->forceFill(['marketing_opt_in' => false, 'marketing_opt_in_at' => null])->save();
            $this->record($request, 'marketing_email', false, $user->id);
        });
    }
}
