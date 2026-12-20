<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Message
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Message;

use App\Auth\AuthService;
use App\Domain\Services\NotificationService;
use App\Http\BaseController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\MemberRepository;
use App\Repository\MessageRepository;
use App\Repository\ProfileActionRepository;
use App\Support\Csrf;
use App\Support\MessageThrottle;

/**
 * Bandeja de mensajes privados.
 */
final class MessageController extends BaseController
{
    public function __construct(
        AuthService $auth,
        private readonly MessageRepository $messages,
        private readonly ProfileActionRepository $actions,
        private readonly NotificationService $notifications,
        private readonly Csrf $csrf,
        private readonly MemberRepository $members,
        private readonly MessageThrottle $throttle
    ) {
        parent::__construct($auth);
    }

    public function index(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->redirect('/login');
            return;
        }

        $userId = (int) $this->auth->userId();
        $box = (string) $request->input('box', 'recibidos');
        if (!in_array($box, ['recibidos', 'enviados', 'avisos', 'borradores', 'redactar'], true)) {
            $box = 'recibidos';
        }

        $conversations = array_map(static function (array $c): array {
            $c['avatar_url'] = \App\Domain\Entities\Member::avatarUrl($c['other_avatar'] ?? null, 64);
            $c['avatar_fallback'] = \App\Domain\Entities\Member::avatarFallback($c['other_avatar'] ?? null, 64);
            return $c;
        }, $this->messages->getConversations($userId));

        if ($box === 'recibidos') {
            $conversations = array_values(array_filter(
                $conversations,
                static fn (array $c): bool => (int) ($c['incoming_count'] ?? 0) > 0
            ));
        } elseif ($box === 'enviados') {
            $conversations = array_values(array_filter(
                $conversations,
                static fn (array $c): bool => (int) ($c['outgoing_count'] ?? 0) > 0
            ));
        } elseif ($box === 'avisos') {
            $conversations = array_values(array_filter(
                $conversations,
                static fn (array $c): bool => ($c['subject'] ?? '') === 'system'
            ));
        }

        $drafts = $box === 'borradores' ? $this->messages->getDrafts($userId) : [];
        $selectedId = (int) $request->param('id', 0);
        if ($selectedId === 0) {
            $selectedId = (int) $request->input('c', 0);
        }
        if ($selectedId === 0 && $conversations !== []) {
            $selectedId = (int) $conversations[0]['conversation_id'];
        }

        $thread = [];
        $selected = null;
        if ($selectedId > 0 && $this->messages->isParticipant($selectedId, $userId)) {
            $this->messages->markConversationRead($selectedId, $userId);
            $thread = $this->messages->getMessages($selectedId, $userId);
            foreach ($conversations as $c) {
                if ((int) $c['conversation_id'] === $selectedId) {
                    $selected = $c;
                    break;
                }
            }
            $selected = $selected ?? $this->messages->getOtherParticipant($selectedId, $userId);
        }

        $this->render($response, 'messages/index', [
            'title' => 'Mensajes',
            'currentPage' => 'mensajes',
            'box' => $box,
            'conversations' => $conversations,
            'drafts' => $drafts,
            'thread' => $thread,
            'selected' => $selected,
            'csrf' => $this->csrf->generate(),
        ]);
    }

    public function send(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['success' => false, 'error' => 'Debes iniciar sesión'], 401);
            return;
        }
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $response->json(['success' => false, 'error' => 'Token CSRF inválido'], 403);
            return;
        }

        $conversationId = (int) $request->param('id', 0);
        $userId = (int) $this->auth->userId();
        if (!$this->messages->isParticipant($conversationId, $userId)) {
            $response->json(['success' => false, 'error' => 'Conversación no encontrada'], 404);
            return;
        }

        $other = $this->messages->getOtherParticipant($conversationId, $userId);
        if ($other === null || !$this->actions->canMessage($userId, $other['id'])) {
            $response->json(['success' => false, 'error' => 'Este usuario no acepta mensajes nuevos'], 403);
            return;
        }
        $throttle = $this->throttle->allow($userId, $this->auth->clientIp());
        if (!$throttle['ok']) {
            $response->json(['success' => false, 'error' => $throttle['error']], 429);
            return;
        }

        $body = trim((string) $request->input('body', ''));
        if ($body === '' || mb_strlen($body) > 2000) {
            $response->json(['success' => false, 'error' => 'El mensaje debe tener entre 1 y 2000 caracteres'], 400);
            return;
        }

        $this->actions->sendMessage($conversationId, $userId, $body);

        $this->notifications->notify(
            $other['id'],
            $userId,
            'message_received',
            'message',
            $conversationId,
            ['username' => $this->auth->user()->username, 'conversation_id' => $conversationId]
        );

        $response->json(['success' => true]);
    }

    public function markRead(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['success' => false], 401);
            return;
        }
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $response->json(['success' => false], 403);
            return;
        }

        $id = (int) $request->param('id', 0);
        if ($id > 0 && $this->messages->isParticipant($id, (int) $this->auth->userId())) {
            $this->messages->markConversationRead($id, (int) $this->auth->userId());
        }

        $response->json(['success' => true]);
    }

    public function markAllRead(Request $request, Response $response): void
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['success' => false], 401);
            return;
        }
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $response->json(['success' => false], 403);
            return;
        }

        $this->messages->markAllRead((int) $this->auth->userId());
        $response->json(['success' => true]);
    }

    private function requireSessionAndCsrf(Request $request, Response $response): bool
    {
        if (!$this->auth->isLoggedIn()) {
            $response->json(['success' => false, 'error' => 'Debes iniciar sesión'], 401);
            return false;
        }
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $response->json(['success' => false, 'error' => 'Token CSRF inválido'], 403);
            return false;
        }
        return true;
    }

    public function saveDraft(Request $request, Response $response): void
    {
        if (!$this->requireSessionAndCsrf($request, $response)) return;

        $body = trim((string) $request->input('body', ''));
        if ($body === '') {
            $response->json(['success' => false, 'error' => 'Borrador vacío'], 400);
            return;
        }

        $recipientId = (int) $request->input('recipient_id', 0);
        if ($recipientId === 0) {
            $username = trim((string) $request->input('recipient', ''));
            if ($username !== '') {
                $target = $this->members->findByUsername($username);
                $recipientId = $target !== null ? $target->id : 0;
            }
        }

        $draftId = $this->messages->saveDraft(
            (int) $this->auth->userId(),
            $body,
            (int) $request->input('conversation_id', 0) ?: null,
            $recipientId ?: null,
            (int) $request->input('draft_id', 0) ?: null
        );

        $response->json(['success' => true, 'draft_id' => $draftId]);
    }

    public function deleteDraft(Request $request, Response $response): void
    {
        if (!$this->requireSessionAndCsrf($request, $response)) return;

        $this->messages->deleteDraft((int) $request->param('id', 0), (int) $this->auth->userId());
        $response->json(['success' => true]);
    }

    public function sendDraft(Request $request, Response $response): void
    {
        if (!$this->requireSessionAndCsrf($request, $response)) return;

        $userId = (int) $this->auth->userId();
        $draftId = (int) $request->param('id', 0);
        $draft = $this->messages->getDraft($draftId, $userId);
        if ($draft === null) {
            $response->json(['success' => false, 'error' => 'Borrador no encontrado'], 404);
            return;
        }

        $body = trim((string) ($request->input('body', '') ?: $draft['body']));
        if ($body === '') {
            $response->json(['success' => false, 'error' => 'El mensaje está vacío'], 400);
            return;
        }

        $conversationId = (int) ($draft['conversation_id'] ?? 0);
        if ($conversationId === 0 && (int) ($draft['recipient_id'] ?? 0) > 0) {
            $conversationId = $this->actions->startConversation($userId, (int) $draft['recipient_id']);
        }
        if ($conversationId === 0) {
            $response->json(['success' => false, 'error' => 'Destinatario no válido'], 400);
            return;
        }

        $other = $this->messages->getOtherParticipant($conversationId, $userId);
        if ($other === null || !$this->actions->canMessage($userId, $other['id'])) {
            $response->json(['success' => false, 'error' => 'Este usuario no acepta mensajes nuevos'], 403);
            return;
        }
        $throttle = $this->throttle->allow($userId, $this->auth->clientIp());
        if (!$throttle['ok']) {
            $response->json(['success' => false, 'error' => $throttle['error']], 429);
            return;
        }

        $this->actions->sendMessage($conversationId, $userId, $body);
        $this->messages->deleteDraft($draftId, $userId);
        $this->notifyOther($conversationId, $userId);
        $response->json(['success' => true, 'conversation_id' => $conversationId]);
    }

    public function sendNew(Request $request, Response $response): void
    {
        if (!$this->requireSessionAndCsrf($request, $response)) return;

        $userId = (int) $this->auth->userId();
        $username = trim((string) $request->input('recipient', ''));
        $target = $this->members->findByUsername($username);
        if ($target === null || $target->id === $userId) {
            $response->json(['success' => false, 'error' => 'Destinatario no válido'], 400);
            return;
        }
        if ($this->actions->hasBlockBetween($userId, $target->id)
            || !$this->actions->canMessage($userId, $target->id)) {
            $response->json(['success' => false, 'error' => 'Este usuario no acepta mensajes nuevos'], 403);
            return;
        }

        $throttle = $this->throttle->allow($userId, $this->auth->clientIp());
        if (!$throttle['ok']) {
            $response->json(['success' => false, 'error' => $throttle['error']], 429);
            return;
        }

        $body = trim((string) $request->input('body', ''));
        if ($body === '' || mb_strlen($body) > 2000) {
            $response->json(['success' => false, 'error' => 'El mensaje debe tener entre 1 y 2000 caracteres'], 400);
            return;
        }

        $conversationId = $this->actions->startConversation($userId, $target->id);
        $this->actions->sendMessage($conversationId, $userId, $body);
        $this->notifyOther($conversationId, $userId);
        $response->json(['success' => true, 'conversation_id' => $conversationId]);
    }

    private function notifyOther(int $conversationId, int $userId): void
    {
        $other = $this->messages->getOtherParticipant($conversationId, $userId);
        if ($other === null) return;
        $this->notifications->notify(
            $other['id'],
            $userId,
            'message_received',
            'message',
            $conversationId,
            ['username' => $this->auth->user()->username, 'conversation_id' => $conversationId]
        );
    }
}
