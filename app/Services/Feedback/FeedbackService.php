<?php

declare(strict_types=1);

namespace App\Services\Feedback;

use App\Data\FeedbackData;
use App\Repositories\FeedbackRepository;
use App\Services\BaseService;

class FeedbackService extends BaseService implements FeedbackServiceInterface
{
    public function __construct(FeedbackRepository $repository)
    {
        parent::__construct($repository);
    }

    protected function dataClass(): string
    {
        return FeedbackData::class;
    }
}
