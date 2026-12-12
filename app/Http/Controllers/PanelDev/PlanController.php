<?php

namespace App\Http\Controllers\PanelDev;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SaasPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('panel-dev.plans', ['plans' => SaasPlan::orderBy('price_monthly')->get()]);
    }

    public function create(): View
    {
        return view('panel-dev.plan-form', ['plan' => new SaasPlan]);
    }

    public function edit(SaasPlan $plan): View
    {
        return view('panel-dev.plan-form', ['plan' => $plan]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            $plan = SaasPlan::create($data);
            AuditLog::record($request, 'plan.create', ['plan_id' => $plan->id, ...$data]);
        });

        return redirect()->route('panel-dev.plans.index')->with('success', 'Plano criado.');
    }

    public function update(Request $request, SaasPlan $plan): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $plan, $data) {
            $plan->update($data);
            AuditLog::record($request, 'plan.update', ['plan_id' => $plan->id, ...$data]);
        });

        return redirect()->route('panel-dev.plans.index')->with('updated', 'Plano atualizado.');
    }

    public function destroy(Request $request, SaasPlan $plan): RedirectResponse
    {
        DB::transaction(function () use ($request, $plan) {
            AuditLog::record($request, 'plan.delete', ['plan_id' => $plan->id, 'name' => $plan->name]);
            $plan->delete();
        });

        return redirect()->route('panel-dev.plans.index')->with('deleted', 'Plano excluído.');
    }

    private function validated(Request $request): array
    {
        $price = trim((string) $request->input('price_monthly'));

        // Aceita "1.234,56" e "79.90".
        if (str_contains($price, ',')) {
            $price = str_replace(['.', ','], ['', '.'], $price);
        }

        $request->merge(['price_monthly' => $price, 'is_active' => $request->boolean('is_active')]);

        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_monthly' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999'],
            'billing_cycle_days' => ['required', 'integer', 'between:1,366'],
            'trial_days' => ['required', 'integer', 'between:0,90'],
            'max_products' => ['nullable', 'integer', 'between:1,1000000'],
            'is_active' => ['boolean'],
        ]);
    }
}
