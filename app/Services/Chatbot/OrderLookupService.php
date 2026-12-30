<?php

namespace App\Services\Chatbot;

use App\Models\Admin\Orders;
use App\Services\OrderAccess;
use Illuminate\Support\Facades\DB;

class OrderLookupService
{
    // Saved by the admin panel when Parcelforce returns no real tracking number
    const PLACEHOLDER_TRACKING = '123456';

    /**
     * Find the order for an exact order number and the email or phone on it.
     * Only orders with an email are returned, because the code is emailed.
     */
    public function findForGuest($number, $contact)
    {
        $number = $this->normaliseNumber($number);
        $numbers = ctype_digit($number) ? [$number, 'PSW-' . $number] : [$number];

        return Orders::whereIn('prefix_id', $numbers)->orderBy('id', 'desc')->get()
            ->first(function ($order) use ($contact) {
                return filter_var($order->customer_email, FILTER_VALIDATE_EMAIL)
                    && $this->contactMatches($order, $contact);
            });
    }

    public function normaliseNumber($number)
    {
        return strtoupper(preg_replace('/[\s#]+/', '', $number));
    }

    public function forCustomer($user)
    {
        $orders = OrderAccess::limitToOwner(Orders::query(), $user)
            ->whereNotNull('orders.prefix_id')
            ->orderBy('id', 'desc')->limit(10)->get();

        return $this->present($orders);
    }

    public function forGuest($orderId)
    {
        return $this->present(Orders::where('id', $orderId)->get())->first();
    }

    /**
     * Only what the customer needs: no name, address, phone, email or payment details.
     */
    private function present($orders)
    {
        $items = DB::table('order_products')
            ->select(['order_id', 'product_title', 'size_title', 'color', 'quantity', 'status', 'shipment_tracking', 'shipping_gateway'])
            ->whereIn('order_id', $orders->pluck('id'))
            ->whereNull('deleted_at')
            ->orderBy('id')->get()->groupBy('order_id');

        return $orders->map(function ($order) use ($items) {
            $lines = $items->get($order->id, collect());
            $status = Orders::getStatuses($order->status ?: 'pending');

            $tracking = $lines->map(function ($line) {
                return $this->tracking($line->shipping_gateway, $line->shipment_tracking);
            })->push($this->tracking($order->shipping_gateway, $order->shipment_tracking))
                ->filter()->unique('number')->values();

            return [
                'number' => $order->prefix_id,
                'date' => $order->created ? date('j M Y', strtotime($order->created)) : null,
                'status' => $status['label'],
                'message' => $status['message'],
                'delivery' => preg_match('/^(collect|pickup)/i', (string) $order->shipping_gateway) ? $order->shipping_gateway : null,
                'tracking' => $tracking,
                'items' => $lines->map(function ($line) {
                    return [
                        'title' => $line->product_title,
                        'size' => $line->size_title,
                        'colour' => explode('|', (string) $line->color)[0],
                        'quantity' => (int) $line->quantity,
                        'status' => $line->status ?: 'Pending',
                    ];
                })->values(),
            ];
        });
    }

    private function tracking($gateway, $number)
    {
        $number = trim((string) $number);
        if ($number === '' || $number === self::PLACEHOLDER_TRACKING) {
            return null;
        }
        $names = ['dpd' => 'DPD', 'parcelforce' => 'Parcelforce'];

        return ['courier' => $names[strtolower((string) $gateway)] ?? 'Courier', 'number' => $number];
    }

    private function contactMatches($order, $contact)
    {
        $contact = trim($contact);
        if (strpos($contact, '@') !== false) {
            return strcasecmp(trim($order->customer_email), $contact) === 0;
        }

        // Compare the last 10 digits, so 07..., +447... and 00447... are the same
        $given = preg_replace('/\D/', '', $contact);
        $saved = preg_replace('/\D/', '', (string) $order->customer_phone);

        return strlen($given) >= 10 && strlen($saved) >= 10 && substr($given, -10) === substr($saved, -10);
    }
}
