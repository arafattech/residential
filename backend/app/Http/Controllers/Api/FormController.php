<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactForm;
use App\Models\FormSubmission;
use App\Models\Lead;
use App\Support\LeadNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Website forms built in the admin: field list for the page, and the submit that creates a CRM lead. */
class FormController extends Controller
{
    /** GET /api/v1/forms/{key} */
    public function show(string $key)
    {
        $f = ContactForm::where('key', $key)->where('is_active', true)->firstOrFail();

        return response()->json([
            'key' => $f->key,
            'style' => $f->style,
            'submit_label' => $f->submit_label,
            'success_message' => $f->success_message ?: 'Thank you. We will be in touch shortly.',
            'fields' => collect($f->fields)->map(fn ($x) => [
                'key' => $x['key'], 'label' => $x['label'], 'type' => $x['type'] ?? 'text', 'required' => (bool) ($x['required'] ?? false),
                'placeholder' => $x['placeholder'] ?? '', 'hint' => $x['hint'] ?? '', 'column' => ($x['column'] ?? 'left') === 'right' ? 'right' : 'left',
            ])->values(),
        ]);
    }

    /** POST /api/v1/forms/{key}/submit */
    public function submit(Request $request, string $key)
    {
        $form = ContactForm::where('key', $key)->where('is_active', true)->firstOrFail();

        // Honeypot: real visitors never fill this hidden field.
        if ($request->filled('website')) {
            Log::warning('Honeypot field was filled, submission dropped', ['form' => $key, 'ip' => $request->ip(), 'agent' => Str::limit((string) $request->userAgent(), 100, ''), 'value' => Str::limit((string) $request->input('website'), 80, '')]);

            return response()->json(['ok' => true], 201);
        }
        $this->checkCaptcha($request);

        $fields = collect($form->fields);
        $rules = [];
        $names = [];
        foreach ($fields as $f) {
            $k = $f['key'];
            $names[$k] = $f['label'];
            $type = $f['type'] ?? 'text';
            $rules[$k] = [($f['required'] ?? false) ? 'required' : 'nullable', 'string', match ($type) {
                'email' => 'email:filter',
                'textarea' => 'max:3000',
                default => 'max:255',
            }];
            if ($type === 'email') {
                $rules[$k][] = 'max:160';
            }
            if ($type === 'tel') {
                $rules[$k][] = 'regex:/^[0-9+\-()\s.]{6,30}$/';
            }
        }
        $v = $request->validate($rules + ['page_url' => 'nullable|url|max:500', 'utm' => 'nullable|array'], [], $names);

        // copy the answers into the matching lead columns; anything else goes into the message
        $lead = ['type' => $form->lead_type, 'source' => 'website', 'status' => 'new', 'page_url' => $v['page_url'] ?? null, 'ip' => $request->ip(), 'utm' => $this->utm($request)];
        $extra = [];
        $lines = [];
        foreach ($fields as $f) {
            $val = trim((string) ($v[$f['key']] ?? ''));
            if ($val === '') {
                continue;
            }
            $lines[] = [$f['label'], $val];
            $col = $f['maps_to'] ?? '';
            if (array_key_exists($col, ContactForm::LEAD_FIELDS)) {
                $lead[$col] = $lead[$col] ?? $val;
            } else {
                $extra[] = "{$f['label']}: {$val}";
            }
        }
        $lead['name'] = $lead['name'] ?? 'Website visitor';
        if ($extra) {
            $lead['message'] = trim(($lead['message'] ?? '')."\n\n".implode("\n", $extra));
        }
        $created = Lead::create($lead);

        FormSubmission::create([
            'form_id' => $form->id, 'form_key' => $form->key, 'payload' => collect($v)->except(['page_url', 'utm'])->all(),
            'lead_id' => $created->id, 'page_url' => $v['page_url'] ?? null, 'ip' => $request->ip(),
        ]);
        LeadNotifier::notify($created, $form, $lines);

        return response()->json(['ok' => true, 'message' => $form->success_message ?: 'Thank you. We will be in touch shortly.'], 201);
    }

    /** Cloudflare Turnstile, only when a secret is configured (TURNSTILE_SECRET). */
    private function checkCaptcha(Request $request): void
    {
        $secret = config('services.turnstile.secret');
        if (! $secret) {
            return;
        }
        $token = (string) $request->input('captcha');
        $ok = false;
        if ($token !== '') {
            $r = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret, 'response' => $token, 'remoteip' => $request->ip(),
            ]);
            $ok = $r->ok() && $r->json('success') === true;
        }
        if (! $ok) {
            throw ValidationException::withMessages(['captcha' => 'Please confirm you are not a robot and try again.']);
        }
    }

    private function utm(Request $request): ?array
    {
        $u = collect((array) $request->input('utm'))->only(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'])
            ->map(fn ($x) => Str::limit((string) $x, 120, ''))->filter()->all();

        return $u ?: null;
    }
}
