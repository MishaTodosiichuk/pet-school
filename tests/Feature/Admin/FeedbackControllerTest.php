<?php

namespace Tests\Feature\Admin;

use App\Data\FeedbackData;
use App\Models\Feedback;
use App\Models\User;
use App\Services\Feedback\FeedbackService;
use App\Services\Feedback\FeedbackServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    private function createFeedback(string $email): Feedback
    {
        return Feedback::query()->create([
            'name' => 'Тестовий відвідувач',
            'email' => $email,
            'phone' => '+380990000000',
            'message' => 'Повідомлення для перевірки видалення.',
        ]);
    }

    public function test_index_page_is_displayed(): void
    {
        $this->createFeedback('first@example.com');

        $response = $this->actingAs($this->admin)->get(route('admin.feedback.index'));

        $response->assertOk();
        $response->assertViewIs('admin.pages.feedback.index');
        $response->assertSee('first@example.com');
    }

    public function test_index_can_search_feedback(): void
    {
        $this->createFeedback('find-me@example.com');
        $this->createFeedback('other@example.com');

        $response = $this->actingAs($this->admin)->get(route('admin.feedback.index', ['query' => 'find-me']));

        $response->assertOk();
        $feedbacks = $response->viewData('feedbacks');
        $this->assertInstanceOf(LengthAwarePaginator::class, $feedbacks);
        $this->assertCount(1, $feedbacks);
        $this->assertInstanceOf(FeedbackData::class, $feedbacks->first());
        $this->assertSame('find-me@example.com', $feedbacks->first()->email);
    }

    public function test_show_page_displays_message(): void
    {
        $feedback = $this->createFeedback('show@example.com');

        $response = $this->actingAs($this->admin)->get(route('admin.feedback.show', $feedback));

        $response->assertOk();
        $response->assertViewIs('admin.pages.feedback.show');
        $response->assertSee('Повідомлення для перевірки видалення.');
    }

    public function test_feedback_service_is_bound_as_singleton(): void
    {
        $service = app(FeedbackServiceInterface::class);

        $this->assertInstanceOf(FeedbackService::class, $service);
        $this->assertSame($service, app(FeedbackServiceInterface::class));
    }

    public function test_feedback_can_be_deleted(): void
    {
        $feedback = $this->createFeedback('delete-me@example.com');
        $otherFeedback = $this->createFeedback('keep-me@example.com');

        $response = $this->actingAs($this->admin)->delete(route('admin.feedback.destroy', $feedback));

        $response->assertRedirect(route('admin.feedback.index'));
        $response->assertSessionHas('success', 'Повідомлення успішно видалено!');

        $this->assertSoftDeleted('feedback', ['id' => $feedback->id]);
        $this->assertNotSoftDeleted('feedback', ['id' => $otherFeedback->id]);
    }

    public function test_guest_cannot_delete_feedback(): void
    {
        $feedback = $this->createFeedback('guest@example.com');

        $this->delete(route('admin.feedback.destroy', $feedback))->assertRedirect('/login');

        $this->assertNotSoftDeleted('feedback', ['id' => $feedback->id]);
    }
}
