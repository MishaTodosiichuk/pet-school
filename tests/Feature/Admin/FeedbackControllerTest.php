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

    public function test_show_page_keeps_line_breaks_of_message(): void
    {
        $feedback = $this->createFeedback('lines@example.com');
        $feedback->update(['message' => "Перший рядок\nДругий рядок"]);

        $this->actingAs($this->admin)->get(route('admin.feedback.show', $feedback))
            ->assertSee("field-value\">Перший рядок\nДругий рядок</span>", false);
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

    public function test_deleted_feedback_is_listed_separately_and_can_be_restored(): void
    {
        $kept = $this->createFeedback('kept@example.com');
        $deleted = $this->createFeedback('deleted@example.com');
        $deleted->delete();

        $active = $this->actingAs($this->admin)->get(route('admin.feedback.index'));
        $this->assertSame([$kept->id], collect($active->viewData('feedbacks')->items())->pluck('id')->all());
        $active->assertSee(route('admin.feedback.index').'?trashed=1', false);

        $trashed = $this->actingAs($this->admin)->get(route('admin.feedback.index', ['trashed' => 1]));
        $this->assertSame([$deleted->id], collect($trashed->viewData('feedbacks')->items())->pluck('id')->all());
        $trashed->assertSee(route('admin.feedback.restore', $deleted->id), false);

        $this->actingAs($this->admin)->patch(route('admin.feedback.restore', $deleted->id))
            ->assertRedirect(route('admin.feedback.index'));

        $this->assertNotSoftDeleted($deleted);
    }

    public function test_guest_cannot_restore_feedback(): void
    {
        $feedback = $this->createFeedback('guest-restore@example.com');
        $feedback->delete();

        $this->patch(route('admin.feedback.restore', $feedback->id))->assertRedirect(route('login'));

        $this->assertSoftDeleted($feedback);
    }

    public function test_prune_command_erases_only_feedback_deleted_longer_ago_than_retention_period(): void
    {
        $active = $this->createFeedback('active@example.com');
        $expired = $this->createFeedback('expired@example.com');
        $recent = $this->createFeedback('recent@example.com');

        $expired->delete();
        $this->travel(2)->days();
        $recent->delete();
        $this->travel(FeedbackServiceInterface::DELETED_RETENTION_DAYS - 1)->days();

        $this->artisan('feedback:prune')->expectsOutput('Остаточно видалено повідомлень: 1')->assertSuccessful();

        $this->assertSame([$active->id, $recent->id], Feedback::withTrashed()->orderBy('id')->pluck('id')->all());
    }
}
