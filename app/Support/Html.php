<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support;

/**
 * HTML Helper - URL generation and Asset loading with fallback
 */
final class Html
{
    private string $baseUrl;
    private string $themeAssetsPath;
    private string $systemAssetsPath;
    private string $activeTheme;

    public function __construct()
    {
        $this->baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        $this->themeAssetsPath = BASE_PATH . '/extends/themes';
        $this->systemAssetsPath = BASE_PATH . '/assets';
        $this->activeTheme = $_ENV['ACTIVE_THEME'] ?? 'default';
    }

    public function url(string $path = '/'): string
    {
        $path = '/' . ltrim($path, '/');
        return ($this->baseUrl ?: '') . $path;
    }

    public function asset(string $path): string
    {
        $path = ltrim($path, '/');

        $themePath = $this->themeAssetsPath . '/' . $this->activeTheme . '/assets/' . $path;
        if (file_exists($themePath)) {
            return $this->url('/' . $this->activeTheme . '/' . $path);
        }

        $systemPath = $this->systemAssetsPath . '/' . $path;
        if (file_exists($systemPath)) {
            return $this->url('/assets/' . $path);
        }

        return $this->url('/' . $path);
    }

    public function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function eAttr(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function raw(string $value): string
    {
        return $value;
    }

    public function link(string $url, string $text, array $attrs = []): string
    {
        $attrStr = '';
        foreach ($attrs as $key => $val) {
            $attrStr .= ' ' . $key . '="' . $this->eAttr($val) . '"';
        }
        return '<a href="' . $this->eAttr($this->url($url)) . '"' . $attrStr . '>' . $this->e($text) . '</a>';
    }

    public function activeTheme(): string
    {
        return $this->activeTheme;
    }
}
