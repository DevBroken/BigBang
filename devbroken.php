<?php

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

declare(strict_types=1);

if (ob_get_level() === 0) {
	header('Content-Type: text/html; charset=utf-8');
	header('X-Robots-Tag: noindex, nofollow');
	header('X-Content-Type-Options: nosniff');
	header('Referrer-Policy: no-referrer');
}

/**
 * Parsea la ficha técnica en Markdown (technical.md):
 *
 *   # Titulo del proyecto
 *   > Slogan
 *
 *   ## Seccion
 *   - **Clave:** valor
 *
 * El H1 y el blockquote van aparte (titulo y slogan del proyecto).
 * Un parrafo suelto dentro de una seccion se guarda como "_intro".
 * Un item de lista sin "**Clave:**" se suma a la intro.
 *
 * @return array<string, array<string,string>>
 */
function parseDevBroken(string $path): array {
	$sections = [];
	$current  = null;

	$lines = file($path, FILE_IGNORE_NEW_LINES);
	if ($lines === false) return $sections;

	foreach ($lines as $raw) {
		$line = rtrim($raw);
		if (trim($line) === '') continue;

		// Titulo del documento
		if (preg_match('/^# (.+)$/', $line, $m) === 1) {
			$sections['_title'] = trim($m[1]);
			continue;
		}

		// Slogan (blockquote)
		if (preg_match('/^> ?(.+)$/', $line, $m) === 1) {
			$sections['_slogan'] = trim($m[1]);
			continue;
		}

		// Seccion (H2)
		if (preg_match('/^## (.+)$/', $line, $m) === 1) {
			$current = trim($m[1]);
			$sections[$current] = [];
			continue;
		}

		if ($current === null) continue;

		// Item de lista con clave en negrita
		if (preg_match('/^[-*] \*\*(.+?):\*\*\s*(.*)$/', $line, $m) === 1) {
			$sections[$current][$m[1]] = trim($m[2]);
			continue;
		}

		// Item de lista suelto o parrafo: se acumula en la intro
		$fragment = preg_replace('/^[-*] /', '', $line);
		$sections[$current]['_intro'] = trim(($sections[$current]['_intro'] ?? '') . ' ' . $fragment);
	}
	return $sections;
}

/** Convierte URLs y emails sueltos dentro de un valor en enlaces. */
function linkify(string $value): string {
	$escaped = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
	if (preg_match('#^https?://#i', $value)) {
		return "<a href=\"{$escaped}\" target=\"_blank\" rel=\"noopener noreferrer\">{$escaped}</a>";
	}
	if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
		return "<a href=\"mailto:{$escaped}\">{$escaped}</a>";
	}
	return $escaped;
}

$dataFile = __DIR__ . '/technical.md';
$parsed = is_readable($dataFile) ? parseDevBroken($dataFile) : [];

$docTitle  = $parsed['_title']  ?? '';
$docSlogan = $parsed['_slogan'] ?? '';
unset($parsed['_title'], $parsed['_slogan']);
$sections = $parsed;

$brand   = $sections['DevBroken'] ?? [];
$project = $sections['Proyecto'] ?? [];
$author  = $sections['Autor'] ?? [];
$status  = $project['Estado'] ?? 'Desconocido';

// Secciones que ya se muestran en el hero: no repetirlas en la grilla.
$hiddenFromGrid = ['DevBroken', 'Proyecto', 'Autor'];

// Lineas de metadatos del hero (clave => prefijo)
$metaMain  = [];
foreach (['Tipo' => '', 'Versión' => 'v', 'Licencia' => ''] as $key => $prefix) {
	if (!empty($project[$key])) $metaMain[] = htmlspecialchars($prefix . $project[$key]);
}
$metaDates = [];
foreach (['Creado' => 'desde ', 'Actualizado' => 'act. '] as $key => $prefix) {
	if (!empty($project[$key])) $metaDates[] = htmlspecialchars($prefix . $project[$key]);
}
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= htmlspecialchars($brand['Nombre'] ?? 'DevBroken') ?> · <?= htmlspecialchars($project['Nombre'] ?? $docTitle ?: 'Ficha técnica') ?></title>
<link rel="stylesheet" href="./assets/css/fonts.css">
<link rel="stylesheet" href="./assets/css/lucide.css">
<style>
:root {
	--bg: #0D0D0F;
	--text: #ECECEE;
	--text-2: #A3A3AB;
	--text-3: #6F6F77;
	--line: #232329;
	--ok: #3FB950;
	--font: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
	--mono: 'JetBrains Mono', 'SF Mono', Consolas, monospace;
}

[data-theme="light"] {
	--bg: #FAFAF8;
	--text: #1C1C1F;
	--text-2: #5C5C64;
	--text-3: #8D8D95;
	--line: #E4E4DF;
	--ok: #1F8B3B;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

html {
	font-size: 16px;
	-webkit-font-smoothing: antialiased;
	-moz-osx-font-smoothing: grayscale;
}

body {
	font-family: var(--font);
	background: var(--bg);
	color: var(--text);
	line-height: 1.6;
	min-height: 100dvh;
}

a {
	color: var(--text);
	text-decoration: underline;
	text-decoration-color: var(--text-3);
	text-underline-offset: 3px;
}
a:hover { text-decoration-color: var(--text); }

:focus-visible {
	outline: 2px solid var(--text-3);
	outline-offset: 2px;
}

.page {
	max-width: 640px;
	margin: 0 auto;
	padding: 32px 24px 64px;
}

.topbar {
	display: flex;
	justify-content: flex-end;
	margin-bottom: 64px;
}

.theme-toggle {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	padding: 4px;
	background: none;
	border: none;
	color: var(--text-3);
	font-family: var(--font);
	font-size: 0.8125rem;
	cursor: pointer;
}
.theme-toggle:hover { color: var(--text); }
.theme-toggle i { font-size: 14px; }

/* Cabecera */
.brand-row {
	display: flex;
	justify-content: space-between;
	align-items: center;
	gap: 16px;
}
.brand {
	display: inline-flex;
	align-items: center;
	gap: 10px;
}
.brand-logo {
	width: 20px;
	height: 20px;
	display: block;
}
.brand-name {
	font-size: 0.8125rem;
	color: var(--text-2);
}
.status {
	display: inline-flex;
	align-items: center;
	gap: 8px;
	font-size: 0.8125rem;
	color: var(--text-2);
}
.status-dot {
	width: 7px;
	height: 7px;
	border-radius: 50%;
	background: var(--ok);
}

.project-title {
	margin: 40px 0 4px;
	font-size: clamp(1.75rem, 4vw, 2.25rem);
	font-weight: 500;
	line-height: 1.2;
	letter-spacing: -0.02em;
}
.project-slogan {
	margin: 0 0 16px;
	font-size: 1rem;
	color: var(--text-2);
}
.project-meta {
	font-size: 0.8125rem;
	color: var(--text-3);
}
.project-meta + .project-meta { margin-top: 2px; }

/* Autor */
.author {
	margin-top: 40px;
	padding-top: 24px;
	border-top: 1px solid var(--line);
}
.author-label {
	display: block;
	font-size: 0.75rem;
	color: var(--text-3);
	margin-bottom: 6px;
}
.author-line {
	font-size: 0.875rem;
	color: var(--text-2);
}
.author-line .sep {
	margin: 0 8px;
	color: var(--text-3);
}

/* Secciones */
.spec {
	margin-top: 40px;
	padding-top: 24px;
	border-top: 1px solid var(--line);
}
.spec-name {
	margin: 0 0 12px;
	font-size: 0.9375rem;
	font-weight: 600;
}
.spec-desc {
	margin: 0 0 16px;
	font-size: 0.875rem;
	color: var(--text-2);
	max-width: 60ch;
}
.spec-list { margin: 0; }
.spec-row {
	display: grid;
	grid-template-columns: 180px 1fr;
	gap: 16px;
	padding: 5px 0;
}
.spec-row dt {
	font-size: 0.8125rem;
	color: var(--text-3);
}
.spec-row dd {
	margin: 0;
	font-size: 0.875rem;
	color: var(--text);
	word-break: break-word;
}

/* Pie */
.footer {
	margin-top: 64px;
	padding-top: 24px;
	border-top: 1px solid var(--line);
	display: flex;
	justify-content: space-between;
	align-items: baseline;
	flex-wrap: wrap;
	gap: 8px;
	font-size: 0.75rem;
	color: var(--text-3);
}
code {
	font-family: var(--mono);
	font-size: 0.6875rem;
	color: var(--text-2);
}

.empty-state {
	padding: 80px 0;
	text-align: center;
	color: var(--text-3);
	font-size: 0.875rem;
}
.empty-state code {
	color: var(--text-2);
}

.visually-hidden {
	position: absolute;
	width: 1px;
	height: 1px;
	padding: 0;
	margin: -1px;
	overflow: hidden;
	clip: rect(0, 0, 0, 0);
	white-space: nowrap;
	border: 0;
}

@media (max-width: 520px) {
	.spec-row {
		grid-template-columns: 1fr;
		gap: 2px;
	}
}
</style>
</head>
<body>

<div class="page">

	<div class="topbar">
		<button class="theme-toggle" id="themeBtn" type="button" aria-label="Cambiar tema">
			<i id="themeIcon" class="icon-moon"></i>
			<span id="themeLabel">Oscuro</span>
		</button>
	</div>

	<?php if (empty($sections)): ?>
		<div class="empty-state">
			No se pudo leer el archivo <code>technical.md</code> en <code><?= htmlspecialchars($dataFile) ?></code>.
		</div>
	<?php else: ?>

		<header class="hero">
			<div class="brand-row">
				<div class="brand">
					<img class="brand-logo" src="./assets/images/brand/Logo-64.webp" alt="" width="20" height="20">
					<span class="brand-name"><?= htmlspecialchars($brand['Nombre'] ?? '') ?></span>
				</div>
				<span class="status" role="status">
					<span class="status-dot" aria-hidden="true"></span>
					<?= htmlspecialchars($status) ?>
				</span>
			</div>

			<h1 class="project-title"><?= htmlspecialchars($project['Nombre'] ?? $docTitle) ?></h1>

			<?php if ($docSlogan !== ''): ?>
				<p class="project-slogan">"<?= htmlspecialchars($docSlogan) ?>"</p>
			<?php endif; ?>

			<?php if (!empty($metaMain)): ?>
				<p class="project-meta"><?= implode(' · ', $metaMain) ?></p>
			<?php endif; ?>
			<?php if (!empty($metaDates)): ?>
				<p class="project-meta"><?= implode(' · ', $metaDates) ?></p>
			<?php endif; ?>
		</header>

		<?php if (!empty($author)): ?>
		<div class="author">
			<span class="author-label">Autor</span>
			<p class="author-line">
				<?php $first = true; foreach ($author as $k => $v): ?>
					<?php if (!$first): ?><span class="sep">·</span><?php endif; ?>
					<?= linkify($v) ?>
				<?php $first = false; endforeach; ?>
			</p>
		</div>
		<?php endif; ?>

		<?php foreach ($sections as $secName => $fields): ?>
			<?php if (in_array($secName, $hiddenFromGrid, true) || !is_array($fields) || empty($fields)) continue; ?>
			<section class="spec">
				<h2 class="spec-name"><?= htmlspecialchars($secName) ?></h2>
				<?php if (!empty($fields['_intro'])): ?>
					<p class="spec-desc"><?= htmlspecialchars($fields['_intro']) ?></p>
				<?php endif; ?>
				<dl class="spec-list">
					<?php foreach ($fields as $k => $v): ?>
						<?php if ($k === '_intro') continue; ?>
						<div class="spec-row">
							<dt><?= htmlspecialchars($k) ?></dt>
							<dd><?= linkify($v) ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			</section>
		<?php endforeach; ?>

		<footer class="footer">
			<span>
				© <?= date('Y') ?> <?= htmlspecialchars($brand['Nombre'] ?? '') ?>
			</span>
			<span>
				Ficha técnica: <code>technical.md</code> · Página: <code>/devbroken</code>
			</span>
		</footer>

	<?php endif; ?>
</div>

<script>
(function(){
	"use strict";
	var root = document.documentElement;
	var btn = document.getElementById('themeBtn');
	var icon = document.getElementById('themeIcon');
	var label = document.getElementById('themeLabel');
	function apply(theme) {
		root.setAttribute('data-theme', theme);
		if (icon) {
			icon.className = theme === 'dark' ? 'icon-moon' : 'icon-sun';
		}
		if (label) {
			label.textContent = theme === 'dark' ? 'Oscuro' : 'Claro';
		}
	}
	var saved = null;
	try { saved = localStorage.getItem('devbroken-theme'); } catch (e) {}
	apply(saved === 'light' ? 'light' : 'dark');
	btn.addEventListener('click', function() {
		var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
		apply(next);
		try { localStorage.setItem('devbroken-theme', next); } catch (e) {}
	});
})();
</script>
</body>
</html>
