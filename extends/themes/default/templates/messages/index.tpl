{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="container container-lg">
    <div class="messages-page">
        <div class="messages-head"><h1>Mensajes</h1></div>

        <nav class="messages-box-nav" aria-label="Carpetas de mensajes">
            <a href="/mensajes?box=recibidos" class="btn btn-sm {if $box == 'recibidos'}btn-primary{else}btn-ghost{/if}">
                <i class="icon-inbox" aria-hidden="true"></i> Recibidos
            </a>
            <a href="/mensajes?box=enviados" class="btn btn-sm {if $box == 'enviados'}btn-primary{else}btn-ghost{/if}">
                <i class="icon-send" aria-hidden="true"></i> Enviados
            </a>
            <a href="/mensajes?box=avisos" class="btn btn-sm {if $box == 'avisos'}btn-primary{else}btn-ghost{/if}">
                <i class="icon-megaphone" aria-hidden="true"></i> Avisos
            </a>
            <a href="/mensajes?box=borradores" class="btn btn-sm {if $box == 'borradores'}btn-primary{else}btn-ghost{/if}">
                <i class="icon-file-text" aria-hidden="true"></i> Borradores
            </a>
            <a href="/mensajes?box=redactar" class="btn btn-sm {if $box == 'redactar'}btn-primary{else}btn-secondary{/if}">
                <i class="icon-pencil" aria-hidden="true"></i> Redactar
            </a>
        </nav>

        <div class="messages-layout">
            <aside class="messages-list-panel">
                {if $box == 'borradores'}
                    <ul class="messages-list">
                        {if !empty($drafts)}
                            {foreach $drafts as $d}
                                <li class="messages-list-item">
                                    <a href="/mensajes?box=borradores&d={$d.id}" class="draft-open" data-id="{$d.id}" data-body="{$d.body|escape:'html'}">
                                        <div class="messages-list-body">
                                            <div class="messages-list-top">
                                                <strong>{$d.recipient_username|default:'Sin destinatario'|escape:'html'}</strong>
                                                <span class="local-time" data-ts="{$d.updated_at}">{$d.updated_at|date_format:"%d/%m %H:%i"}</span>
                                            </div>
                                            <p>{$d.body|truncate:60|escape:'html'}</p>
                                        </div>
                                    </a>
                                </li>
                            {/foreach}
                        {else}
                            <li class="messages-empty">No tienes borradores.</li>
                        {/if}
                    </ul>
                {elseif $box == 'redactar'}
                    <div class="messages-empty">Completa el destinatario y escribe tu mensaje.</div>
                {else}
                    <ul class="messages-list">
                        {if !empty($conversations)}
                            {foreach $conversations as $c}
                                {$isSystem = $c.subject|default:'' === 'system'}
                                {$isStaff = $c.other_role|default:'' === 'admin' || $c.other_role|default:'' === 'mod'}
                                {$label = $isSystem ? 'Sistema' : ($isStaff ? 'Equipo' : $c.other_username)}
                                <li class="messages-list-item {if $selected && $selected.conversation_id == $c.conversation_id}is-active{/if} {if $c.unread_count > 0}unread{/if}">
                                    <a href="/mensajes/{$c.conversation_id}?box={$box}">
                                        <div class="messages-list-avatar">
                                            <img src="{$c.avatar_url}" alt="" loading="lazy">
                                        </div>
                                        <div class="messages-list-body">
                                            <div class="messages-list-top">
                                                <strong>{$label|escape:'html'}</strong>
                                                <span class="local-time" data-ts="{$c.last_message_at}">{$c.last_message_at|date_format:"%d/%m %H:%i"}</span>
                                            </div>
                                            <p>{$c.last_body|default:''|truncate:60|escape:'html'}</p>
                                            {if $isSystem}<span class="messages-tag messages-tag--system">Sistema</span>{/if}
                                            {if $isStaff}<span class="messages-tag messages-tag--staff">Staff</span>{/if}
                                            {if $c.unread_count > 0}<span class="messages-unread-dot">{$c.unread_count}</span>{/if}
                                        </div>
                                    </a>
                                </li>
                            {/foreach}
                        {else}
                            <li class="messages-empty">No hay conversaciones en esta carpeta.</li>
                        {/if}
                    </ul>
                {/if}
            </aside>

            <section class="messages-thread-panel">
                {if $box == 'redactar'}
                    <div class="messages-thread-head"><h2>Redactar mensaje</h2></div>
                    <form class="messages-compose messages-compose--new" id="compose-new-form">
                        <input type="hidden" name="_token" value="{$csrf|escape:'html'}">
                        <label class="form-label" for="compose-recipient">Para</label>
                        <input type="text" id="compose-recipient" name="recipient" class="form-control" placeholder="Nombre de usuario" required>
                        <label class="form-label" for="compose-body">Mensaje</label>
                        <textarea id="compose-body" name="body" class="form-textarea" rows="6" placeholder="Escribe tu mensaje..." required></textarea>
                        <div class="messages-compose-error alert alert-error" hidden></div>
                        <div class="messages-compose-actions">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="icon-send"></i> Enviar</button>
                            <button type="button" class="btn btn-ghost btn-sm" id="compose-save-draft">Guardar borrador</button>
                        </div>
                    </form>
                {elseif $box == 'borradores'}
                    <div class="messages-thread-head"><h2>Borradores</h2></div>
                    <form class="messages-compose" id="draft-editor" hidden>
                        <input type="hidden" name="_token" value="{$csrf|escape:'html'}">
                        <input type="hidden" name="draft_id" value="0">
                        <p class="muted" id="draft-recipient"></p>
                        <textarea name="body" class="form-textarea" rows="6" placeholder="Edita tu borrador..." required></textarea>
                        <div class="messages-compose-error alert alert-error" hidden></div>
                        <div class="messages-compose-actions">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="icon-send"></i> Enviar borrador</button>
                            <button type="button" class="btn btn-ghost btn-sm" id="draft-delete">Eliminar</button>
                        </div>
                    </form>
                    <div class="messages-thread-empty" id="draft-empty">
                        <i class="icon-file-text"></i>
                        <p>Selecciona un borrador para editarlo y enviarlo.</p>
                    </div>
                {elseif $selected}
                    <div class="messages-thread-head">
                        <h2>{if $selected.subject|default:'' == 'system'}Sistema{elseif $selected.other_role|default:'' === 'admin' || $selected.other_role|default:'' === 'mod'}Equipo{else}{$selected.other_username|default:$selected.username|escape:'html'}{/if}</h2>
                    </div>

                    <div class="messages-thread" id="messages-thread" data-conversation="{$selected.conversation_id}" data-me="{$user.id}">
                        {foreach $thread as $m}
                            {$own = $m.user_id == $user.id}
                            <div class="message-bubble {if $own}is-own{/if}" data-message-id="{$m.id}">
                                <div class="message-bubble-meta">
                                    <strong>{if $own}Tú{else}{$m.username|escape:'html'}{/if}</strong>
                                    {if $m.role === 'admin' || $m.role === 'mod'}<span class="messages-tag messages-tag--staff">Staff</span>{/if}
                                    <span class="local-time" data-ts="{$m.created_at}">{$m.created_at|date_format:"%d/%m/%Y %H:%i"}</span>
                                </div>
                                <p>{$m.body|escape:'html'|nl2br nofilter}</p>
                            </div>
                        {/foreach}
                    </div>

                    <form class="messages-compose" id="messages-compose" data-id="{$selected.conversation_id}">
                        <input type="hidden" name="_token" value="{$csrf|escape:'html'}">
                        <textarea name="body" class="form-textarea" rows="3" placeholder="Escribe un mensaje..." required></textarea>
                        <div class="messages-compose-error alert alert-error" hidden></div>
                        <div class="messages-compose-actions">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="icon-send"></i> Enviar</button>
                            <button type="button" class="btn btn-ghost btn-sm" id="compose-save-draft">Guardar borrador</button>
                        </div>
                    </form>
                {else}
                    <div class="messages-thread-empty">
                        <i class="icon-mail"></i>
                        <p>Selecciona una conversación para leer sus mensajes.</p>
                    </div>
                {/if}
            </section>
        </div>
    </div>
</div>
{/block}
