<?php

namespace App\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The bell in the top bar. Notifications are Laravel database notifications (see App\Notifications\AdminNotice), so
 * a notice made anywhere in the app (a new lead, a follow-up that is due) shows up here without any admin code.
 */
class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = $user->notifications()->latest()->limit(30)->get()->map(fn ($n) => [
            'id' => $n->id,
            'title' => (string) ($n->data['title'] ?? ''),
            'body' => $n->data['body'] ?? null,
            'status' => (string) ($n->data['status'] ?? 'info'),
            'url' => $n->data['actions'][0]['url'] ?? null,
            'action' => $n->data['actions'][0]['label'] ?? null,
            'read' => $n->read_at !== null,
            'at' => $n->created_at?->diffForHumans(),
        ])->values();

        return response()->json(['unread' => $user->unreadNotifications()->count(), 'items' => $items]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->first()?->markAsRead();

        return response()->json(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['unread' => 0]);
    }

    public function clear(Request $request): JsonResponse
    {
        $request->user()->notifications()->delete();

        return response()->json(['unread' => 0]);
    }
}
