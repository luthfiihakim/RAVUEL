<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'unread' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = ($data['unread'] ?? false) ? $request->user()->unreadNotifications() : $request->user()->notifications();

        return NotificationResource::collection($query->paginate((int) ($data['per_page'] ?? 15))->withQueryString())
            ->additional(['meta_unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function read(Request $request, string $notification): NotificationResource
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();

        return new NotificationResource($item->refresh());
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'All notifications marked as read.']);
    }
}
