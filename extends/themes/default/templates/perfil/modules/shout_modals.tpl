{* Modales globales de shouts: denuncia y compartir (uno solo por página) *}
<div class="profile-modal" id="shout-report-modal" hidden>
    <form class="profile-modal-card profile-shout-report-form" id="shout-report-form" data-shout-id="">
        <h3>Denunciar shout</h3>
        <label class="form-label" for="shout-report-reason">Motivo</label>
        <select name="reason" id="shout-report-reason" class="form-select" required>
            <option value="" disabled selected>Motivo…</option>
            {foreach from=$reportReasons item=reason}
                <option value="{$reason.slug|escape:'html'}">{$reason.name|escape:'html'}</option>
            {/foreach}
        </select>
        <label class="form-label" for="shout-report-description">Detalle (opcional)</label>
        <input type="text" name="description" id="shout-report-description" class="form-input"
               maxlength="500" placeholder="Detalle (opcional)">
        <div class="profile-modal-actions">
            <button type="submit" class="btn btn-danger btn-sm">Enviar denuncia</button>
            <button type="button" class="btn btn-ghost btn-sm profile-modal-cancel">Cancelar</button>
        </div>
    </form>
</div>

<div class="profile-modal" id="shout-share-modal" hidden>
    <div class="profile-modal-card" role="dialog" aria-modal="true" aria-labelledby="shout-share-title">
        <h3 id="shout-share-title">Compartir en mi muro</h3>
        <div class="profile-shout-share-preview" id="shout-share-preview" aria-live="polite"></div>
        <label class="form-label" for="shout-share-body">Comentario (opcional)</label>
        <textarea id="shout-share-body" class="form-textarea" rows="2" maxlength="280"
                  placeholder="Agregá un comentario…"></textarea>
        <div class="profile-modal-actions">
            <button type="button" class="btn btn-ghost btn-sm is-left" data-shout-action="share-copy">Copiar enlace</button>
            <button type="button" class="btn btn-primary btn-sm" data-shout-action="share-publish">Compartir en mi muro</button>
            <button type="button" class="btn btn-ghost btn-sm profile-modal-cancel">Cerrar</button>
        </div>
    </div>
</div>
