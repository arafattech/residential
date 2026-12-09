<?php

namespace App\Admin\Http\Controllers;

use App\Admin\Resources\JobApplicationResource;
use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Job applications are plain CRUD (ResourceController). The only extra thing is the CV download: CVs are private
 * (disk "local"), so they go through a route that checks who is asking, never through a public link.
 */
class JobApplicationController extends Controller
{
    public function cv(Request $request, JobApplication $application): StreamedResponse
    {
        // the same people who may open the applications may open their CVs: the list of roles is in the resource only
        abort_unless((new JobApplicationResource)->canAccess($request->user()), 403);

        $path = (string) $application->cv_path;
        abort_unless($path !== '' && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $application->cv_name ?: basename($path));
    }
}
