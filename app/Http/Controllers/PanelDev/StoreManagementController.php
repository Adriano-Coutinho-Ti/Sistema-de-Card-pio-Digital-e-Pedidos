<?php

namespace App\Http\Controllers\PanelDev;

use App\Enums\StoreStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Store;
use App\Models\StoreUser;
use App\Rules\ValidCnpj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StoreManagementController extends Controller
{
    /** A página abre com o esqueleto; a tabela é buscada no mesmo endereço (ou vem junto com ?sem_js=1). */
    public function index(Request $request): Response
    {
        $partial = $request->ajax();
        $status = StoreStatus::tryFrom($request->string('status')->toString());
        $search = mb_substr(trim($request->string('q')->toString()), 0, 100);

        $data = ['search' => $search, 'status' => $status, 'stores' => null];

        if ($partial || $request->boolean('sem_js')) {
            $data['stores'] = $this->search($search, $status);
        }

        return response()
            ->view($partial ? 'panel-dev.partials.store-table' : 'panel-dev.stores', $data)
            ->header('Vary', 'X-Requested-With')
            ->header('Cache-Control', 'no-store, private');
    }

    public function show(Store $store): View
    {
        return view('panel-dev.store', [
            'cnpj' => ValidCnpj::format($store->cnpj),
            'store' => $store,
            'owners' => StoreUser::with('user')->where('store_id', $store->id)->where('role', UserRole::Owner)->get(),
            'history' => AuditLog::with('user')->where('store_id', $store->id)->latest('id')->limit(20)->get(),
        ]);
    }

    public function updateFee(Request $request, Store $store): RedirectResponse
    {
        $request->merge(['marketplace_fee_percent' => str_replace(',', '.', trim((string) $request->input('marketplace_fee_percent')))]);
        $range = 'A taxa precisa ficar entre 0,00% e 50,00%, com até duas casas.';

        $fee = $request->validate(
            ['marketplace_fee_percent' => ['required', 'numeric', 'decimal:0,2', 'between:0,50']],
            ['marketplace_fee_percent.*' => $range],
        )['marketplace_fee_percent'];

        DB::transaction(function () use ($request, $store, $fee) {
            $before = $store->marketplace_fee_percent;
            $store->forceFill(['marketplace_fee_percent' => $fee])->save();

            if ($before !== $store->marketplace_fee_percent) {
                AuditLog::record($request, 'store.fee', ['from' => $before, 'to' => $store->marketplace_fee_percent], $store->id);
            }
        });

        return back()->with('updated', 'Taxa de '.$store->name.' atualizada.');
    }

    public function updateStatus(Request $request, Store $store): RedirectResponse
    {
        $action = $request->validate(['action' => ['required', 'in:suspend,reactivate']])['action'];

        if ($store->status === StoreStatus::Cancelled) {
            return back()->with('error', 'Loja cancelada não pode ser suspensa nem reativada.');
        }

        $suspended = $store->status === StoreStatus::Suspended;

        if (($action === 'suspend') === $suspended) {
            return back()->with('error', $suspended ? 'A loja já está suspensa.' : 'A loja não está suspensa.');
        }

        DB::transaction(function () use ($request, $store, $action) {
            $before = $store->status;

            $store->forceFill($action === 'suspend'
                ? ['status' => StoreStatus::Suspended, 'status_before_suspension' => $before->value]
                : ['status' => StoreStatus::tryFrom((string) $store->status_before_suspension) ?? StoreStatus::Active,
                    'status_before_suspension' => null])->save();

            AuditLog::record($request, 'store.'.$action, ['from' => $before->value, 'to' => $store->status->value], $store->id);
        });

        return back()->with('updated', $store->name.($action === 'suspend' ? ' foi suspensa.' : ' foi reativada.'));
    }

    private function search(string $search, ?StoreStatus $status)
    {
        $query = Store::query()->latest('id');

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $digits = preg_match('#^[0-9A-Za-z./\- ]+$#', $search) ? preg_replace('/[^0-9A-Za-z]+/', '', $search) : '';

            $query->where(function ($where) use ($like, $digits) {
                $where->where('name', 'like', $like)->orWhere('slug', 'like', $like);

                if (strlen($digits) >= 3) {
                    $where->orWhereRaw("REPLACE(REPLACE(REPLACE(cnpj, '.', ''), '/', ''), '-', '') LIKE ?", ["%{$digits}%"]);
                }
            });
        }

        return $query->paginate(20)->withQueryString();
    }
}
