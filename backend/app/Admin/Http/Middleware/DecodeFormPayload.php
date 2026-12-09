<?php

namespace App\Admin\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Admin forms can be big (a page with dozens of sections and items easily passes PHP's max_input_vars = 1000, and PHP
 * then silently drops the rest of the fields). So the browser sends the whole form as ONE json field (`_form`, see
 * forms.js) and this middleware turns it back into normal request input. Strings are trimmed and empty strings become
 * null, as Laravel does for a normal post.
 */
class DecodeFormPayload
{
    public function handle(Request $request, Closure $next)
    {
        $payload = $request->input('_form');
        if (is_string($payload) && $payload !== '') {
            $data = json_decode($payload, true);
            if (is_array($data)) {
                $request->request->remove('_form');
                $request->merge($this->clean($data));
            }
        }

        return $next($request);
    }

    private function clean(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->clean($value);
            } elseif (is_string($value)) {
                $value = trim($value);
                $data[$key] = $value === '' ? null : $value;
            }
        }

        return $data;
    }
}
