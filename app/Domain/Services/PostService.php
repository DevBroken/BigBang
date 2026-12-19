<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Domain\Services
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Domain\Services;

use App\Domain\Entities\Post;
use App\Repository\PostRepository;

/**
 * Post Service - Business logic for posts
 */
final class PostService
{
    private PostRepository $posts;

    public function __construct(PostRepository $posts)
    {
        $this->posts = $posts;
    }

    /**
     * Create a new post
     *
     * @return array{success: bool, errors: string[], post?: Post}
     */
    public function create(array $data, int $userId): array
    {
        $errors = $this->validatePost($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $slug = $this->generateSlug($data['title']);

        if ($this->posts->existsBySlug($slug)) {
            return ['success' => false, 'errors' => ['El slug ya existe. Cambia el título.']];
        }

        $post = new Post();
        $post->userId = $userId;
        $post->title = trim($data['title']);
        $post->slug = $slug;
        $post->body = $data['body'];
        $post->excerpt = $data['excerpt'] ?? null;
        $post->categoryId = !empty($data['category_id']) ? (int) $data['category_id'] : null;
        $post->tags = $data['tags'] ?? null;
        $post->status = $data['status'] ?? 'draft';
        if (array_key_exists('cover', $data)) {
            $post->cover = !empty($data['cover']) ? trim((string) $data['cover']) : null;
        }
        $post->createdAt = time();
        $post->updatedAt = time();

        if ($post->status === 'published') {
            $post->publishedAt = time();
        }

        $id = $this->posts->create($post);
        $post->id = $id;

        return ['success' => true, 'errors' => [], 'post' => $post];
    }

    /**
     * Update an existing post
     *
     * @return array{success: bool, errors: string[], post?: Post}
     */
    public function update(int $id, array $data, int $userId): array
    {
        $post = $this->posts->findById($id);

        if ($post === null) {
            return ['success' => false, 'errors' => ['Post no encontrado']];
        }

        if ($post->userId !== $userId) {
            return ['success' => false, 'errors' => ['No tienes permiso para editar este post']];
        }

        $errors = $this->validatePost($data, true);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $post->title = trim($data['title']);
        $post->body = $data['body'];
        $post->excerpt = $data['excerpt'] ?? null;
        $post->categoryId = !empty($data['category_id']) ? (int) $data['category_id'] : null;
        $post->tags = $data['tags'] ?? null;
        if (array_key_exists('cover', $data)) {
            $post->cover = !empty($data['cover']) ? trim((string) $data['cover']) : null;
        }
        $post->updatedAt = time();

        $newStatus = $data['status'] ?? $post->status;
        if ($newStatus === 'published' && $post->status !== 'published') {
            $post->publishedAt = time();
        }
        $post->status = $newStatus;

        $this->posts->update($post);

        return ['success' => true, 'errors' => [], 'post' => $post];
    }

    /**
     * Soft delete a post
     */
    public function delete(int $id, int $userId): bool
    {
        $post = $this->posts->findById($id);

        if ($post === null || $post->userId !== $userId) {
            return false;
        }

        $this->posts->softDelete($id);
        return true;
    }

    /**
     * Publish a post
     */
    public function publish(int $id, int $userId): bool
    {
        $post = $this->posts->findById($id);

        if ($post === null || $post->userId !== $userId) {
            return false;
        }

        $this->posts->publish($id);
        return true;
    }

    /**
     * Get post by slug
     */
    public function getBySlug(string $slug): ?Post
    {
        return $this->posts->findBySlug($slug);
    }

    /**
     * Get post by ID
     */
    public function getById(int $id): ?Post
    {
        return $this->posts->findById($id);
    }

    /**
     * Get paginated posts
     */
    public function getPaginated(array $filters = [], ?array $cursor = null, int $limit = 10, string $direction = 'next'): array
    {
        if ($direction === 'prev' && $cursor !== null) {
            return $this->posts->paginateNewer($cursor, $filters, $limit);
        }
        return $this->posts->paginate($filters, $cursor, $limit);
    }

    /**
     * Check if there are posts newer than the given post
     */
    public function hasNewerPosts(array $filters, int $createdAt, int $postId): bool
    {
        return $this->posts->countNewer($filters, $createdAt, $postId) > 0;
    }

    /**
     * Increment comments count for a post
     */
    public function incrementCommentsCount(int $postId): void
    {
        $this->posts->incrementCommentsCount($postId);
    }

    /**
     * Decrement comments count for a post
     */
    public function decrementCommentsCount(int $postId): void
    {
        $this->posts->decrementCommentsCount($postId);
    }

    /**
     * Registra una visita única (24h por usuario o IP hasheada).
     * Devuelve true si es una visita nueva y se sumó a views_count.
     */
    public function recordView(int $postId, ?int $userId, string $ip): bool
    {
        return $this->posts->recordView($postId, $userId, $ip);
    }

    /**
     * Get latest posts
     */
    public function getLatest(int $limit = 10): array
    {
        return $this->posts->getLatest($limit);
    }

    /**
     * Get sticky posts
     */
    public function getSticky(int $limit = 5): array
    {
        return $this->posts->getSticky($limit);
    }

    /**
     * Get top posts by points
     */
    /**
     * @return Post[]
     */
    public function getRelated(int $postId, ?int $categoryId, int $limit = 5): array
    {
        return $this->posts->getRelated($postId, $categoryId, $limit);
    }

    public function countFollowers(int $postId): int
    {
        return $this->posts->countFollowers($postId);
    }

    public function isFavorite(int $postId, int $userId): bool
    {
        return $this->posts->isFavorite($postId, $userId);
    }

    public function myVote(int $postId, int $userId): int
    {
        return $this->posts->myVote($postId, $userId);
    }

    /**
     * @return array{favorite:bool, count:int}
     */
    public function toggleFavorite(int $postId, int $userId): array
    {
        return $this->posts->toggleFavorite($postId, $userId);
    }

    /**
     * @return array{points:int, my_vote:int}
     */
    public function vote(int $postId, int $userId, int $points): array
    {
        return $this->posts->vote($postId, $userId, $points);
    }

    public function getTop(int $limit = 5, string $period = 'day'): array
    {
        return $this->posts->getTop($limit, $period);
    }

    /**
     * Get posts by user (public profile)
     */
    public function getByUser(int $userId, int $limit = 10, int $page = 1): array
    {
        $cursor = null;

        if ($page > 1) {
            $previousPost = $this->posts->getUserPostCursor($userId, ($page - 1) * $limit);
            if ($previousPost !== null) {
                $cursor = [
                    'id' => $previousPost->id,
                    'created_at' => $previousPost->createdAt,
                ];
            }
        }

        $result = $this->posts->paginate(
            ['user_id' => $userId, 'status' => 'published'],
            $cursor,
            $limit
        );

        return $result['items'];
    }

    /**
     * Generate a URL-friendly slug
     */
    private function generateSlug(string $title): string
    {
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');

        if (empty($slug)) {
            $slug = 'post-' . time();
        }

        return $slug;
    }

    /**
     * Validate post data
     */
    private function validatePost(array $data, bool $isUpdate = false): array
    {
        $errors = [];

        if (!$isUpdate || isset($data['title'])) {
            if (empty($data['title']) || strlen(trim($data['title'])) < 5) {
                $errors[] = 'El título debe tener al menos 5 caracteres';
            }
            if (strlen($data['title'] ?? '') > 255) {
                $errors[] = 'El título no puede exceder 255 caracteres';
            }
        }

        if (!$isUpdate || isset($data['body'])) {
            if (empty($data['body']) || strlen(trim($data['body'])) < 10) {
                $errors[] = 'El contenido debe tener al menos 10 caracteres';
            }
        }

        if (isset($data['status']) && !in_array($data['status'], ['published', 'draft', 'hidden', 'deleted'], true)) {
            $errors[] = 'Estado de post inválido';
        }

        return $errors;
    }
}
