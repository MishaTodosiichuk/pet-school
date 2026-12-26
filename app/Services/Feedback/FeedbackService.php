<?php

declare(strict_types=1);

namespace App\Services\Feedback;

use App\Data\FeedbackData;
use App\Repositories\FeedbackRepository;
use App\Services\BaseService;
use App\Services\Concerns\RestoresRecords;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Data;

class FeedbackService extends BaseService implements FeedbackServiceInterface
{
    use RestoresRecords;

    public function __construct(private readonly FeedbackRepository $feedbackRepository)
    {
        parent::__construct($feedbackRepository);
    }

    protected function dataClass(): string
    {
        return FeedbackData::class;
    }

    // Базові CRUD-методи перевизначено лише заради конкретного типу повернення: PHP перевіряє, що віддається FeedbackData.
    public function show(Model $model): FeedbackData
    {
        return parent::show($model);
    }

    public function create(Data $data): FeedbackData
    {
        return parent::create($data);
    }

    public function pruneDeleted(): int
    {
        return $this->feedbackRepository->forceDeleteTrashedBefore(now()->subDays(self::DELETED_RETENTION_DAYS));
    }
}
