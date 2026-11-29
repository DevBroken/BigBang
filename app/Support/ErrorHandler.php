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

use App\Http\Response;
use App\Http\View;
use App\Auth\AuthService;

/**
 * Error Handler - Shows detailed errors for admins, simple messages for users
 */
final class ErrorHandler
{
    private View $view;
    private ?Logger $logger;
    private ?AuthService $auth;

    public function __construct(View $view, ?Logger $logger = null, ?AuthService $auth = null)
    {
        $this->view = $view;
        $this->logger = $logger;
        $this->auth = $auth;
    }

    /**
     * Render error page
     */
    public function render(Response $response, int $status, string $message): void
    {
        $this->logger?->error("Error {$status}: {$message}", [
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);

        $isAdmin = $this->auth && $this->auth->isLoggedIn() && $this->auth->user()->role === 'admin';

        if ($isAdmin) {
            $this->renderAdmin($response, $status, $message);
        } else {
            $this->renderUser($response, $status, $message);
        }
    }

    /**
     * Render detailed error page for admins (Whoops-like)
     */
    private function renderAdmin(Response $response, int $status, string $message): void
    {
        $errorFile = null;
        $errorLine = null;
        $errorTrace = [];
        $errorVars = [];
        $codeSnippet = [];

        $exception = $GLOBALS['__last_exception'] ?? null;
        if ($exception) {
            $errorFile = $exception->getFile();
            $errorLine = $exception->getLine();
            $errorTrace = $this->formatTrace($exception->getTrace());
            $errorVars = [
                'Message' => $exception->getMessage(),
                'Code' => $exception->getCode(),
                'File' => $exception->getFile(),
                'Line' => $exception->getLine(),
            ];

            if ($errorFile && file_exists($errorFile)) {
                $codeSnippet = $this->getCodeSnippet($errorFile, $errorLine);
            }
        }

        try {
            $html = $this->view->render('error-admin', [
                'title' => "Error {$status}",
                'error_code' => $status,
                'error_message' => $message,
                'error_file' => $errorFile,
                'error_line' => $errorLine,
                'error_code_snippet' => $codeSnippet,
                'error_trace' => $errorTrace,
                'error_vars' => $errorVars,
                'status' => $status,
            ]);
            $response->status($status)->html($html, []);
        } catch (\Throwable $e) {
            $this->renderFallback($response, $status, $message);
        }
    }

    /**
     * Render simple error page for regular users
     */
    private function renderUser(Response $response, int $status, string $message): void
    {
        try {
            $html = $this->view->render('error', [
                'title' => 'Error',
                'error_code' => $status,
                'error_message' => $message,
                'error_details' => null,
                'status' => $status,
            ]);
            $response->status($status)->html($html, []);
        } catch (\Throwable $e) {
            $this->renderFallback($response, $status, $message);
        }
    }

    private function renderFallback(Response $response, int $status, string $message): void
    {
        $fallback = '<!DOCTYPE html><html><head><title>Error ' . $status . '</title></head><body>';
        $fallback .= '<h1>Error ' . $status . '</h1>';
        $fallback .= '<p>' . htmlspecialchars($message) . '</p>';
        $fallback .= '</body></html>';
        $response->status($status)->html($fallback, []);
    }

    /**
     * Get error data as JSON for API responses
     */
    public function toArray(int $status, string $message): array
    {
        return [
            'error' => true,
            'message' => $message,
            'status' => $status,
        ];
    }

    private function formatTrace(array $trace): array
    {
        $result = [];
        foreach ($trace as $frame) {
            $result[] = [
                'file' => $frame['file'] ?? null,
                'line' => $frame['line'] ?? null,
                'function' => ($frame['class'] ?? '') . ($frame['type'] ?? '') . ($frame['function'] ?? ''),
            ];
        }
        return $result;
    }

    private function getCodeSnippet(string $file, int $line, int $context = 5): array
    {
        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) {
            return [];
        }

        $start = max(0, $line - $context - 1);
        $end = min(count($lines) - 1, $line + $context - 1);
        $snippet = [];

        for ($i = $start; $i <= $end; $i++) {
            $snippet[$i + 1] = $lines[$i];
        }

        return $snippet;
    }
}
