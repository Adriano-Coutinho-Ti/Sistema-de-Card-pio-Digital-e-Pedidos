{{-- Aceite obrigatório e marketing opcional, separados. Nenhum vem marcado de fábrica. --}}
<div class="space-y-4">
    <fieldset class="space-y-2">
        <legend class="mb-2 text-lg font-bold">Termos e privacidade</legend>
        <label class="flex cursor-pointer items-start gap-3">
            <input type="checkbox" name="terms" value="1" class="mt-1 size-5 shrink-0 accent-primary" @checked(old('terms')) required>
            <span>Li e aceito os <a class="text-link underline" href="/termos" target="_blank" rel="noopener">Termos de Uso</a> e a <a class="text-link underline" href="/privacidade" target="_blank" rel="noopener">Política de Privacidade</a>.</span>
        </label>
        @error('terms')
            <p class="border-l-4 border-danger pl-2 text-sm font-semibold">{{ $message }}</p>
        @enderror
    </fieldset>

    <fieldset class="border-t border-line pt-4">
        <legend class="sr-only">Comunicações de marketing (opcional)</legend>
        <label class="flex cursor-pointer items-start gap-3">
            <input type="checkbox" name="marketing_opt_in" value="1" class="mt-1 size-5 shrink-0 accent-primary" @checked(old('marketing_opt_in'))>
            <span>Opcional: quero receber ofertas e novidades por e-mail. Posso sair quando quiser.</span>
        </label>
    </fieldset>
</div>
