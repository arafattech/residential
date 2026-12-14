<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The brochure PDF uploaded in Admin > Site settings > Brochure. */
class BrochureController extends Controller
{
    /** The stored path of the PDF, or null when there is none (or the file is gone). */
    public static function path(?array $settings = null): ?string
    {
        $path = (string) (($settings ?? Setting::map())['brochure_file'] ?? '');
        $ok = $path !== ''
            && str_starts_with($path, 'documents/')
            && str_ends_with(strtolower($path), '.pdf')
            && Storage::disk('public')->exists($path);

        return $ok ? $path : null;
    }

    /** GET /api/v1/brochure/download: the PDF as a download (the browser saves it instead of opening it). */
    public function download(): StreamedResponse
    {
        $settings = Setting::map();
        $path = self::path($settings);
        abort_if($path === null, 404);

        $name = Str::slug(trim(($settings['site_name'] ?? '').' '.(trim((string) ($settings['brochure_label'] ?? '')) ?: 'Brochure'))) ?: 'brochure';

        return Storage::disk('public')->download($path, $name.'.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
