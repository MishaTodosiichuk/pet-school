<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterRequest;
use App\Http\Resources\NewsItemResource;
use App\Http\Resources\NewsResource;
use App\Models\News;
use App\Services\News\NewsServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class NewsController extends Controller
{
    public function __construct(public NewsServiceInterface $newsService) {}

    public function index(FilterRequest $request): AnonymousResourceCollection
    {
        return NewsResource::collection($this->newsService->getPublishedPage(
            $request->validated('start-date'),
            $request->validated('end-date'),
        ));
    }

    public function show(string $slug): NewsItemResource
    {
        return new NewsItemResource($this->newsService->getPublishedBySlug($slug));
    }

    public function incrementViews(Request $request, News $news): Response
    {
        $this->newsService->registerView($news, $request->ip());

        return response()->noContent();
    }
}
