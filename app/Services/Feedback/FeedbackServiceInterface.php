<?php

declare(strict_types=1);

namespace App\Services\Feedback;

use App\Data\FeedbackData;
use App\Models\Feedback;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Data;

interface FeedbackServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, FeedbackData>
     */
    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator;

    /**
     * @return FeedbackData
     */
    public function show(Feedback $feedback): Data;

    /**
     * @return FeedbackData
     */
    public function create(FeedbackData $data): Data;

    public function delete(Feedback $feedback): void;
}
