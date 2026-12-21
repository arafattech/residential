<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Cloudflare Turnstile: tells a visitor from a script before a public form is accepted (contact forms, project inquiry,
 * job application). It is checked only when TURNSTILE_SECRET is set, so a server without keys keeps working.
 *
 * The browser sends the one-time token it got from the widget as `captcha`. A token works once, so this runs first, before
 * the rest of the validation. If Cloudflare cannot be reached the answer is "try again" (422), never a server error.
 */
class Turnstile
{
    public static function enabled(): bool
    {
        return (bool) config('services.turnstile.secret');
    }

    /** @throws ValidationException when the visitor did not pass */
    public static function check(Request $request): void
    {
        if (! self::enabled()) {
            return;
        }

        $token = (string) $request->input('captcha');
        $ok = false;
        if ($token !== '' && strlen($token) <= 2048) {
            try {
                $r = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret'), 'response' => $token, 'remoteip' => $request->ip(),
                ]);
                $ok = $r->ok() && $r->json('success') === true;
            } catch (Throwable $e) {
                Log::warning('Turnstile could not be reached', ['error' => $e->getMessage()]);
            }
        }

        if (! $ok) {
            throw ValidationException::withMessages(['captcha' => 'Please confirm you are not a robot and try again.']);
        }
    }
}
