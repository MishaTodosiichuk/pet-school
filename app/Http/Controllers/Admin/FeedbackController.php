<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AdminPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRequest;
use App\Managers\IntegrateManagerFeedback;
use App\Models\Feedback;
use App\Services\Feedback\FeedbackServiceInterface;

class FeedbackController extends Controller
{
    public function __construct(
        public FeedbackServiceInterface $feedbackService,
        public IntegrateManagerFeedback $integrateManagerFeedback
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(SearchRequest $request)
    {
        $breadcrumbs = $this->integrateManagerFeedback->getBreadcrumbs(AdminPage::Index);
        $trashed = $request->boolean('trashed');
        $feedbacks = $this->feedbackService->index($request->validated('query'), onlyTrashed: $trashed);
        $tableConfig = $this->integrateManagerFeedback->getTableConfig($trashed);

        return view('admin.pages.feedback.index', compact('feedbacks', 'tableConfig', 'breadcrumbs'));
    }

    public function show(Feedback $feedback)
    {
        $feedback = $this->feedbackService->show($feedback);
        $breadcrumbs = $this->integrateManagerFeedback->getBreadcrumbs(AdminPage::Show, $feedback);

        $formConfig = $this->integrateManagerFeedback->getFormConfig(AdminPage::Show, $feedback);

        return view('admin.pages.feedback.show', compact('feedback', 'formConfig', 'breadcrumbs'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Feedback $feedback)
    {
        $this->feedbackService->delete($feedback);

        return redirect()->route('admin.feedback.index')
            ->with('success', 'Повідомлення успішно видалено!');
    }

    public function restore(Feedback $feedback)
    {
        $this->feedbackService->restore($feedback);

        return redirect()->route('admin.feedback.index')
            ->with('success', 'Повідомлення успішно відновлено!');
    }
}
