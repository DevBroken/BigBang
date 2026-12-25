<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Smarty
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Smarty;

use App\Smarty\Handler\AssetsHandler;
use App\Smarty\Handler\ComponentsHandler;
use App\Smarty\Handler\DoActionHandler;
use App\Smarty\Handler\PreloadHandler;
use App\Smarty\Handler\ScriptsHandler;
use App\Smarty\Handler\StylesHandler;
use App\Support\Html;
use App\Support\HumanDate;
use Smarty\Extension\Base;

class BigBangExtension extends Base
{
    public function getFunctionHandler(string $functionName): ?\Smarty\FunctionHandler\FunctionHandlerInterface
    {
        return match ($functionName) {
            'scripts' => new ScriptsHandler(),
            'styles' => new StylesHandler(),
            'preload' => new PreloadHandler(),
            'do_action' => new DoActionHandler(),
            'components' => new ComponentsHandler(),
            'assets' => new AssetsHandler(),
            default => null,
        };
    }

    public function getModifierCallback(string $modifierName): ?callable
    {
        return match ($modifierName) {
            'trim' => static fn (string $string, string $charlist = " \t\n\r\0\x0B"): string => trim($string, $charlist),
            'abbr' => static function (int|float $number, int $precision = 1): string {
                if ($number < 1000) {
                    return (string) $number;
                }

                $units = ['', 'K', 'M', 'B', 'T'];
                $pow = floor(log($number) / log(1000));
                $pow = min($pow, count($units) - 1);

                $abbreviated = $number / pow(1000, $pow);

                return number_format($abbreviated, $precision) . $units[$pow];
            },
            'absolute_url' => static fn (string $path): string => Html::absolute($path),
            'humandate' => static fn (mixed $value): string => HumanDate::format($value),
            'markdown' => static function (string $markdown): string {
                static $renderer = null;
                $renderer ??= new \App\Support\Markdown\MarkdownRenderer();

                return $renderer->render($markdown);
            },
            'base64_encode' => static fn (string $string): string => base64_encode($string),
            'print_r' => static function (mixed $value): string {
                if (is_array($value) || is_object($value)) {
                    return print_r($value, true);
                }
                return (string) $value;
            },
            default => null,
        };
    }
}
