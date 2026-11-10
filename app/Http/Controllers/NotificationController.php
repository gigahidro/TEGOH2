<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Get latest notifications for the authenticated user.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'notifications' => [],
                'unread_count' => 0,
            ]);
        }

        $notifications = $user->notifications()
            ->latest()
            ->take(20)
            ->get()
            ->map(function ($notification) {
                $notification->formatted_created_at = $notification->created_at ? $notification->created_at->diffForHumans() : '';
                
                // Sanitize legacy or misconfigured action_url
                $data = $notification->data;
                if (is_array($data) && isset($data['action_url']) && str_starts_with($data['action_url'], '/student/booking/')) {
                    $data['action_url'] = str_replace('/student/booking/', '/booking/', $data['action_url']);
                    $notification->data = $data;
                }
                
                return $notification;
            });

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(Request $request, $id)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['status' => 'error'], 401);
        }

        $notification = $user->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json([
            'status' => 'success',
            'success' => true,
        ]);
    }

    /**
     * Mark all unread notifications for the user as read.
     */
    public function markAllAsRead(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['status' => 'error'], 401);
        }

        $user->unreadNotifications->markAsRead();

        return response()->json([
            'status' => 'success',
            'success' => true,
        ]);
    }

    // Aliases for compatibility
    public function read(Request $request, string $id)
    {
        return $this->markAsRead($request, $id);
    }

    public function readAll(Request $request)
    {
        return $this->markAllAsRead($request);
    }
}
