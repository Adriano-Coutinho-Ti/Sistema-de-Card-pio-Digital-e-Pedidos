{{-- O valor salvo nunca vai para a página: só o indicador mascarado. --}}
<div>
    <x-ui.field :name="$name" :label="$label" type="password" autocomplete="new-password" spellcheck="false" maxlength="500"
        :hint="$masks[$name] ? 'Salvo: '.$masks[$name].'. Preencha só para trocar.' : 'Ainda não informado.'" />
    @if ($masks[$name])
        <label class="mt-1 flex cursor-pointer items-center gap-2 text-sm">
            <input type="checkbox" name="remove[]" value="{{ $name }}" class="size-4 accent-primary">
            <span>Apagar o valor salvo</span>
        </label>
    @endif
</div>
