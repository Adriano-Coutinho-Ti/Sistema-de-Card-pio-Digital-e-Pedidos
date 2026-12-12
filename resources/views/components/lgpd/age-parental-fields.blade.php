{{-- Usar dentro de um bloco x-data="ageGate(...)". O servidor valida de novo. --}}
@php
    $minor = app(\App\Services\LgpdConsentService::class)->isMinor(old('birth_date'));
    $first = $errors->keys()[0] ?? null;
@endphp
<fieldset class="space-y-4 rounded-xl border border-line p-4" x-show="minor" x-bind:disabled="!minor"
    @unless ($minor) style="display: none" @endunless>
    <legend class="px-1 font-bold">Autorização do responsável</legend>
    <p class="text-sm text-muted">Quem tem menos de 18 anos precisa da autorização dos pais ou do responsável legal.</p>

    <x-ui.field name="parental_name" label="Nome completo do responsável legal" autocomplete="off" maxlength="120" x-bind:required="minor" />

    <div>
        <label for="parental_relationship" class="mb-1 block text-sm font-semibold">Grau de parentesco</label>
        <select id="parental_relationship" name="parental_relationship" class="field" x-bind:required="minor"
            @error('parental_relationship') aria-invalid="true" aria-describedby="parental_relationship-error" @enderror
            @if ($first === 'parental_relationship') autofocus @endif>
            <option value="">Escolha…</option>
            @foreach (\App\Services\LgpdConsentService::RELATIONSHIPS as $value => $label)
                <option value="{{ $value }}" @selected(old('parental_relationship') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('parental_relationship')
            <p id="parental_relationship-error" class="mt-1 border-l-4 border-danger pl-2 text-sm font-semibold">{{ $message }}</p>
        @enderror
    </div>

    <label class="flex cursor-pointer items-start gap-3">
        <input type="checkbox" name="parental_authorization" value="1" class="mt-1 size-5 shrink-0 accent-primary"
            x-bind:required="minor" @if ($first === 'parental_authorization') autofocus @endif>
        <span>Declaro que meus pais ou responsável legal autorizam expressamente este cadastro.</span>
    </label>
    @error('parental_authorization')
        <p class="border-l-4 border-danger pl-2 text-sm font-semibold">{{ $message }}</p>
    @enderror
</fieldset>
