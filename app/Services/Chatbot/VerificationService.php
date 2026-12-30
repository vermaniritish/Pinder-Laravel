<?php

namespace App\Services\Chatbot;

use App\Libraries\General;
use App\Models\ChatbotVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One time codes that prove a guest owns the email address on an order.
 */
class VerificationService
{
    const EXPIRES_MINUTES = 10;
    const MAX_ATTEMPTS = 5;
    const EMAILS_PER_HOUR = 5;

    /**
     * Start a check. A row is made even when no order matched, so that every later
     * step behaves the same and never reveals whether the order exists.
     *
     * @return int id to keep in the session
     */
    public function start($order)
    {
        ChatbotVerification::where('expires_at', '<', now()->subDay())->delete();

        $code = (string) random_int(100000, 999999);
        $row = ChatbotVerification::create([
            'order_id' => $order ? $order->id : null,
            'code_hash' => $this->hash($code),
            'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
            'created_at' => now(),
        ]);

        if ($order) {
            $email = $order->customer_email;
            $number = $order->prefix_id;
            // Sent after the reply, so the response time does not reveal a match either
            app()->terminating(function () use ($email, $number, $code) {
                $this->send($email, $number, $code);
            });
        }

        return $row->id;
    }

    /**
     * @return int|null the order id when the code is right
     */
    public function check($id, $code)
    {
        return DB::transaction(function () use ($id, $code) {
            // Locked, so parallel requests can not get extra attempts
            $row = ChatbotVerification::where('id', $id)->lockForUpdate()->first();
            if (!$row || $row->used_at || $row->expires_at->isPast() || $row->attempts >= self::MAX_ATTEMPTS) {
                return null;
            }

            $row->attempts++;
            $ok = hash_equals($row->code_hash, $this->hash($code)) && $row->order_id;
            if ($ok) {
                $row->used_at = now();
            }
            $row->save();

            return $ok ? $row->order_id : null;
        });
    }

    private function send($email, $number, $code)
    {
        // Stops one inbox being flooded through several orders
        $key = 'chatbot-email:' . sha1(strtolower($email));
        if (RateLimiter::tooManyAttempts($key, self::EMAILS_PER_HOUR)) {
            return;
        }
        RateLimiter::hit($key, 3600);

        try {
            $sent = General::sendTemplateEmail($email, 'order-tracking-code', [
                '{order_id}' => e($number),
                '{verification_code}' => $code,
            ]);
            if (!$sent) {
                Log::error('Chatbot: tracking code email was not sent for order ' . $number);
            }
        } catch (\Throwable $e) {
            Log::error('Chatbot: tracking code email failed for order ' . $number . ': ' . $e->getMessage());
        }
    }

    private function hash($code)
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
