<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Admin
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Admin;

use App\Auth\AuthService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\ReportRepository;
use App\Support\Csrf;

/**
 * Bandeja de denuncias del panel (permiso admin.reports).
 */
final class ReportController extends BaseController
{
    private ReportRepository $reports;
    private Csrf $csrf;

    public function __construct(AuthService $auth, ReportRepository $reports, Csrf $csrf)
    {
        parent::__construct($auth);
        $this->reports = $reports;
        $this->csrf = $csrf;
    }

    public function index(Request $request, Response $response): void
    {
        $status = (string) $request->input('status', 'pending');
        if ($status !== 'all' && !in_array($status, ReportRepository::STATUSES, true)) {
            $status = 'pending';
        }

        $this->render($response, 'admin_reports/index', [
            'title' => 'Denuncias',
            'currentPage' => 'admin/reports',
            'reports' => $this->reports->latest($status === 'all' ? null : $status),
            'status' => $status,
            'pendingCount' => $this->reports->countByStatus('pending'),
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function updateStatus(Request $request, Response $response): void
    {
        $id = (int) $request->param('id', 0);
        $status = (string) $request->input('status', '');

        if (!$this->csrf->validate((string) $request->input('_token', '')) || $id <= 0
            || !in_array($status, ReportRepository::STATUSES, true)) {
            $response->redirect('/admin/reports?status=all');
            return;
        }

        $this->reports->updateStatus($id, $status, (int) $this->auth->userId());
        $response->redirect('/admin/reports?status=' . $status);
    }
}
