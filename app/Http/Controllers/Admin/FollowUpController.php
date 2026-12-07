<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FollowUpController extends Controller
{
    public function index(Request $request)
    {
        $mine = $request->query('who', 'mine') === 'mine';
        $base = fn () => FollowUp::open()
            ->with(['lead:id,reference,name,company,phone,status', 'customer:id,name,phone', 'user:id,name'])
            ->when($mine, fn ($q) => $q->where('user_id', $request->user()->id))
            ->orderBy('due_at');

        return view('admin.followups.index', [
            'overdue' => $base()->where('due_at', '<', now()->startOfDay())->get(),
            'today' => $base()->whereBetween('due_at', [now()->startOfDay(), now()->endOfDay()])->get(),
            'upcoming' => $base()->where('due_at', '>', now()->endOfDay())->limit(50)->get(),
            'done' => FollowUp::whereNotNull('done_at')->with(['lead:id,reference,name', 'user:id,name'])
                ->when($mine, fn ($q) => $q->where('user_id', $request->user()->id))
                ->latest('done_at')->limit(15)->get(),
            'mine' => $mine,
        ]);
    }

    public function store(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'due_date' => 'required|date|after_or_equal:today',
            'due_time' => 'nullable|date_format:H:i',
            'channel' => ['required', Rule::in(array_keys(FollowUp::CHANNELS))],
            'note' => 'nullable|string|max:255',
            'user_id' => ['nullable', Rule::exists('users', 'id')],
        ]);

        $lead->followUps()->create([
            'customer_id' => $lead->customer_id,
            'user_id' => $data['user_id'] ?? $lead->assigned_to ?? $request->user()->id,
            'created_by' => $request->user()->id,
            'due_at' => $data['due_date'].' '.($data['due_time'] ?? '10:00'),
            'channel' => $data['channel'],
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('status', 'Follow-up scheduled.');
    }

    public function complete(Request $request, FollowUp $followUp)
    {
        $data = $request->validate(['outcome' => 'nullable|string|max:255']);

        $followUp->update(['done_at' => now(), 'outcome' => $data['outcome'] ?? null]);

        if ($followUp->lead && filled($data['outcome'] ?? null)) {
            $followUp->lead->notes()->create([
                'user_id' => $request->user()->id,
                'body' => $followUp->channelLabel().' follow-up done: '.$data['outcome'],
            ]);
        }

        if ($followUp->lead && $followUp->lead->status === 'new') {
            $followUp->lead->update(['status' => 'contacted', 'contacted_at' => $followUp->lead->contacted_at ?? now()]);
        }

        return back()->with('status', 'Follow-up marked done.');
    }

    public function snooze(Request $request, FollowUp $followUp)
    {
        $days = (int) $request->validate(['days' => 'required|integer|in:1,2,7'])['days'];
        $followUp->update(['due_at' => $followUp->due_at->max(now())->addDays($days), 'reminded_at' => null]);

        return back()->with('status', "Moved {$days} ".($days === 1 ? 'day' : 'days').' later.');
    }

    public static function team()
    {
        return User::where('is_active', true)->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SALES])->orderBy('name')->get(['id', 'name']);
    }
}
