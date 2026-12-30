<?php

namespace App\Services;

use App\Models\Admin\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Decides which orders a website customer may see, and where order PDFs live.
 */
class OrderAccess
{
    /**
     * The logged in customer, read fresh so a disabled account loses access.
     */
    public static function sessionUser(Request $request)
    {
        $user = $request->session()->get('user');

        return $user ? Users::where('id', $user->id)->where('status', 1)->first() : null;
    }

    /**
     * Limit an orders query to the customer's own orders. The email only counts once
     * verified, otherwise anyone could register with someone else's address.
     */
    public static function limitToOwner($query, $user)
    {
        return $query->where(function ($q) use ($user) {
            $q->where('orders.customer_id', $user->id);
            if ($user->verified_at && $user->email) {
                $q->orWhere('orders.customer_email', $user->email);
            }
        });
    }

    /**
     * Invoice link for messages sent to the customer. Works without login, can not be guessed.
     */
    public static function signedInvoiceUrl($orderNumber)
    {
        return url(URL::temporarySignedRoute(
            'admin.orders.download',
            now()->addDays(30),
            ['id' => $orderNumber],
            false
        ));
    }

    /**
     * Order PDFs hold personal details, so they are kept outside the public folder.
     */
    public static function pdfPath($fileName)
    {
        $folder = storage_path('app/orders');
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        return $folder . '/' . basename($fileName);
    }

    public static function pdfResponse($path)
    {
        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
