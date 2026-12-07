<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use Illuminate\Http\Request;

/** Every email / WhatsApp message the site sent, with success or the error (requirements 13.4). */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $logs = NotificationLog::query()
            ->when(in_array($request->query('channel'), ['email', 'whatsapp'], true), fn ($q) => $q->where('channel', $request->query('channel')))
            ->when($request->query('status') === 'failed', fn ($q) => $q->where('status', 'failed'))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('recipient', 'like', "%{$term}%")->orWhere('subject', 'like', "%{$term}%")))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.notifications.index', ['logs' => $logs, 'failed' => NotificationLog::where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->count()]);
    }
}
