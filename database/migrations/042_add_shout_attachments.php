<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Database\Migrations
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Database\Migration;

/**
 * Adjuntos de un shout: hasta 4 imágenes (subidas o por URL), 1 enlace y
 * 1 video, guardados como JSON [{type, url}] en `attachments`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!$this->columnExists('shouts', 'attachments')) {
            $this->addColumn('shouts', 'attachments', 'TEXT NULL');
        }
    }

    public function down(): void
    {
        if ($this->columnExists('shouts', 'attachments')) {
            $this->dropColumn('shouts', 'attachments');
        }
    }
};
