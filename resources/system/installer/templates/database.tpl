{extends file="layout.tpl"}

{block name=content}
<div class="info-box">
    <div class="info-box-title">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
            <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
            <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
        </svg>
        Configuración de Base de Datos
    </div>
    <p style="font-size: 0.9rem; color: #0369a1;">La base de datos debe existir previamente. El instalador creará las tablas necesarias.</p>
</div>

<div class="form-group">
    <label class="form-label">Tipo de Base de Datos <span class="required">*</span></label>
    <select name="db_driver" class="form-select" onchange="togglePort(this.value)">
        <option value="mysql" {if ($old.db_driver|default:'mysql') == 'mysql'}selected{/if}>MySQL / MariaDB</option>
        <option value="pgsql" {if ($old.db_driver|default:'') == 'pgsql'}selected{/if}>PostgreSQL</option>
    </select>
</div>

<div class="form-row">
    <div class="form-group">
        <label class="form-label">Host <span class="required">*</span></label>
        <input type="text" name="db_host" class="form-input" value="{$old.db_host|default:'localhost'}" required placeholder="localhost">
    </div>
    <div class="form-group">
        <label class="form-label">Puerto <span class="required">*</span></label>
        <input type="number" name="db_port" id="db_port" class="form-input" value="{$old.db_port|default:3306}" required min="1" max="65535">
    </div>
</div>

<div class="form-group">
    <label class="form-label">Nombre de la Base de Datos <span class="required">*</span></label>
    <input type="text" name="db_name" class="form-input" value="{$old.db_name|default:''}" required placeholder="bigbang">
    <p class="form-help">La base de datos debe existir previamente</p>
</div>

<div class="form-row">
    <div class="form-group">
        <label class="form-label">Usuario <span class="required">*</span></label>
        <input type="text" name="db_user" class="form-input" value="{$old.db_user|default:'root'}" required placeholder="root">
    </div>
    <div class="form-group">
        <label class="form-label">Contraseña</label>
        <input type="password" name="db_pass" class="form-input" value="{$old.db_pass|default:''}" placeholder="Dejar vacío si no tiene">
    </div>
</div>

<div class="form-group">
    <label class="form-label">Prefijo de Tablas <span class="required">*</span></label>
    <input type="text" name="db_prefix" class="form-input" value="{$old.db_prefix|default:'bb_'}" required placeholder="bb_" pattern="[a-zA-Z0-9_]+">
    <p class="form-help">Solo letras, números y guión bajo. Ej: bb_, bbg_, miweb_</p>
</div>

<script>
function togglePort(driver) {
    const portInput = document.getElementById('db_port');
    if (driver === 'pgsql') portInput.value = '5432';
    else portInput.value = '3306';
}
</script>
{/block}