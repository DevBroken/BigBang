<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Config
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

return [
    'oauth' => [
        'google' => [
            'client_id' => $_ENV['GOOGLE_CLIENT_ID'] ?? '',
            'client_secret' => $_ENV['GOOGLE_CLIENT_SECRET'] ?? '',
            'redirect_uri' => $_ENV['GOOGLE_REDIRECT_URI'] ?? '',
        ],
        'facebook' => [
            'client_id' => $_ENV['FACEBOOK_CLIENT_ID'] ?? '',
            'client_secret' => $_ENV['FACEBOOK_CLIENT_SECRET'] ?? '',
            'redirect_uri' => $_ENV['FACEBOOK_REDIRECT_URI'] ?? '',
        ],
        'github' => [
            'client_id' => $_ENV['GITHUB_CLIENT_ID'] ?? '',
            'client_secret' => $_ENV['GITHUB_CLIENT_SECRET'] ?? '',
            'redirect_uri' => $_ENV['GITHUB_REDIRECT_URI'] ?? '',
        ],
        'twitter' => [
            'client_id' => $_ENV['TWITTER_CLIENT_ID'] ?? '',
            'client_secret' => $_ENV['TWITTER_CLIENT_SECRET'] ?? '',
            'redirect_uri' => $_ENV['TWITTER_REDIRECT_URI'] ?? '',
        ],
    ],
    'storage' => [
        'driver' => $_ENV['STORAGE_DRIVER'] ?? 'local',
        'cloudinary' => [
            'cloud_name' => $_ENV['CLOUDINARY_CLOUD_NAME'] ?? '',
            'api_key' => $_ENV['CLOUDINARY_API_KEY'] ?? '',
            'api_secret' => $_ENV['CLOUDINARY_API_SECRET'] ?? '',
        ],
        's3' => [
            'key' => $_ENV['AWS_ACCESS_KEY_ID'] ?? '',
            'secret' => $_ENV['AWS_SECRET_ACCESS_KEY'] ?? '',
            'region' => $_ENV['AWS_DEFAULT_REGION'] ?? 'us-east-1',
            'bucket' => $_ENV['AWS_BUCKET'] ?? '',
        ],
    ],
    'captcha' => [
        'driver' => $_ENV['CAPTCHA_DRIVER'] ?? '',
        'site_key' => $_ENV['CAPTCHA_SITE_KEY'] ?? '',
        'secret_key' => $_ENV['CAPTCHA_SECRET_KEY'] ?? '',
    ],
];
