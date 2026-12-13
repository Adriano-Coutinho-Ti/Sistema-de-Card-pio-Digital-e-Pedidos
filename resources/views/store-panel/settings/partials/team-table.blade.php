<ul class="divide-y divide-line rounded-xl border border-line bg-panel">
    @foreach ($members as $member)
        <li class="flex items-center justify-between gap-3 p-3">
            <div class="min-w-0">
                <p class="font-semibold break-words">{{ $member->user->name }}</p>
                <p class="text-sm break-all text-muted">{{ $member->user->email }}</p>
                <p class="text-sm">{{ $member->functionLabel() }} · {{ $member->is_active ? 'Acesso ativo' : 'Acesso desativado' }}</p>
            </div>
            @if ($member->role !== \App\Enums\UserRole::Owner)
                <x-ui.kebab-menu :subject="$member->user->name" :id="$member->id" :items="[
                    ['label' => 'Editar função', 'action' => 'edit'],
                    $member->is_active
                        ? ['label' => 'Desativar acesso', 'action' => 'disable', 'danger' => true, 'confirm' => true, 'question' => 'Desativar o acesso de '.$member->user->name.'?']
                        : ['label' => 'Ativar acesso', 'action' => 'enable'],
                    ['label' => 'Redefinir senha temporária', 'action' => 'password', 'confirm' => true, 'question' => 'Gerar uma nova senha temporária para '.$member->user->name.'?'],
                ]" />
            @endif
        </li>
    @endforeach
</ul>
