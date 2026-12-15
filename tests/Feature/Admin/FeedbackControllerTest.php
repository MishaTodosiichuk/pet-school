<?php

namespace Tests\Feature\Admin;

use App\Models\Feedback;
use App\Models\User;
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
