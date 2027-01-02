<?php
namespace App\Http\Controllers;

use App\Libraries\General;
use App\Libraries\SMSGateway;
use App\Libraries\PayPal;
use App\Models\Admin\OrderProductRelation;
use App\Models\Admin\Orders;
use App\Models\Admin\Wallet;
use App\Models\Admin\Users;
use App\Models\Admin\GiftVoucher;
use App\Models\Admin\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayPalController extends Controller
{
    protected $payPalService;

    public function __construct(PayPal $payPalService)
    {
        $this->payPalService = $payPalService;
    }

    public function createOrder(Request $request)
    {
        if($request->get('wallet_id'))
        {
            $wallet = Wallet::where( 'payment_token', General::decrypt($request->get('wallet_id')) )->where('payment_status', 'pending')->limit(1)->first();
            if($wallet)
            {
                $amount = $wallet->amount;
                $amount = round($amount, 2);
                $order = $this->payPalService->createOrder($request->get('voucher_id'), $amount, 'WALLET-' . $wallet->id);
                if($order && is_array($order) && isset($order['status']) && !$order['status'])
                {
                    return response()->json(['status'=> false, 'message' => $order['message']]);
                }
                elseif($order && $order->result && $order->result->id && $wallet)
                {
                    $wallet->paypal_payment_data = $order->result->id;
                    $wallet->save();
                    return response()->json($order);
                }
                else
                {
                    return response()->json(['status'=> false]);
                }
            }
            else 
            {
                return response()->json(['status'=> false]);
            }
        }
        elseif($request->get('voucher_id'))
        {
            $booking = GiftVoucher::select(['id', 'paypal_payment_data', 'pay_details'])->where('id', General::decrypt($request->get('voucher_id')) )->limit(1)->first();
            $payable = json_decode($booking->pay_details, true);
            $amount = $payable['pay'] >= 1 ? $payable['pay'] : 1;
            $amount = round($amount, 2);
            $order = $this->payPalService->createOrder($request->get('voucher_id'), $amount, 'GIFT-' . $booking->id);
            if($order && is_array($order) && isset($order['status']) && !$order['status'])
            {
                return response()->json(['status'=> false, 'message' => $order['message']]);
            }
            elseif($order && $order->result && $order->result->id && $booking)
            {
                $booking->paypal_payment_data = $order->result->id;
                $booking->save();
                return response()->json($order);
            }
            else
            {
                return response()->json(['status'=> false]);
            }
        }
        else
        {
            $booking = Orders::where('prefix_id', (string) $request->get('id'))->limit(1)->first();
            // The amount always comes from the saved order, never from the browser
            $amount = $booking ? $this->payableAmount($booking) : 0;
            if(!$booking || $booking->paid || $amount <= 0)
            {
                return response()->json(['status'=> false, 'message' => 'This order can not be paid.']);
            }
            $order = $this->payPalService->createOrder($request->get('id'), $amount, $booking->prefix_id);
            if($order && is_array($order) && isset($order['status']) && !$order['status'])
            {
                return response()->json(['status'=> false, 'message' => $order['message']]);
            }
            elseif($order && $order->result && $order->result->id && $booking)
            {
                $booking->paypal_payment_data = $order->result->id;
                $booking->save();
                return response()->json($order);
            }
            else
            {
                return response()->json(['status'=> false]);
            }
        }
    }

    public function captureOrder(Request $request)
    {
        if($request->get('wallet_id'))
        {
            return $this->processCapturedWallet($request);
        }
        elseif($request->get('voucher_id'))
        {
            return $this->processCapturedGiftCard($request);
        }
        else
        {
            return $this->processCapturedOrder($request);
        }
    }

    public function processCapturedWallet(Request $request)
    {
        $orderId = $request->input('wallet_id');
        $capture = $this->payPalService->captureOrder($orderId);
        $order = Wallet::where('paypal_payment_data', $orderId)->limit(1)->first();
        if($capture  && is_array($capture) && isset($capture['status']) && !$capture['status'])
        {
            return response()->json(['status'=> false, 'message' => $capture['message']]);
        }
        elseif($capture && $capture->result && in_array($capture->result->status, ['APPROVED', 'COMPLETED']))
        {
            $order->paypal_payment_data = json_encode($capture->result);
            $order->payment_status = 'paid';
            $order->payment_token = null;
            $order->save();

            $user = Users::find($order->user_id);
            $user->wallet = $user->wallet + $order->amount;
            $user->save();
            return response()->json(['status' => true, 'id' => $order->id]);
        }
        else
        {
            return response()->json(['status' => false]);
        }
    }

    public function processCapturedGiftCard(Request $request)
    {
        $orderId = $request->input('voucher_id');
        $capture = $this->payPalService->captureOrder($orderId);
        $order = GiftVoucher::where('paypal_payment_data', $orderId)->limit(1)->first();
        if($capture  && is_array($capture) && isset($capture['status']) && !$capture['status'])
        {
            return response()->json(['status'=> false, 'message' => $capture['message']]);
        }
        elseif($capture && $capture->result && in_array($capture->result->status, ['APPROVED', 'COMPLETED']))
        {
            $randomLength = 10;           // random number size: 8 digits
            $prefix = Settings::get('gift_card_prefix');
            do {
                $randomNumber = mt_rand(
                    pow(10, $randomLength - 1),
                    pow(10, $randomLength) - 1
                );

                $couponCode = $prefix . $randomNumber;
                $exists = GiftVoucher::where('code', $couponCode)->where('status', 'paid')->exists();

            } while ($exists); // repeat until UNIQUE
            $order->code =  $couponCode;
            $order->paypal_payment_data = json_encode($capture->result);
            $order->status = 'paid';
            if($order->save())
            {
                $appliedWallet = $order->pay_details ? json_decode($order->pay_details, true) : null;
                if($appliedWallet && $appliedWallet['applied'] > 0) {
                    $user = Users::find($order->user_id);
                    $user->wallet = $user->wallet - $appliedWallet['applied'];
                    $user->save();
                    Wallet::create([
                        'user_id' => $user->id,
                        'amount' => -$appliedWallet['applied'],
                        'mode' => 'deduct',
                        'payment_status' => 'paid'
                    ]);
                }

                General::sendTemplateEmail( 
                    $order->user && $order->user->email ? $order->user->email : $order->sender_email, 
                    'gift-card-order-placed',
                    [
                        "{order_id}" => $order->order_id,
                        "{code}" => $order->code,
                        "{sender_name}" => $order->sender_name,
                        "{sender_email}" => $order->sender_email,
                        "{sender_mobile}" => $order->sender_mobile,
                        "{amount}" => $order->amount,
                        "{receiver_name}" => $order->receiver_name,
                        "{receiver_email}" => $order->receiver_email,
                        "{receiver_mobile}" => $order->receiver_mobile,
                        "{message}" =>  $order->message
                    ]
                );

                if($order->delivery_mode == 'SMS' || $order->delivery_mode == 'BOTH')
                {
                    SMSGateway::send($order->receiver_mobile, "Congratulations! A Pinder Gift Card sent by {$order->sender_name}. Code is {$order->code}");
                }

                if($order->delivery_mode == 'Email' || $order->delivery_mode == 'BOTH')
                {
                    General::sendTemplateEmail( 
                        $order->user && $order->user->email ? $order->user->email : $order->sender_email, 
                        'gift-card',
                        [
                            "{order_id}" => $order->order_id,
                            "{code}" => $order->code,
                            "{sender_name}" => $order->sender_name,
                            "{sender_email}" => $order->sender_email,
                            "{sender_mobile}" => $order->sender_mobile,
                            "{amount}" => $order->amount,
                            "{receiver_name}" => $order->receiver_name,
                            "{receiver_email}" => $order->receiver_email,
                            "{receiver_mobile}" => $order->receiver_mobile,
                            "{message}" =>  $order->message
                        ]
                    );
                }
            }

            return response()->json(['status' => true, 'id' => $order->id]);
        }
        else
        {
            return response()->json(['status' => false]);
        }
    }

    public function processCapturedOrder(Request $request){
        $manual = $request->get('wallet');
        $orderId = $request->input('orderId');
        if($manual)
        {
            $payment = $this->payFromWallet($request, $orderId);
            if(!$payment['status'])
            {
                return response()->json($payment);
            }
            $order = $payment['order'];
            $this->markReceived($order);
            $this->notifyOrderPaid($order);
            return response()->json(['status' => true, 'id' => $order->prefix_id]);
        }
        else
        {
            $order = $this->findPayPalOrder($orderId);
            if(!$order)
            {
                return response()->json(['status'=> false, 'message' => 'This order can not be paid.']);
            }
            // The webhook can be faster than the browser
            if($order->paid)
            {
                return response()->json(['status' => true, 'id' => $order->prefix_id]);
            }
            // Check the wallet part before any money is taken from PayPal
            if($order->wallet_applied > 0)
            {
                $balance = Users::where('id', $order->customer_id)->value('wallet');
                if(round((float) $balance, 2) < round((float) $order->wallet_applied, 2))
                {
                    return response()->json(['status'=> false, 'message' => 'Insufficient balance in your wallet.']);
                }
            }
            $capture = $this->payPalService->captureOrder($orderId);
            if(is_array($capture))
            {
                // It may already be captured by an earlier request that lost its connection
                $error = $capture;
                $capture = $this->payPalService->getOrder($orderId);
                if(is_array($capture) || ($capture->result->status ?? null) != 'COMPLETED')
                {
                    return response()->json($error);
                }
            }

            if(($capture->result->status ?? null) != 'COMPLETED')
            {
                return response()->json(['status' => false]);
            }
            if(!$this->confirmOrder($order->id, $capture->result))
            {
                return response()->json(['status' => false, 'message' => 'We received your payment but could not confirm the order. Please do not pay again and contact us with order no. ' . $order->prefix_id . '.']);
            }
            return response()->json(['status' => true, 'id' => $order->prefix_id]);
        }
    }

    /**
    * Called by PayPal when a payment is taken, even if the customer lost the connection.
    * Any response other than 2xx makes PayPal send the event again later.
    */
    public function webhook(Request $request)
    {
        if(!config('paypal.webhook_id'))
        {
            Log::error('PayPal webhook received but PAYPAL_WEBHOOK_ID is not set.');
            return response()->json(['status' => false], 500);
        }

        $event = json_decode($request->getContent());
        if(!is_object($event) || !$request->header('PAYPAL-TRANSMISSION-SIG'))
        {
            return response()->json(['status' => false], 400);
        }

        $verified = $this->payPalService->verifyWebhook([
            'auth_algo' => $request->header('PAYPAL-AUTH-ALGO'),
            'cert_url' => $request->header('PAYPAL-CERT-URL'),
            'transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'),
            'transmission_sig' => $request->header('PAYPAL-TRANSMISSION-SIG'),
            'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
        ], $request->getContent());
        if(!$verified)
        {
            return response()->json(['status' => false], $verified === null ? 500 : 400);
        }

        if(($event->event_type ?? null) != 'PAYMENT.CAPTURE.COMPLETED')
        {
            return response()->json(['status' => true]);
        }

        $payPalId = $event->resource->supplementary_data->related_ids->order_id ?? null;
        $order = $this->findPayPalOrder($payPalId);
        if(!$order)
        {
            // Gift vouchers and wallet top ups are not handled here
            Log::warning('PayPal webhook: no shop order found for PayPal order ' . $payPalId);
            return response()->json(['status' => true]);
        }

        if(!$order->paid)
        {
            $payment = $this->payPalService->getOrder($payPalId);
            if(is_array($payment))
            {
                return response()->json(['status' => false], 500);
            }
            $this->confirmOrder($order->id, $payment->result);
        }

        return response()->json(['status' => true]);
    }

    /**
    * The PayPal order id is stored alone until the payment is confirmed, then inside the PayPal response.
    */
    protected function findPayPalOrder($payPalId)
    {
        if(!is_string($payPalId) || !preg_match('/^[A-Z0-9]+$/i', $payPalId))
        {
            return null;
        }
        return Orders::where('paypal_payment_data', $payPalId)
            ->orWhere(function($q) use ($payPalId) {
                $q->where('paid', 1)->where('paypal_payment_data', 'LIKE', '%"id":"' . $payPalId . '"%');
            })
            ->limit(1)
            ->first();
    }

    protected function payableAmount($order)
    {
        return round((float) $order->total_amount - (float) $order->wallet_applied, 2);
    }

    /**
    * To mark an order as paid from a PayPal order which is already captured.
    * Used by the browser and by the webhook. The order row is locked, so when both
    * arrive together the wallet, emails and SMS are still processed only once.
    */
    protected function confirmOrder($id, $payment)
    {
        $confirmed = false;
        $order = DB::transaction(function() use ($id, $payment, &$confirmed) {
            $order = Orders::where('id', $id)->lockForUpdate()->first();
            if(!$order || $order->paid)
            {
                return $order;
            }

            $amount = $payment->purchase_units[0]->payments->captures[0]->amount ?? null;
            if(($payment->status ?? null) != 'COMPLETED' || !$amount || $amount->currency_code != 'GBP' || round((float) $amount->value, 2) < $this->payableAmount($order))
            {
                Log::error('PayPal payment does not match the order ' . $order->prefix_id . ', please check it manually.', [
                    'paypal_id' => $payment->id ?? null,
                    'paypal_status' => $payment->status ?? null,
                    'captured' => $amount->value ?? null,
                    'expected' => $this->payableAmount($order)
                ]);
                return null;
            }

            $order->paypal_payment_data = json_encode($payment);
            $order->paid = 1;
            $this->markReceived($order);

            // Wallet only orders are already deducted in payFromWallet
            if($order->wallet_applied > 0) {
                $user = Users::where('id', $order->customer_id)->lockForUpdate()->first();
                $user->wallet = $user->wallet - $order->wallet_applied;
                $user->save();
                Wallet::create([
                    'user_id' => $user->id,
                    'amount' => -$order->wallet_applied,
                    'mode' => 'deduct',
                    'payment_status' => 'paid'
                ]);
            }

            $confirmed = true;
            return $order;
        });

        if($confirmed)
        {
            $this->notifyOrderPaid($order);
        }
        return $order ? true : false;
    }

    /**
    * Payment is done, so the order is received. Do not touch orders that already moved further.
    */
    protected function markReceived($order)
    {
        $markReceived = !$order->status || $order->status == 'pending';
        if($markReceived)
        {
            $order->status = 'received';
            $order->status_at = date('Y-m-d H:i:s');
        }
        if($order->save() && $markReceived)
        {
            $order->logStatusHistory('received', $order->id);
        }
    }

    /**
    * The order is already paid here, so a failed email or SMS must never fail the request.
    */
    protected function notifyOrderPaid($order)
    {
        try
        {
            // Blank request, listing reads page and sort from it
            $this->sendEmail(new Request(), $order->id);
        }
        catch(\Throwable $e)
        {
            Log::error('Order email failed for ' . $order->prefix_id . ': ' . $e->getMessage());
        }

        try
        {
                    $phone = preg_replace('/\D/', '', $order->customer_phone);
                    if(!$phone && $order->customer && $order->customer->phonenumber)
                    {
                        $phone = preg_replace('/\D/', '', $order->customer->phonenumber);
                    }
                    if($phone){
                        $sent = \App\Libraries\SMSGateway::send(
                            $phone,  
                            "Thank you for ordering with Pinder's Schoolwear. Your order no. is {$order->prefix_id}. Please check you Invoice at \n " . \App\Services\OrderAccess::signedInvoiceUrl($order->prefix_id)
                        );
                    }
        }
        catch(\Throwable $e)
        {
            Log::error('Order SMS failed for ' . $order->prefix_id . ': ' . $e->getMessage());
        }
    }

    /**
    * To pay the full order total from the wallet of the logged in customer.
    * Rows are locked so that the same balance can not be used twice.
    */
    protected function payFromWallet(Request $request, $orderId)
    {
        $sessionUser = $request->session()->get('user');
        if(!$sessionUser)
        {
            return ['status' => false, 'message' => 'Please login to pay from your wallet.'];
        }

        return DB::transaction(function() use ($sessionUser, $orderId) {
            $order = Orders::where('id', (int) $orderId)->where('customer_id', $sessionUser->id)->lockForUpdate()->first();
            if(!$order || $order->paid || ($order->status && $order->status != 'pending'))
            {
                return ['status' => false, 'message' => 'This order can not be paid.'];
            }

            $user = Users::where('id', $sessionUser->id)->lockForUpdate()->first();
            $total = round((float) $order->total_amount, 2);
            if(!$user || $total <= 0 || round((float) $user->wallet, 2) < $total)
            {
                return ['status' => false, 'message' => 'Insufficient balance in your wallet.'];
            }

            $user->wallet = round($user->wallet - $total, 2);
            $user->save();
            Wallet::create([
                'user_id' => $user->id,
                'amount' => -$total,
                'mode' => 'deduct',
                'payment_status' => 'paid'
            ]);

            $order->wallet_applied = $total;
            $order->paid = 1;
            $order->save();

            return ['status' => true, 'order' => $order];
        });
    }

    function sendEmail($request, $id)
	{
		$page = Orders::get($id);
		$where = ['order_products.order_id' => $page->id];
		$listing = OrderProductRelation::getListing($request, $where);
		$html = view(
            "admin/orders/pdf", 
            [
                'page' => $page,
                'listing' => $listing,
                'logo' => Settings::get('logo')
            ]
        )->render();
		$mpdf = new \Mpdf\Mpdf([
			'tempDir' => public_path('/uploads'),
			'mode' => 'utf-8', 
			'orientation' => 'P',
			'format' => [210, 297],
			'setAutoTopMargin' => true,
			'margin_left' => 0,'margin_right' => 0,'margin_top' => 0,'margin_bottom' => 0,'margin_header' => 0,'margin_footer' => 0
		]);
		$mpdf->showImageErrors = true;
		$mpdf->WriteHTML($html);
		$path = \App\Services\OrderAccess::pdfPath('Order-'.$page->prefix_id.'.pdf');
		$mpdf->Output($path, 'F');

		$codes = [
			'{order_id}' => $page->prefix_id,
		];
		if($page->customer_email)
		{
			General::sendTemplateEmail(
				$page->customer_email,
				'order-placed',
				$codes,
				file_exists($path) ? [$path] : 
                null
			);	
		}

		$notify = Settings::get('admin_notification_email');
		if($notify)
		{
			General::sendTemplateEmail(
				$notify,
				'order-placed',
				$codes,
				file_exists($path) ? [$path] : null
			);
		}
	}

    function successMsg(Request $request)
    {
        return view('message', [
            'orderId' => $request->get('id') 
        ]);
    }

    function errorMsg() 
    {
        return view('message', [
            'error' => true
        ]);
    }
}