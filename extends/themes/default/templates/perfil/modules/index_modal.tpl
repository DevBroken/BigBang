{if $isLoggedIn && !$isOwnProfile}
    <div class="profile-modal" id="message-modal" hidden>
        <form class="profile-modal-card" id="message-form" data-username="{$profile.username|escape:'html'}">
            <h3>Enviar mensaje a {$profile.username|escape:'html'}</h3>
            <input type="hidden" name="_token" value="{$csrf|default:''}">
            <textarea name="body" class="form-textarea" rows="5" placeholder="Escribe tu mensaje..." required></textarea>
            <div class="profile-modal-error alert alert-error" hidden></div>
            <div class="profile-modal-actions">
                <button type="submit" class="btn btn-primary btn-sm">Enviar</button>
                <button type="button" class="btn btn-ghost btn-sm profile-modal-cancel">Cancelar</button>
            </div>
        </form>
    </div>

    <div class="profile-modal" id="report-modal" hidden>
        <form class="profile-modal-card" id="report-form" data-username="{$profile.username|escape:'html'}">
            <h3>Denunciar a {$profile.username|escape:'html'}</h3>
            <input type="hidden" name="_token" value="{$csrf|default:''}">
            <label class="form-label" for="report-reason">Motivo</label>
            <select name="reason" id="report-reason" class="form-select" required>
                {foreach from=$reportReasons item=reason}
                    <option value="{$reason.slug|escape:'html'}">{$reason.name|escape:'html'}</option>
                {/foreach}
            </select>
            <textarea name="description" class="form-textarea" rows="4" placeholder="Detalles (opcional)" maxlength="1000"></textarea>
            <div class="profile-modal-error alert alert-error" hidden></div>
            <div class="profile-modal-actions">
                <button type="submit" class="btn btn-danger btn-sm">Enviar denuncia</button>
                <button type="button" class="btn btn-ghost btn-sm profile-modal-cancel">Cancelar</button>
            </div>
        </form>
    </div>
{/if}