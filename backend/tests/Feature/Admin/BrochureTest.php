<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** Admin > Site settings > Brochure: upload a PDF, the website shows a Brochure button that opens and downloads it. */
class BrochureTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seedAdmin();
    }

    private function uploadedPdf(string $name = 'profile.pdf'): string
    {
        return $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->create($name, 300, 'application/pdf'), 'directory' => 'documents', 'kind' => 'document'])
            ->assertOk()->json('path');
    }

    /** Saves the settings form the way the browser sends it: both switches are always in it (0 = off, 1 = on). */
    private function saveBrochure(array $data = []): void
    {
        $this->put('/admin/site-settings', $data + ['brochure_in_header' => '1', 'brochure_in_menu' => '1', '_tab' => 'brochure'])->assertSessionHasNoErrors();
    }

    public function test_a_pdf_is_uploaded_to_the_documents_folder(): void
    {
        $this->signInAs('Admin');

        $path = $this->uploadedPdf();

        $this->assertStringStartsWith('documents/', $path);
        $this->assertStringEndsWith('.pdf', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_a_document_upload_refuses_pictures_other_files_and_files_over_25_mb(): void
    {
        $this->signInAs('Admin');

        $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->image('a.jpg'), 'directory' => 'documents', 'kind' => 'document'])->assertStatus(422);
        $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->create('a.docx', 10, 'application/msword'), 'directory' => 'documents', 'kind' => 'document'])->assertStatus(422);
        $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->create('big.pdf', 25601, 'application/pdf'), 'directory' => 'documents', 'kind' => 'document'])->assertStatus(422);
        $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->create('ok.pdf', 25600, 'application/pdf'), 'directory' => 'documents', 'kind' => 'document'])->assertOk();
    }

    public function test_a_pdf_is_not_accepted_where_only_pictures_are_allowed(): void
    {
        $this->signInAs('Admin');

        $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), 'kind' => 'image'])->assertStatus(422);
        $this->postJson('/admin/uploads', ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), 'kind' => 'file'])->assertStatus(422);
    }

    public function test_the_settings_form_has_a_brochure_tab_with_a_pdf_picker(): void
    {
        $this->signInAs('Admin');

        $html = $this->get('/admin/site-settings')->assertOk()->assertSee('Brochure (PDF)')->assertSee('Button name')->getContent();

        $this->assertMatchesRegularExpression('/data-kind="document"[^>]*data-directory="documents"[^>]*data-max-kb="25600"[^>]*data-accept="application\/pdf"/', $html);
        // the logo pickers keep their own kind
        $this->assertStringContainsString('data-kind="file" data-directory="branding"', $html);
    }

    public function test_no_pdf_means_no_button(): void
    {
        $this->getJson('/api/v1/layout')->assertOk()->assertJsonPath('brochure', null);
    }

    public function test_saving_a_pdf_puts_the_button_in_the_layout_and_removing_it_takes_it_away(): void
    {
        $this->signInAs('Admin');
        $path = $this->uploadedPdf();

        $this->saveBrochure(['brochure_file' => $path]);

        $this->getJson('/api/v1/layout')->assertOk()
            ->assertJsonPath('brochure.label', 'Brochure')
            ->assertJsonPath('brochure.in_header', true)
            ->assertJsonPath('brochure.in_menu', true)
            ->assertJsonPath('brochure.url', Storage::disk('public')->url($path))
            ->assertJsonPath('brochure.download_url', rtrim(config('app.url'), '/').'/api/v1/brochure/download');

        $this->put('/admin/site-settings', ['brochure_file' => '', '_tab' => 'brochure'])->assertSessionHasNoErrors();

        $this->getJson('/api/v1/layout')->assertJsonPath('brochure', null);
    }

    public function test_the_button_name_can_be_changed(): void
    {
        $this->signInAs('Admin');
        $path = $this->uploadedPdf();

        $this->put('/admin/site-settings', ['brochure_file' => $path, 'brochure_label' => 'Company profile']);

        $this->getJson('/api/v1/layout')->assertJsonPath('brochure.label', 'Company profile');
    }

    public function test_a_name_without_a_pdf_shows_no_button(): void
    {
        $this->signInAs('Admin');

        $this->put('/admin/site-settings', ['brochure_label' => 'Company profile']);

        $this->getJson('/api/v1/layout')->assertJsonPath('brochure', null);
    }

    public function test_a_file_that_is_gone_from_the_disk_shows_no_button(): void
    {
        $this->signInAs('Admin');
        $path = $this->uploadedPdf();
        $this->put('/admin/site-settings', ['brochure_file' => $path]);
        Storage::disk('public')->delete($path);
        Cache::forget('site.layout');

        $this->getJson('/api/v1/layout')->assertJsonPath('brochure', null);
        $this->get('/api/v1/brochure/download')->assertNotFound();
    }

    public function test_only_a_pdf_of_the_documents_folder_can_be_saved_as_brochure(): void
    {
        $this->signInAs('Admin');
        Storage::disk('public')->put('branding/logo.png', 'x');
        Storage::disk('public')->put('documents/notes.txt', 'x');
        Storage::disk('public')->put('documents/profile.pdf', '%PDF-1.4');

        $this->put('/admin/site-settings', ['brochure_file' => 'branding/logo.png'])->assertSessionHasErrors('brochure_file');
        $this->put('/admin/site-settings', ['brochure_file' => 'documents/notes.txt'])->assertSessionHasErrors('brochure_file');
        $this->put('/admin/site-settings', ['brochure_file' => '../.env'])->assertSessionHasErrors('brochure_file');
        $this->put('/admin/site-settings', ['brochure_file' => 'documents/profile.pdf'])->assertSessionHasNoErrors();
    }

    public function test_the_download_sends_the_pdf_as_a_file_named_after_the_site(): void
    {
        $this->signInAs('Admin');
        $path = $this->uploadedPdf();
        $this->put('/admin/site-settings', ['brochure_file' => $path, 'site_name' => 'Pilestone Engineering', 'brochure_label' => 'Brochure']);

        $res = $this->get('/api/v1/brochure/download')->assertOk();

        $this->assertStringContainsString('attachment', $res->headers->get('Content-Disposition'));
        $this->assertStringContainsString('pilestone-engineering-brochure.pdf', $res->headers->get('Content-Disposition'));
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertSame('nosniff', $res->headers->get('X-Content-Type-Options'));
    }

    public function test_the_brochure_page_exists_for_the_website_only_while_a_pdf_is_uploaded(): void
    {
        $this->signInAs('Admin');
        $this->assertNotContains('/brochure', $this->getJson('/api/v1/seo/paths')->json());

        $path = $this->uploadedPdf();
        $this->put('/admin/site-settings', ['brochure_file' => $path]);
        $this->assertContains('/brochure', $this->getJson('/api/v1/seo/paths')->json());

        $this->put('/admin/site-settings', ['brochure_file' => '']);
        $this->assertNotContains('/brochure', $this->getJson('/api/v1/seo/paths')->json());
    }

    public function test_a_switch_that_was_never_saved_is_on(): void
    {
        Storage::disk('public')->put('documents/profile.pdf', '%PDF-1.4');
        Setting::put('brochure_file', 'documents/profile.pdf', 'brochure');

        $this->getJson('/api/v1/layout')->assertJsonPath('brochure.in_header', true)->assertJsonPath('brochure.in_menu', true);

        $this->signInAs('Admin');
        $html = $this->get('/admin/site-settings?tab=brochure')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/name="brochure_in_header"\s+value="1"\s+checked/', $html);
        $this->assertMatchesRegularExpression('/name="brochure_in_menu"\s+value="1"\s+checked/', $html);
    }

    public function test_the_header_and_the_menu_switches_work_on_their_own(): void
    {
        $this->signInAs('Admin');
        $path = $this->uploadedPdf();

        foreach ([[true, true], [true, false], [false, true], [false, false]] as [$header, $menu]) {
            $this->saveBrochure(['brochure_file' => $path, 'brochure_in_header' => $header ? '1' : '0', 'brochure_in_menu' => $menu ? '1' : '0']);

            $this->getJson('/api/v1/layout')->assertOk()
                ->assertJsonPath('brochure.in_header', $header)
                ->assertJsonPath('brochure.in_menu', $menu);

            // the form shows what was saved
            $html = $this->get('/admin/site-settings?tab=brochure')->getContent();
            $this->assertSame($header, (bool) preg_match('/name="brochure_in_header"\s+value="1"\s+checked/', $html));
            $this->assertSame($menu, (bool) preg_match('/name="brochure_in_menu"\s+value="1"\s+checked/', $html));
        }
    }

    public function test_with_both_switches_off_the_page_and_the_download_still_work_for_anyone_with_the_link(): void
    {
        $this->signInAs('Admin');
        $path = $this->uploadedPdf();
        $this->saveBrochure(['brochure_file' => $path, 'brochure_in_header' => '0', 'brochure_in_menu' => '0']);

        $this->getJson('/api/v1/layout')->assertJsonPath('brochure.in_header', false)->assertJsonPath('brochure.in_menu', false)->assertJsonPath('brochure.label', 'Brochure');
        $this->assertContains('/brochure', $this->getJson('/api/v1/seo/paths')->json());
        $this->get('/api/v1/brochure/download')->assertOk();
    }

    public function test_the_switches_are_on_the_brochure_tab_with_their_explanation(): void
    {
        $this->signInAs('Admin');

        $this->get('/admin/site-settings?tab=brochure')->assertOk()
            ->assertSee('Where it shows')
            ->assertSee('Show in the top bar (header)')
            ->assertSee('Show in the slide-out menu (sidebar)');
    }

    public function test_the_download_is_404_without_a_pdf_and_never_serves_another_file(): void
    {
        $this->get('/api/v1/brochure/download')->assertNotFound();

        // a value that was written to the table by hand, not through the form
        Storage::disk('public')->put('branding/logo.png', 'x');
        Setting::put('brochure_file', 'branding/logo.png', 'brochure');
        $this->get('/api/v1/brochure/download')->assertNotFound();
        $this->getJson('/api/v1/layout')->assertJsonPath('brochure', null);
    }
}
