<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http;

/**
 * HTTP Response abstraction
 */
final class Response
{
    private int $statusCode = 200;
    private array $headers = [];
    private string $body = '';
    private ?View $view = null;

    public function setView(View $view): void
    {
        $this->view = $view;
    }

    public function status(int $code): self
    {
        $this->statusCode = $code;
        return $this;
    }

    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function json(mixed $data, int $options = 0): self
    {
        $this->header('Content-Type', 'application/json');
        $this->body = json_encode($data, $options | JSON_UNESCAPED_UNICODE);
        return $this;
    }

    public function html(string $content, array $data = []): self
    {
        $this->header('Content-Type', 'text/html; charset=UTF-8');

        // If content looks like a template file and view is set, render it
        if ($this->view !== null && !str_contains($content, '<')) {
            $this->body = $this->view->render($content, $data);
        } else {
            $this->body = $content;
        }

        return $this;
    }

    public function text(string $content): self
    {
        $this->header('Content-Type', 'text/plain; charset=UTF-8');
        $this->body = $content;
        return $this;
    }

    public function redirect(string $url, int $status = 302): self
    {
        $this->statusCode = $status;
        $this->header('Location', $url);
        return $this;
    }

    public function withCookie(string $name, string $value, int $expire = 0, string $path = '/', string $domain = '', bool $secure = false, bool $httponly = true): self
    {
        setcookie($name, $value, [
            'expires' => $expire,
            'path' => $path,
            'domain' => $domain,
            'secure' => $secure,
            'httponly' => $httponly,
            'samesite' => 'Lax',
        ]);
        return $this;
    }

    public function send(): void
    {
        // Send status code
        http_response_code($this->statusCode);

        // Send headers
        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }

        // Send body
        echo $this->body;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getBody(): string
    {
        return $this->body;
    }
}
