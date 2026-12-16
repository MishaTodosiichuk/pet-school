<?php

declare(strict_types=1);

namespace App\Services\Feedback;

use App\Data\FeedbackData;
use App\Models\Feedback;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FeedbackServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, FeedbackData>
     */
    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator;

    public function show(Feedback $feedback): FeedbackData;

    public function create(FeedbackData $data): FeedbackData;

    public function delete(Feedback $feedback): void;
}
