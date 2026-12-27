<?php

declare(strict_types=1);

namespace App\Services\Feedback;

use App\Data\FeedbackData;
use App\Models\Feedback;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FeedbackServiceInterface
{
    /**
     * Скільки днів видалене повідомлення лежить у списку «Видалені», перш ніж його можна стерти остаточно: у ньому
     * персональні дані відвідувача.
     */
    public const DELETED_RETENTION_DAYS = 30;

    /**
     * @return LengthAwarePaginator<int, FeedbackData>
     */
    public function index(?string $search = null, int $perPage = 10, bool $onlyTrashed = false): LengthAwarePaginator;

    public function show(Feedback $feedback): FeedbackData;

    public function create(FeedbackData $data): FeedbackData;

    public function delete(Feedback $feedback): void;

    /**
     * Повертає видалене повідомлення зі списку «Видалені» в адмінці.
     */
    public function restore(Feedback $feedback): void;

    /**
     * Остаточно стирає повідомлення, видалені раніше ніж DELETED_RETENTION_DAYS днів тому.
     *
     * @return int скільки стерто
     */
    public function pruneDeleted(): int;
}
