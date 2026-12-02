<label class="min-w-0">
    <span class="ui-label">Senha (mínimo de oito caracteres)</span>
    <x-ui.input type="password" autocomplete="new-password" minlength="8" x-model="values.password"
        aria-describedby="user-password-error" x-bind:aria-invalid="Boolean(fieldError('password'))" required />
    <span id="user-password-error" class="text-red-700" x-text="fieldError('password')"></span>
</label>
<label class="min-w-0">
    <span class="ui-label">Confirme a senha</span>
    <x-ui.input type="password" autocomplete="new-password" minlength="8" x-model="values.password_confirmation" required />
</label>
