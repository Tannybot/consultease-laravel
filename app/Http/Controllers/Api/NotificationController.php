<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Auth\WebNotification;
use App\Services\RoleSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function fetch(Request $request)
    {
        $notifications = WebNotification::inbox($request->attributes->get('role_profile'))
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $unreadCount = 0;
        foreach ($notifications as $notice) {
            $notice->user_id = $request->attributes->get('role_profile')->account_email;
            $unreadCount += (int) !$notice->is_read;
        }

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications
        ]);
    }

    public function markAsRead(Request $request)
    {
        $request->validate([
            'id' => 'sometimes|required|integer|min:1',
            'through_id' => 'sometimes|required|integer|min:1',
        ]);
        $query = WebNotification::inbox($request->attributes->get('role_profile'))
            ->where('is_read', false);
        if ($request->has('id')) {
            $query->where('id', $request->input('id'));
        }
        if ($request->has('through_id')) {
            $query->where('id', '<=', $request->input('through_id'));
        }
        $query->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function log(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:150',
            'message' => 'required|string|max:1000'
        ]);

        DB::transaction(function () use ($request) {
            $profile = RoleSession::current(false, true);
            abort_unless($profile, 401);
            WebNotification::create([
                'user_id' => WebNotification::ownerKey($profile->account_email),
                'user_type' => $profile->getTable(),
                'title' => $request->input('title'),
                'message' => $request->input('message'),
                'is_read' => false,
            ]);
        });

        return response()->json(['success' => true]);
    }
}
