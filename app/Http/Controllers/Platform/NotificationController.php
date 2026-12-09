<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Support\NotificationText;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Every in-app notification sent anywhere on the platform: who got it, in which nursery, and whether it was read. */
class NotificationController extends Controller
{
    /** The nursery an event happened in, kept inside the payload since the notifications table has no column for it. */
    private const NURSERY_OF_ROW = "json_extract(notifications.data, '$.nursery_id')";

    public function index(Request $request)
    {
        $nursery = $request->input('nursery');
        $rows = DB::table('notifications')
            ->join('users', 'users.id', '=', 'notifications.notifiable_id')
            ->where('notifications.notifiable_type', (new User)->getMorphClass())
            ->when($nursery === 'none', fn ($query) => $query->whereNull(DB::raw(self::NURSERY_OF_ROW)))
            ->when($nursery !== null && $nursery !== 'none' && $nursery !== '', fn ($query) => $query->whereRaw(self::NURSERY_OF_ROW . ' = ?', [(int) $nursery]))
            ->when($request->input('search'), fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('users.name', 'like', "%{$search}%")
                ->orWhere('users.email', 'like', "%{$search}%")))
            ->when($request->input('unread'), fn ($query) => $query->whereNull('notifications.read_at'))
            ->orderByDesc('notifications.created_at')
            ->select([
                'notifications.id', 'notifications.type', 'notifications.data', 'notifications.read_at', 'notifications.created_at',
                'users.name as recipient_name', 'users.email as recipient_email',
            ]);

        return view('platform.notifications', [
            'notifications' => $rows->paginate(25)->withQueryString()->through($this->present(...)),
            'nurseries' => Tenant::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** A sent notification next to its recipient, shaped for the page. */
    private function present(object $row): object
    {
        $data = json_decode((string) $row->data, true);

        return (object) [
            'text' => NotificationText::for(new DatabaseNotification([
                'id' => $row->id,
                'type' => $row->type,
                'data' => $data,
                'read_at' => $row->read_at,
                'created_at' => $row->created_at,
            ])),
            'kind' => $data['kind'] ?? '',
            'isUnread' => $row->read_at === null,
            'sentAt' => $row->created_at !== null ? Carbon::parse($row->created_at) : null,
            'nurseryId' => $data['nursery_id'] ?? null,
            'recipient' => (object) ['name' => $row->recipient_name, 'email' => $row->recipient_email],
        ];
    }
}
