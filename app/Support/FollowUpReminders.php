<?php

namespace App\Support;

use App\Mail\FollowUpDigest;
use App\Models\FollowUp;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * One email per team member listing follow-ups that are due and haven't
 * been reminded yet. Safe to run every hour.
 */
class FollowUpReminders
{
    public static function send(): int
    {
        $due = FollowUp::open()->whereNull('reminded_at')->where('due_at', '<=', now()->endOfDay())
            ->whereNotNull('user_id')->with(['lead', 'customer'])->get()->groupBy('user_id');

        $sent = 0;
        foreach ($due as $userId => $items) {
            $user = User::where('is_active', true)->find($userId);
            if (! $user?->email) {
                continue;
            }

            try {
                Mail::to($user->email)->send(new FollowUpDigest($user, $items));
                FollowUp::whereIn('id', $items->pluck('id'))->update(['reminded_at' => now()]);
                $sent++;
            } catch (Throwable $e) {
                Log::warning('Follow-up reminder failed', ['user' => $user->email, 'error' => $e->getMessage()]);
            }
        }

        return $sent;
    }
}
