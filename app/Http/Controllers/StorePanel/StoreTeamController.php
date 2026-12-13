<?php

namespace App\Http\Controllers\StorePanel;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\StoreUser;
use App\Models\User;
use App\Support\PanelMenu;
use App\Tenancy\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StoreTeamController extends Controller
{
    public function __construct(private CurrentStore $current) {}

    public function index(Request $request): Response
    {
        $partial = $request->ajax();
        $store = $this->current->get();
        $members = $partial || $request->boolean('sem_js')
            ? StoreUser::with('user')->where('store_id', $store->id)->orderByRaw("FIELD(role, 'owner', 'staff', 'courier')")->orderBy('id')->get()
            : null;

        return response()
            ->view($partial ? 'store-panel.settings.partials.team-table' : 'store-panel.settings.team', [
                'store' => $store,
                'members' => $members,
                'links' => PanelMenu::for($request->attributes->get('store_link')->role, $store),
            ])
            ->header('Vary', 'X-Requested-With')
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email'))),
            'name' => trim(strip_tags((string) $request->input('name')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            // Conta que já existe não é reaproveitada: a loja não pode tomar o acesso de outra pessoa.
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'function' => ['required', 'in:'.implode(',', array_keys(StoreUser::FUNCTIONS))],
        ], ['email.unique' => 'Este e-mail já tem conta. Use outro e-mail.']);

        $store = $this->current->get();
        $password = $this->temporaryPassword();

        DB::transaction(function () use ($request, $store, $data, $password) {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $password]);
            $user->forceFill(['must_change_password' => true])->save();

            $link = StoreUser::link($store, $user, $this->roleFor($data['function']));
            $link->forceFill(['position' => $this->positionFor($data['function']), 'created_account' => true])->save();

            AuditLog::record($request, 'team.create', ['member' => $link->id, 'funcao' => $data['function']], $store->id);
        });

        return $this->back()->with('success', 'Pessoa cadastrada na equipe.')
            ->with('temporary_password', ['email' => $data['email'], 'password' => $password]);
    }

    public function edit(Request $request): View
    {
        return view('store-panel.settings.team-member', [
            'store' => $this->current->get(),
            'member' => $this->member($request),
            'links' => PanelMenu::for($request->attributes->get('store_link')->role, $this->current->get()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $member = $this->member($request);
        $function = $request->validate(['function' => ['required', 'in:'.implode(',', array_keys(StoreUser::FUNCTIONS))]])['function'];

        DB::transaction(function () use ($request, $member, $function) {
            $member->forceFill(['role' => $this->roleFor($function), 'position' => $this->positionFor($function)])->save();
            AuditLog::record($request, 'team.update', ['member' => $member->id, 'funcao' => $function], $member->store_id);
        });

        return $this->back()->with('updated', 'Função atualizada.');
    }

    public function access(Request $request): RedirectResponse
    {
        $member = $this->member($request);
        $active = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];

        DB::transaction(function () use ($request, $member, $active) {
            $member->forceFill(['is_active' => $active])->save();
            AuditLog::record($request, 'team.access', ['member' => $member->id, 'ativo' => $active], $member->store_id);
        });

        return $this->back()->with('updated', $active ? 'Acesso ativado.' : 'Acesso desativado.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $member = $this->member($request);
        $user = $member->user;

        // Só a senha de contas criadas por esta loja e que não são usadas em nenhum outro lugar.
        if (! $member->created_account || $user->is_platform_dev || $user->storeLinks()->count() !== 1) {
            return $this->back()->with('error', 'Esta conta pertence à própria pessoa. Peça para ela usar "Esqueci minha senha".');
        }

        $password = $this->temporaryPassword();

        DB::transaction(function () use ($request, $member, $user, $password) {
            $user->forceFill(['password' => $password, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            AuditLog::record($request, 'team.password', ['member' => $member->id], $member->store_id);
        });

        return $this->back()->with('success', 'Nova senha temporária gerada.')
            ->with('temporary_password', ['email' => $user->email, 'password' => $password]);
    }

    /** Só equipe e entregadores desta loja; o dono não pode ser alterado por aqui. */
    private function member(Request $request): StoreUser
    {
        return StoreUser::with('user')->where('store_id', $this->current->id())
            ->where('role', '!=', UserRole::Owner)->findOrFail((int) $request->route('member'));
    }

    private function roleFor(string $function): UserRole
    {
        return $function === 'courier' ? UserRole::Courier : UserRole::Staff;
    }

    private function positionFor(string $function): ?string
    {
        return $function === 'courier' ? null : $function;
    }

    /** Mostrada uma única vez ao dono; a pessoa é obrigada a trocar no primeiro acesso. */
    private function temporaryPassword(): string
    {
        return Str::password(12, symbols: false);
    }

    private function back(): RedirectResponse
    {
        return redirect('/painel/'.$this->current->get()->slug.'/equipe');
    }
}
