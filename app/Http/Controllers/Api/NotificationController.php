<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notifications = Notification::query()
            ->where('user_id', auth()->id())
            ->with(['vehicle', 'schedule'])
            ->when($request->boolean('unread_only'), fn ($query) => $query->where('dibaca', false))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return response()->json($notifications);
    }

    public function markRead(Notification $notification): JsonResponse
    {
        abort_unless(auth()->check() && $notification->user_id === auth()->id(), 403);
        $notification->update(['dibaca' => true]);

        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca.', 'data' => $notification]);
    }
}
