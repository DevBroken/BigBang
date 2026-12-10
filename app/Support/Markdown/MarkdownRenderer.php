<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support\Markdown
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support\Markdown;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\MarkdownConverterInterface;

/**
 * Renderiza Markdown a HTML de forma segura.
 *
 * La sanitización está integrada en el parser:
 * - allow_unsafe_html => false: escapa etiquetas HTML crudas (<script> incluido)
 * - allow_unsafe_links => false: bloquea javascript:/data: en enlaces
 *
 * El HTML resultante es seguro para imprimir en Smarty con `nofilter`.
 */
final class MarkdownRenderer
{
    private MarkdownConverterInterface $converter;

    public function __construct()
    {
        $environment = new Environment([
            'allow_unsafe_links' => false,
            'html_input' => 'escape',
        ]);

        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->addExtension(new StrikethroughExtension());
        $environment->addExtension(new TableExtension());

        // Ojo: CommonMarkConverter ignora la config del Environment.
        // MarkdownConverter la respeta (html_input=escape, unsafe links off).
        $this->converter = new MarkdownConverter($environment);
    }

    public function render(string $markdown): string
    {
        return $this->converter->convert($markdown)->getContent();
    }
}
