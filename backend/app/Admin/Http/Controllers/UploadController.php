<?php

namespace App\Admin\Http\Controllers;

use App\Admin\Access;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Every file picked in a form (pictures, videos, logos) is uploaded here at once and the form keeps only the stored
 * path. So an upload works the same in a plain field, in a repeater item and in a builder block.
 */
class UploadController extends Controller
{
    /** Folders on the public disk a form may write to. */
    public const DIRECTORIES = ['projects', 'news', 'team', 'pages', 'home', 'seo', 'videos', 'branding', 'documents'];

    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(Access::can($request->user(), 'uploads.use'), 403);

        $directory = in_array($request->input('directory'), self::DIRECTORIES, true) ? $request->input('directory') : 'projects';

        $rules = match ($request->input('kind')) {
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/webm', 'max:51200'],
            'file' => ['required', 'file', 'mimes:svg,png,webp,jpg,jpeg,gif', 'max:5120'],
            'document' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:25600'],
            default => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,avif,svg,bmp', 'max:15360'],
        };
        $request->validate(['file' => $rules], [
            'file.mimes' => __('admin.upload_type'),
            'file.mimetypes' => __('admin.upload_type'),
            'file.max' => __('admin.upload_size'),
            'file.uploaded' => __('admin.upload_failed'),
        ]);

        $path = $request->file('file')->store($directory, 'public');

        return response()->json(['path' => $path, 'url' => Storage::disk('public')->url($path)]);
    }
}
