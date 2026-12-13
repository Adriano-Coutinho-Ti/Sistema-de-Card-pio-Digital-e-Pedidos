<?php

namespace App\Http\Controllers\StorePanel;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Store;
use App\Rules\BrandColor;
use App\Rules\ValidCnpj;
use App\Support\PanelMenu;
use App\Tenancy\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StoreSettingsController extends Controller
{
    private const SAVED = 'Configurações da loja atualizadas com sucesso.';

    private const STATES = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
        'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];

    public function __construct(private CurrentStore $current) {}

    public function index(Request $request): View
    {
        $store = $this->current->get();

        return view('store-panel.settings.index', [
            'store' => $store,
            'hours' => $store->hours()->get()->keyBy('day_of_week'),
            'states' => self::STATES,
            'links' => PanelMenu::for($request->attributes->get('store_link')->role, $store),
        ]);
    }

    public function identity(Request $request): RedirectResponse
    {
        $this->clean($request, ['name', 'slogan']);
        $request->merge(['primary_color' => strtolower(trim((string) $request->input('primary_color'))) ?: null]);
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slogan' => ['nullable', 'string', 'max:160'],
            'primary_color' => ['nullable', new BrandColor],
            'logo' => $image,
            'banner' => $image,
        ]);

        $store = $this->current->get();
        $old = [];
        $values = ['name' => $data['name'], 'slogan' => $data['slogan'] ?? null, 'primary_color' => $data['primary_color'] ?? null];

        foreach (['logo', 'banner'] as $field) {
            if ($request->hasFile($field)) {
                // Nome aleatório e extensão definida pelo conteúdo, nunca pelo nome enviado.
                $values[$field.'_path'] = $request->file($field)->store('lojas/'.$store->uuid, 'public');
                $old[] = $store->{$field.'_path'};
            }
        }

        $this->save($request, $store, $values, 'identidade');
        Storage::disk('public')->delete(array_filter($old));

        return $this->done();
    }

    public function legal(Request $request): RedirectResponse
    {
        $this->clean($request, ['legal_name', 'street', 'street_number', 'address_complement', 'district', 'city',
            'zip_code', 'privacy_email', 'abuse_email', 'support_phone', 'cnpj']);
        $request->merge(['state' => strtoupper(trim((string) $request->input('state')))]);

        $data = $request->validate([
            'legal_name' => ['required', 'string', 'max:150'],
            'cnpj' => ['required', 'string', 'max:18', new ValidCnpj],
            'zip_code' => ['required', 'regex:/^\d{5}-?\d{3}$/'],
            'street' => ['required', 'string', 'max:150'],
            'street_number' => ['required', 'string', 'max:20'],
            'address_complement' => ['nullable', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'in:'.implode(',', self::STATES)],
            'privacy_email' => ['required', 'email', 'max:255'],
            'abuse_email' => ['required', 'email', 'max:255'],
            'support_phone' => ['nullable', 'regex:/^[\d()+\-\s]{10,20}$/'],
        ]);

        $data['cnpj'] = ValidCnpj::normalize($data['cnpj']);
        $data['zip_code'] = preg_replace('/\D+/', '', $data['zip_code']);
        $data['support_phone'] = preg_replace('/\D+/', '', (string) ($data['support_phone'] ?? '')) ?: null;
        $data['address_complement'] ??= null;

        $store = $this->current->get();
        $data['address'] = mb_substr($store->forceFill($data)->fullAddress(), 0, 255);

        $this->save($request, $store, $data, 'dados legais');

        return $this->done();
    }

    public function hours(Request $request): RedirectResponse
    {
        $time = ['nullable', 'date_format:H:i'];

        $days = $request->validate([
            'days' => ['required', 'array:0,1,2,3,4,5,6', 'size:7'],
            'days.*.is_open' => ['required', 'boolean'],
            'days.*.open_time' => $time,
            'days.*.close_time' => $time,
            'days.*.second_open_time' => $time,
            'days.*.second_close_time' => $time,
        ], ['days.*.*.date_format' => 'Use o horário no formato 18:30.'])['days'];

        $errors = [];

        foreach ($days as $day => &$row) {
            $row = ['day_of_week' => (int) $day, 'is_open' => (bool) $row['is_open'],
                'open_time' => $row['open_time'] ?? null, 'close_time' => $row['close_time'] ?? null,
                'second_open_time' => $row['second_open_time'] ?? null, 'second_close_time' => $row['second_close_time'] ?? null];

            if (! $row['is_open']) {
                $row = [...$row, 'open_time' => null, 'close_time' => null, 'second_open_time' => null, 'second_close_time' => null];

                continue;
            }

            if ($error = $this->shiftError($row)) {
                $errors["days.$day.open_time"] = $error;
            }
        }
        unset($row);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $store = $this->current->get();

        DB::transaction(function () use ($request, $store, $days) {
            foreach ($days as $row) {
                $store->hours()->updateOrCreate(['day_of_week' => $row['day_of_week']], $row);
            }
            AuditLog::record($request, 'store.settings', ['bloco' => 'horários'], $store->id);
        });

        return $this->done();
    }

    public function ordering(Request $request): RedirectResponse
    {
        $mode = $request->validate(['mode' => ['required', 'in:open,paused,auto']])['mode'];

        $this->save($request, $this->current->get(), ['manual_status' => $mode === 'auto' ? null : $mode], 'recebimento: '.$mode);

        return $this->done();
    }

    private function shiftError(array $row): ?string
    {
        ['open_time' => $open, 'close_time' => $close, 'second_open_time' => $open2, 'second_close_time' => $close2] = $row;

        return match (true) {
            $open === null || $close === null => 'Informe a abertura e o fechamento.',
            $open === $close => 'A abertura e o fechamento não podem ser iguais.',
            ($open2 === null) !== ($close2 === null) => 'Preencha os dois horários do segundo turno, ou nenhum.',
            $open2 === null => null,
            $open2 === $close2 => 'O segundo turno não pode abrir e fechar no mesmo horário.',
            $close < $open || $open2 < $close => 'O segundo turno precisa começar depois do fim do primeiro.',
            default => null,
        };
    }

    private function save(Request $request, Store $store, array $values, string $block): void
    {
        DB::transaction(function () use ($request, $store, $values, $block) {
            $store->forceFill($values)->save();
            AuditLog::record($request, 'store.settings', ['bloco' => $block], $store->id);
        });
    }

    private function done(): RedirectResponse
    {
        return redirect('/painel/'.$this->current->get()->slug.'/configuracoes')->with('updated', self::SAVED);
    }

    /** Tira marcação HTML antes de validar; a tela ainda escapa tudo na saída. */
    private function clean(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => trim(strip_tags($request->input($field)))]);
            }
        }
    }
}
