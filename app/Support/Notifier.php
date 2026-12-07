<?php

namespace App\Support;

use App\Mail\CustomerNotice;
use App\Models\NotificationLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends customer and team notifications and logs every one (channel, time, success/failure —
 * requirements 13.4). WhatsApp goes through the WhatsApp Business (Cloud) API when an access
 * token, phone number ID and an approved template are set in Settings → WhatsApp API.
 */
class Notifier
{
    public static function email(?string $to, CustomerNotice $mail, string $event, ?Model $related = null): bool
    {
        if (! $to || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            Mail::to($to)->send($mail);
            self::log('email', $to, $mail->subjectLine, $event, $related, 'sent');

            return true;
        } catch (Throwable $e) {
            self::log('email', $to, $mail->subjectLine, $event, $related, 'failed', $e->getMessage());

            return false;
        }
    }

    /**
     * Template message on WhatsApp (e.g. "reply_received" with the customer name and a link).
     *
     * @param  list<string>  $params  body variables {{1}}, {{2}}… of the approved template
     */
    public static function whatsapp(?string $phone, string $template, array $params, string $event, ?Model $related = null): bool
    {
        $settings = app(Settings::class);
        $token = (string) config('services.whatsapp.token'); // secret: .env WHATSAPP_API_TOKEN, never in the database
        $numberId = (string) $settings->get('wa_api_phone_id');
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($settings->get('wa_api_enabled') !== '1' || $token === '' || $numberId === '' || $template === '' || strlen($digits) < 10) {
            return false;
        }
        if (strlen($digits) === 10) {
            $digits = '91'.$digits;
        }

        try {
            $response = Http::withToken($token)->timeout(10)->post("https://graph.facebook.com/v20.0/{$numberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $digits,
                'type' => 'template',
                'template' => [
                    'name' => $template,
                    'language' => ['code' => (string) $settings->get('wa_api_language', 'en')],
                    'components' => [['type' => 'body', 'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => Str::limit((string) $p, 900)], $params)]],
                ],
            ]);
            $ok = $response->successful();
            self::log('whatsapp', '+'.$digits, $template, $event, $related, $ok ? 'sent' : 'failed', $ok ? null : Str::limit($response->body(), 480));

            return $ok;
        } catch (Throwable $e) {
            self::log('whatsapp', '+'.$digits, $template, $event, $related, 'failed', $e->getMessage());

            return false;
        }
    }

    /** Emails of the team who should hear about a customer message. */
    public static function teamEmails(?int $assignedTo = null): array
    {
        $settings = app(Settings::class);
        $list = collect(explode(',', (string) $settings->get('lead_notify_emails', $settings->get('email_sales'))));
        if ($assignedTo && ($user = \App\Models\User::find($assignedTo))) {
            $list->prepend($user->email);
        }

        return $list->map(fn ($e) => trim($e))->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))->unique()->values()->all();
    }

    private static function log(string $channel, string $to, ?string $subject, string $event, ?Model $related, string $status, ?string $error = null): void
    {
        rescue(fn () => NotificationLog::create([
            'channel' => $channel,
            'recipient' => Str::limit($to, 190, ''),
            'subject' => $subject ? Str::limit($subject, 190, '') : null,
            'event' => $event,
            'related_type' => $related ? $related::class : null,
            'related_id' => $related?->getKey(),
            'status' => $status,
            'error' => $error ? Str::limit($error, 490, '') : null,
            'created_at' => now(),
        ]), report: false);
    }
}
