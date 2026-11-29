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
 * Cada foto recuerda el backend con el que se subió, para que cambiar el
 * ajuste global no rompa las imágenes existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!$this->columnExists('photos', 'storage')) {
            $this->addColumn('photos', 'storage', "VARCHAR(20) NOT NULL DEFAULT 'local'");
        }
        if (!$this->columnExists('photos', 'storage_meta')) {
            $this->addColumn('photos', 'storage_meta', 'TEXT NULL');
        }
    }

    public function down(): void
    {
        if ($this->columnExists('photos', 'storage_meta')) {
            $this->dropColumn('photos', 'storage_meta');
        }
        if ($this->columnExists('photos', 'storage')) {
            $this->dropColumn('photos', 'storage');
        }
    }
};
