<?php

namespace App\Admin\Support;

use Illuminate\Http\JsonResponse;

/**
 * The one place that creates toast messages (the small notices in the corner of the admin).
 *
 *  - Toast::success('Saved') queues a toast for the next page (shown after a redirect).
 *  - Toast::created/saved/deleted/bulkDeleted use the wording in lang/en/admin.php, so every resource says the same thing.
 *  - Toast::json() answers an AJAX call (the browser shows it straight away).
 */
class Toast
{
    public const SESSION_KEY = 'admin.toasts';

    public static function success(string $title, ?string $body = null, bool $persistent = false): void
    {
        self::flash('success', $title, $body, $persistent);
    }

    public static function warning(string $title, ?string $body = null, bool $persistent = false): void
    {
        self::flash('warning', $title, $body, $persistent);
    }

    public static function danger(string $title, ?string $body = null, bool $persistent = false): void
    {
        self::flash('danger', $title, $body, $persistent);
    }

    public static function info(string $title, ?string $body = null, bool $persistent = false): void
    {
        self::flash('info', $title, $body, $persistent);
    }

    public static function flash(string $type, string $title, ?string $body = null, bool $persistent = false): void
    {
        session()->push(self::SESSION_KEY, self::make($type, $title, $body, $persistent));
    }

    /** @return array{type: string, title: string, body: ?string, persistent: bool} */
    public static function make(string $type, string $title, ?string $body = null, bool $persistent = false): array
    {
        return compact('type', 'title', 'body', 'persistent');
    }

    /** Toasts waiting for this page (read once). @return list<array<string, mixed>> */
    public static function pull(): array
    {
        return array_values((array) session()->pull(self::SESSION_KEY, []));
    }

    /** A JSON answer that makes the browser show a toast. */
    public static function json(string $type, string $title, ?string $body = null, bool $persistent = false, array $extra = [], int $status = 200): JsonResponse
    {
        return response()->json(['toast' => self::make($type, $title, $body, $persistent)] + $extra, $status);
    }

    // ---- the standard CRUD messages -----------------------------------------------------------------------------

    public static function created(string $label): void
    {
        self::success(__('admin.created', ['label' => ucfirst($label)]));
    }

    public static function saved(string $label): void
    {
        self::success(__('admin.saved', ['label' => ucfirst($label)]));
    }

    public static function deleted(string $label): void
    {
        self::success(__('admin.deleted', ['label' => ucfirst($label)]));
    }

    public static function bulkDeleted(int $count, string $labels): void
    {
        self::success(__('admin.bulk_deleted', ['count' => $count, 'labels' => $labels]));
    }

    public static function denied(): void
    {
        self::warning(__('admin.denied'));
    }
}
