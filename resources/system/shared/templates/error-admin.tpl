{extends file="layout/layout-main.tpl"}

{block name=head}
<style>
    .whoops-error { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, monospace; max-width: 900px; margin: 40px auto; padding: 0 20px; }
    .whoops-header { background: #1a1a2e; color: #fff; padding: 24px 30px; border-radius: 8px 8px 0 0; }
    .whoops-header h1 { margin: 0; font-size: 24px; font-weight: 600; }
    .whoops-header .status { color: #ff6b6b; font-size: 48px; font-weight: 700; margin: 10px 0; }
    .whoops-header .message { color: #eee; font-size: 16px; margin-top: 8px; }
    .whoops-body { background: #16213e; color: #e0e0e0; padding: 24px 30px; border-radius: 0 0 8px 8px; }
    .whoops-section { margin-bottom: 24px; }
    .whoops-section h2 { color: #ff6b6b; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px; border-bottom: 1px solid #2a2a4a; padding-bottom: 8px; }
    .whoops-file { background: #0f0f23; padding: 16px; border-radius: 6px; font-family: monospace; font-size: 13px; line-height: 1.6; overflow-x: auto; }
    .whoops-file .line { color: #666; }
    .whoops-file .line-highlight { background: #ff6b6b22; color: #ff6b6b; display: block; margin: 0 -16px; padding: 0 16px; }
    .whoops-trace { background: #0f0f23; padding: 16px; border-radius: 6px; font-family: monospace; font-size: 12px; line-height: 1.8; }
    .whoops-trace .trace-item { border-bottom: 1px solid #1a1a3e; padding: 8px 0; }
    .whoops-trace .trace-item:last-child { border-bottom: none; }
    .whoops-trace .trace-file { color: #7ec8e3; }
    .whoops-trace .trace-line { color: #ff6b6b; }
    .whoops-trace .trace-function { color: #98c379; }
    .whoops-vars { background: #0f0f23; padding: 16px; border-radius: 6px; font-family: monospace; font-size: 12px; }
    .whoops-vars table { width: 100%; border-collapse: collapse; }
    .whoops-vars td { padding: 6px 12px; border-bottom: 1px solid #1a1a3e; }
    .whoops-vars td:first-child { color: #e06c75; width: 200px; }
    .whoops-vars td:last-child { color: #98c379; word-break: break-all; }
    .whoops-actions { margin-top: 24px; display: flex; gap: 12px; }
    .whoops-actions a { background: #ff6b6b; color: #fff; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-size: 14px; }
    .whoops-actions a:hover { background: #ff5252; }
    .whoops-actions .btn-secondary { background: #2a2a4a; }
    .whoops-actions .btn-secondary:hover { background: #3a3a5a; }
</style>
{/block}

{block name=content}
<div class="whoops-error">
    <div class="whoops-header">
        <h1>Whoops!</h1>
        <div class="status">{$error_code}</div>
        <div class="message">{$error_message}</div>
    </div>
    <div class="whoops-body">
        {if isset($error_file)}
        <div class="whoops-section">
            <h2>Ubicacion del error</h2>
            <div class="whoops-file">
                {$error_file}:<span class="line-highlight">{$error_line}</span>
            </div>
        </div>
        {/if}

        {if isset($error_code_snippet) && !empty($error_code_snippet)}
        <div class="whoops-section">
            <h2>Codigo</h2>
            <div class="whoops-file">
                {foreach $error_code_snippet as $num => $codeLine}
                    {if $num == $error_line}
                        <span class="line-highlight"><span class="line">{$num}:</span> {$codeLine}</span>
                    {else}
                        <span class="line">{$num}:</span> {$codeLine}
                    {/if}
                {/foreach}
            </div>
        </div>
        {/if}

        {if isset($error_trace) && !empty($error_trace)}
        <div class="whoops-section">
            <h2>Stack Trace</h2>
            <div class="whoops-trace">
                {foreach $error_trace as $i => $frame}
                <div class="trace-item">
                    <span class="trace-function">{$frame.function}</span>
                    {if isset($frame.file)}
                        en <span class="trace-file">{$frame.file}</span>:<span class="trace-line">{$frame.line}</span>
                    {/if}
                </div>
                {/foreach}
            </div>
        </div>
        {/if}

        {if isset($error_vars) && !empty($error_vars)}
        <div class="whoops-section">
            <h2>Variables</h2>
            <div class="whoops-vars">
                <table>
                    {foreach $error_vars as $key => $value}
                    <tr>
                        <td>{$key}</td>
                        <td>{$value|print_r}</td>
                    </tr>
                    {/foreach}
                </table>
            </div>
        </div>
        {/if}

        <div class="whoops-actions">
            <a href="/">Volver al Inicio</a>
            <a href="javascript:history.back()" class="btn-secondary">Volver Atras</a>
        </div>
    </div>
</div>
{/block}
