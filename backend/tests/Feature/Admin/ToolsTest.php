<?php

namespace Tests\Feature\Admin;

use App\Notifications\AdminNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** The small shared endpoints of the admin: sign in, uploads, slugs and the notification bell. */
class ToolsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    public function test_sign_in_and_out(): void
    {
        $user = $this->makeUser('Admin', ['email' => 'boss@example.test', 'password' => bcrypt('secret-pass')]);

        $this->post('/admin/login', ['email' => 'boss@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/admin/login', ['email' => 'boss@example.test', 'password' => 'secret-pass'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_bad_tries(): void
    {
        $this->makeUser('Admin', ['email' => 'boss@example.test', 'password' => bcrypt('secret-pass')]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'boss@example.test', 'password' => 'bad']);
        }

        $this->post('/admin/login', ['email' => 'boss@example.test', 'password' => 'secret-pass'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_signed_in_person_is_sent_away_from_the_login_page(): void
    {
        $this->signInAs('Admin');
        $this->get('/admin/login')->assertRedirect('/admin');
    }

    public function test_images_are_uploaded_to_the_public_disk_and_the_path_comes_back(): void
    {
        Storage::fake('public');
        $this->signInAs('Content Editor');

        $res = $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->image('a.jpg', 40, 30), 'directory' => 'news', 'kind' => 'image'])
            ->assertOk()->json();

        $this->assertStringStartsWith('news/', $res['path']);
        Storage::disk('public')->assertExists($res['path']);
        $this->assertStringContainsString($res['path'], $res['url']);
    }

    public function test_an_unknown_folder_falls_back_to_projects(): void
    {
        Storage::fake('public');
        $this->signInAs('Admin');

        $path = $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->image('a.png'), 'directory' => '../../etc'])->json('path');

        $this->assertStringStartsWith('projects/', $path);
    }

    public function test_uploads_refuse_wrong_files_and_wrong_people(): void
    {
        Storage::fake('public');
        $this->signInAs('Admin');
        $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->create('a.txt', 10, 'text/plain'), 'kind' => 'image'])->assertStatus(422);
        $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->create('a.exe', 10), 'kind' => 'file'])->assertStatus(422);
        $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->create('a.mp4', 100, 'video/mp4'), 'directory' => 'videos', 'kind' => 'video'])->assertOk();

        auth()->logout();
        $this->signInAs('Sales Agent');
        $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
    }

    public function test_slugs_and_keys_are_made_by_the_server(): void
    {
        $this->signInAs('Admin');

        $this->postJson('/admin/slug', ['text' => 'My  Page & More'])->assertJson(['value' => 'my-page-more']);
        $this->postJson('/admin/slug', ['text' => 'Full Name', 'mode' => 'snake'])->assertJson(['value' => 'full_name']);
    }

    public function test_the_bell_lists_reads_and_clears_notifications(): void
    {
        $user = $this->signInAs('Sales Agent');
        $user->notify(new AdminNotice('New lead assigned to you', 'Ayesha', '/admin/leads/5/edit'));
        $user->notify(new AdminNotice('Follow-up due', 'Call back', null, 'Open', 'warning'));

        $feed = $this->getJson('/admin/notifications')->assertOk()->assertJsonPath('unread', 2)->json();
        $this->assertCount(2, $feed['items']);
        $lead = collect($feed['items'])->firstWhere('title', 'New lead assigned to you');
        $this->assertSame('/admin/leads/5/edit', $lead['url']);
        $this->assertSame('Ayesha', $lead['body']);

        $this->postJson("/admin/notifications/{$lead['id']}/read")->assertJsonPath('unread', 1);
        $this->postJson('/admin/notifications/read-all')->assertJsonPath('unread', 0);
        $this->deleteJson('/admin/notifications')->assertJsonPath('unread', 0);
        $this->getJson('/admin/notifications')->assertJsonPath('items', []);
    }

    public function test_notifications_are_private_to_their_owner(): void
    {
        $other = $this->makeUser('Sales Agent');
        $other->notify(new AdminNotice('Secret', 'x'));
        $mine = $this->signInAs('Sales Agent');

        $this->getJson('/admin/notifications')->assertJsonPath('unread', 0);
        $id = $other->notifications()->first()->id;
        $this->postJson("/admin/notifications/{$id}/read");
        $this->assertNull($other->notifications()->first()->read_at);
        $this->assertNotSame($mine->id, $other->id);
    }
}
