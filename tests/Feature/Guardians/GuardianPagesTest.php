<?php

namespace Tests\Feature\Guardians;

use App\Models\ChatMessage;
use App\Models\Child;
use App\Models\ChildPhoto;
use App\Models\NurseryPost;
use App\Models\User;
use App\Notifications\NurseryPostNotification;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

class GuardianPagesTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpNursery();
        Storage::fake('public');
    }

    private function published(string $title = 'Park trip'): NurseryPost
    {
        return app(TenantContext::class)->runFor($this->tenant, null, fn () => NurseryPost::create(['type' => 'news', 'title' => $title]));
    }

    private function childOf(User $guardian): Child
    {
        return app(TenantContext::class)->runFor($this->tenant, $this->tenant->branches()->first(), fn () => Child::create([
            'name' => 'Youssef Karim', 'birth_date' => '2022-01-01', 'gender' => 'male', 'parent_id' => $guardian->id,
            'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId, 'enrollment_date' => '2026-01-01',
            'status' => 'active', 'photo_consent' => true, 'allergies' => 'Peanuts',
        ]));
    }

    public function test_opening_a_notification_marks_it_read_and_leads_to_its_page(): void
    {
        $this->parent->notify(new NurseryPostNotification($this->published()));
        $notification = $this->parent->notifications()->sole();

        $this->actingAs($this->admin)->get("/notifications/{$notification->id}/open")->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($this->parent)->get("/notifications/{$notification->id}/open")->assertRedirect($notification->data['route']);
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_a_guardian_reads_the_record_and_changes_nothing(): void
    {
        $child = $this->childOf($this->parent);
        $this->actingAs($this->parent);

        $this->get("/parent/children/{$child->id}")->assertOk()->assertSee('Peanuts');
        $this->put("/admin/children/{$child->id}", ['name' => 'x'])->assertForbidden();
        $this->patch('/profile', ['name' => 'x'])->assertForbidden();
        $this->delete('/profile', ['password' => 'password'])->assertForbidden();
        $this->get('/profile')->assertOk()->assertDontSee('id="f-name"', false);

        $this->actingAs($this->accountInNursery('other@alnoor.test', 'Parent'))->get("/parent/children/{$child->id}")->assertForbidden();
    }

    public function test_the_guardian_and_the_office_write_to_each_other(): void
    {
        $sent = $this->actingAs($this->parent)->postJson('/parent/chat', ['body' => 'Is tomorrow a holiday?', 'after' => 0])->assertOk();
        $this->assertStringContainsString('Is tomorrow a holiday?', $sent->json('html'));
        $this->post('/parent/chat', ['body' => 'Second message'])->assertRedirect('/parent/chat');

        $this->assertSame(1, $this->admin->unreadNotifications()->count());

        $this->actingAs($this->admin)->get('/admin/chat')->assertOk()->assertSee('Second message');
        $this->get("/admin/chat/{$this->parent->id}")->assertOk()->assertSee('Is tomorrow a holiday?');
        $this->assertSame(0, ChatMessage::allTenants()->whereNull('read_at')->count());
        $this->assertSame(0, $this->admin->unreadNotifications()->count());

        $last = ChatMessage::allTenants()->max('id');
        $this->post("/admin/chat/{$this->parent->id}", ['body' => 'No, a normal day'])->assertRedirect();
        $this->assertSame(1, $this->parent->unreadNotifications()->count());

        $this->assertStringContainsString(__('chat.office'), \App\Support\NotificationText::for($this->parent->notifications()->sole()));

        $html = $this->actingAs($this->parent)->getJson("/parent/chat?after={$last}")->assertOk()->json('html');
        $this->assertStringContainsString('No, a normal day', $html);
        $this->assertStringNotContainsString('Second message', $html);
    }

    public function test_a_conversation_is_closed_to_everyone_else(): void
    {
        $this->actingAs($this->parent)->post('/parent/chat', ['body' => 'Between us']);

        $this->actingAs($this->accountInNursery('other@alnoor.test', 'Parent'))->get('/parent/chat')->assertOk()->assertDontSee('Between us');
        $this->get("/admin/chat/{$this->parent->id}")->assertForbidden();
        $this->actingAs($this->accountInNursery('teacher@alnoor.test', 'Teacher'))->get("/admin/chat/{$this->parent->id}")->assertForbidden();
        $this->actingAs($this->accountInOtherNursery('admin@else.test', 'Admin'))->get("/admin/chat/{$this->parent->id}")->assertNotFound();

        $this->actingAs($this->admin)->get("/admin/chat/{$this->admin->id}")->assertNotFound();
    }

    public function test_the_office_publishes_and_guardians_only_like(): void
    {
        $this->actingAs($this->admin)->post('/admin/posts', [
            'type' => 'seasonal_alert', 'title' => 'Winter clothes', 'body' => 'It is cold', 'notify' => 1,
            'photos' => [UploadedFile::fake()->image('a.jpg', 600, 400)],
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/posts');

        $post = NurseryPost::allTenants()->sole();
        $media = $post->media()->sole();
        Storage::disk('public')->assertExists([$media->photo_path, $media->thumbnail_path]);
        $this->assertSame(1, $this->parent->unreadNotifications()->count());

        $this->actingAs($this->parent)->get('/parent/feed')->assertOk()->assertSee('Winter clothes')->assertSee('It is cold');
        $this->postJson("/parent/feed/{$post->id}/like")->assertExactJson(['liked' => true, 'count' => 1]);
        $this->postJson("/parent/feed/{$post->id}/like")->assertExactJson(['liked' => false, 'count' => 0]);
        $this->post('/admin/posts', ['type' => 'news', 'title' => 'x'])->assertForbidden();
        $this->delete("/admin/posts/{$post->id}")->assertForbidden();

        $this->actingAs($this->admin)->put("/admin/posts/{$post->id}", ['type' => 'news', 'title' => 'Edited title', 'remove_media' => [$media->id]])->assertRedirect();
        $this->assertSame(0, $post->media()->count());
        Storage::disk('public')->assertMissing($media->photo_path);
        $this->get('/admin/posts')->assertOk()->assertSee('Edited title');
        $this->delete("/admin/posts/{$post->id}")->assertRedirect();
        $this->assertSame(0, NurseryPost::allTenants()->count());
    }

    public function test_another_nurserys_posts_stay_there(): void
    {
        $post = $this->published('Internal news');

        $this->actingAs($this->accountInOtherNursery('parent@else.test', 'Parent'))->get('/parent/feed')->assertOk()->assertDontSee('Internal news');
        $this->postJson("/parent/feed/{$post->id}/like")->assertNotFound();
    }

    public function test_the_office_adds_activity_photos_only_the_guardian_sees(): void
    {
        $child = $this->childOf($this->parent);
        $upload = ['child_id' => $child->id, 'activity' => 'Painting', 'photo_date' => today()->toDateString(), 'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]];

        $this->actingAs($this->admin)->get('/admin/photos/create')->assertOk()->assertSee('Youssef Karim');
        $this->post('/admin/photos', $upload)->assertSessionHasNoErrors()->assertRedirect('/admin/photos');
        $this->assertSame(2, ChildPhoto::allTenants()->count());
        $this->assertSame(1, $this->parent->unreadNotifications()->count());
        $this->get('/admin/photos?search=Youssef')->assertOk()->assertSee('Painting');

        $this->actingAs($this->parent)->get('/parent/photos')->assertOk()->assertSee('Painting');
        $this->actingAs($this->accountInNursery('other@alnoor.test', 'Parent'))->get('/parent/photos')->assertOk()->assertDontSee('Painting');

        $this->actingAs($this->accountInNursery('teacher@alnoor.test', 'Teacher'))->post('/teacher/photos', $upload)->assertNotFound();
    }

    public function test_every_new_text_exists_in_both_languages(): void
    {
        foreach (['attendance', 'chat', 'children', 'finance', 'navigation', 'notifications', 'photos', 'posts', 'profile'] as $file) {
            $this->assertSame(array_keys(require lang_path("ar/{$file}.php")), array_keys(require lang_path("en/{$file}.php")), $file);
        }
    }
}
