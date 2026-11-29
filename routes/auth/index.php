<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Routes\Auth
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Middleware\Guest;

/**
 * Auth routes (login, register, logout, password recovery)
 *
 * @var \App\Core\Router $router
 * @var \DI\Container $container
 */

$guestMiddleware = $container->get(Guest::class);

// Register
$router->get('/register', [RegisterController::class, 'showForm']);
$router->middleware('GET', '/register', $guestMiddleware);
$router->post('/register', [RegisterController::class, 'register']);
$router->middleware('POST', '/register', $guestMiddleware);

// Register AJAX validation
$router->post('/api/check-username', [RegisterController::class, 'checkUsername']);
$router->post('/api/check-email', [RegisterController::class, 'checkEmail']);

// Login
$router->get('/login', [LoginController::class, 'showForm']);
$router->middleware('GET', '/login', $guestMiddleware);
$router->post('/login', [LoginController::class, 'login']);
$router->middleware('POST', '/login', $guestMiddleware);

// 2FA verification
$router->get('/login/2fa', [LoginController::class, 'show2FA']);
$router->middleware('GET', '/login/2fa', $guestMiddleware);
$router->post('/login/2fa', [LoginController::class, 'verify2FA']);
$router->middleware('POST', '/login/2fa', $guestMiddleware);

// Logout
$router->post('/logout', [LoginController::class, 'logout']);

// Password recovery
$router->get('/forgot-password', [ForgotPasswordController::class, 'showForm']);
$router->middleware('GET', '/forgot-password', $guestMiddleware);
$router->post('/forgot-password', [ForgotPasswordController::class, 'sendResetLink']);
$router->middleware('POST', '/forgot-password', $guestMiddleware);

$router->get('/reset-password', [ForgotPasswordController::class, 'showResetForm']);
$router->middleware('GET', '/reset-password', $guestMiddleware);
$router->post('/reset-password', [ForgotPasswordController::class, 'resetPassword']);
$router->middleware('POST', '/reset-password', $guestMiddleware);
