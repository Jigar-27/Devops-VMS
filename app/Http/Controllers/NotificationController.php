<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Get all unread notifications for the logged-in assistant
     */
    public function index()
    {
        $user = Auth::user();

        // Only assistants can view notifications
        if (!$user || !$user->hasRole('ASSISTANT')) {
            return response()->json([
                'notifications' => [],
                'count' => 0,
            ]);
        }

        $notifications = $user->unreadNotifications; // Only unread
        $count = $notifications->count();

        return response()->json([
            'notifications' => $notifications,
            'count' => $count,
        ]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllRead()
    {
        $user = Auth::user();

        if ($user && $user->hasRole('ASSISTANT')) {
            $user->unreadNotifications->markAsRead();
        }

        return redirect()->back()->with('success', 'All notifications marked as read.');
    }

    public function redirectFromNotification(Request $request)
    {
        if ($request->notification) {
            \Illuminate\Notifications\DatabaseNotification::where('id', $request->notification)
                ->update(['read_at' => now()]);
        }

        return redirect()->route('visits.visits', [
            'highlight' => $request->highlight
        ]);
    }
}
