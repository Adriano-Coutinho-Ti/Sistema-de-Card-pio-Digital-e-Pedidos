<?php

namespace App\Http\Controllers\PanelDev;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class IntegrationSettingsController extends Controller
{
    /** Chave => é segredo (mascarado e nunca devolvido à página). */
    private const FIELDS = [
        'evolution_url' => false,
        'evolution_api_key' => true,
        'mp_public_key' => false,
        'mp_access_token' => true,
        'mp_client_id' => false,
        'mp_client_secret' => true,
        'n8n_webhook_url' => false,
    ];

    public function edit(): View
    {
        $values = $masks = [];

        foreach (self::FIELDS as $key => $secret) {
            $value = PlatformSetting::value($key);

            if ($secret) {
                $masks[$key] = PlatformSetting::mask($value);
            } else {
                $values[$key] = $value;
            }
        }

        return view('panel-dev.integrations', ['values' => $values, 'masks' => $masks]);
    }

    public function update(Request $request): RedirectResponse
    {
        $url = ['nullable', 'string', 'max:255', 'url:http,https'];
        $text = ['nullable', 'string', 'max:500'];

        $data = $request->validate([
            'evolution_url' => $url,
            'evolution_api_key' => $text,
            'mp_public_key' => $text,
            'mp_access_token' => $text,
            'mp_client_id' => $text,
            'mp_client_secret' => $text,
            'n8n_webhook_url' => $url,
            'remove' => ['nullable', 'array'],
        ]);

        $remove = array_keys(array_intersect_key(self::FIELDS, array_flip(array_filter($data['remove'] ?? [], 'is_string'))));
        $this->requireKeyForNewHost($data, $remove);

        DB::transaction(function () use ($request, $data, $remove) {
            $changed = [];

            foreach (self::FIELDS as $key => $secret) {
                $new = $data[$key] ?? null;

                if (in_array($key, $remove, true)) {
                    $new = null;
                } elseif ($secret && $new === null) {
                    continue; // campo secreto vazio: mantém o que está salvo
                }

                if ($new !== PlatformSetting::value($key)) {
                    PlatformSetting::put($key, $new, $secret, $request->user()->id);
                    $changed[] = $key;
                }
            }

            if ($changed !== []) {
                AuditLog::record($request, 'settings.update', ['keys' => $changed]); // só os nomes
            }
        });

        return redirect()->route('panel-dev.integrations.edit')->with('updated', 'Integrações salvas.');
    }

    public function test(): RedirectResponse
    {
        $url = PlatformSetting::value('evolution_url');
        $key = PlatformSetting::value('evolution_api_key');

        if ($url === null || $key === null) {
            return back()->with('error', 'Salve o endereço e a chave da Evolution API antes de testar.');
        }

        try {
            $response = Http::timeout(8)->connectTimeout(4)->withoutRedirecting()
                ->withHeaders(['apikey' => $key])->acceptJson()
                ->get(rtrim($url, '/').'/instance/fetchInstances');
            $status = $response->status();
        } catch (Throwable $e) {
            $status = null;
            Log::warning('Evolution API sem resposta', ['erro' => $e::class]);
        }

        if ($status === 200) {
            return back()->with('success', 'Conexão com a Evolution API confirmada.');
        }

        return back()->with('error', match (true) {
            $status === null => 'A Evolution API não respondeu. Confira o endereço.',
            $status === 401 || $status === 403 => 'A Evolution API recusou a chave.',
            default => 'A Evolution API respondeu com erro (código '.$status.').',
        });
    }

    /** Impede que a chave salva seja enviada a outro servidor só trocando o endereço. */
    private function requireKeyForNewHost(array $data, array $remove): void
    {
        $origin = fn (?string $url) => strtolower((string) parse_url((string) $url, PHP_URL_SCHEME).'://'
            .parse_url((string) $url, PHP_URL_HOST).':'.parse_url((string) $url, PHP_URL_PORT));

        $old = PlatformSetting::value('evolution_url');
        $new = $data['evolution_url'] ?? null;

        if ($new !== null && $old !== null && $origin($old) !== $origin($new) && empty($data['evolution_api_key'])
            && PlatformSetting::value('evolution_api_key') !== null && ! in_array('evolution_api_key', $remove, true)) {
            throw ValidationException::withMessages([
                'evolution_api_key' => 'Ao trocar o endereço, informe a chave de novo.',
            ]);
        }
    }
}
