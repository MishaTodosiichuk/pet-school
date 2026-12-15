<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Data\FeedbackData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Feedback\StoreRequest;
use App\Services\Feedback\FeedbackServiceInterface;
use Illuminate\Http\JsonResponse;

class StoreFeedbackController extends Controller
{
    public function storeFeedback(FeedbackServiceInterface $feedbackService, StoreRequest $request): JsonResponse
    {
        $feedbackService->create(FeedbackData::from($request->validated()));

        return response()->json([
            'message' => 'Дякуємо! Ваше повідомлення отримано.',
        ], 200);
    }
}
