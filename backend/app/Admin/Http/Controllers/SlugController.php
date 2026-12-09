<?php

namespace App\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Web addresses ("slugs") and machine keys are made in ONE place, here, so the form and the server never disagree
 * (the browser asks this endpoint instead of having its own copy of the rules).
 */
class SlugController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $text = (string) $request->input('text', '');
        $value = $request->input('mode') === 'snake' ? Str::snake(Str::ascii($text)) : Str::slug($text);

        return response()->json(['value' => $value]);
    }
}
