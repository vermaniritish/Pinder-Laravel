<?php
// app/Services/PayPalService.php
namespace App\Libraries;

use PayPalCheckoutSdk\Core\PayPalHttpClient;
use PayPalCheckoutSdk\Core\SandboxEnvironment;
use PayPalCheckoutSdk\Core\ProductionEnvironment;
use PayPalCheckoutSdk\Orders\OrdersCreateRequest;
use PayPalCheckoutSdk\Orders\OrdersCaptureRequest;
use PayPalCheckoutSdk\Orders\OrdersGetRequest;
use PayPalHttp\HttpRequest;
use PayPalHttp\IOException;
use Illuminate\Support\Facades\Log;

class PayPal
{
    private $client;

    public function __construct()
    {
        $environment = config('paypal.settings.mode') === 'sandbox'
            ? new SandboxEnvironment(config('paypal.client_id'), config('paypal.secret'))
            : new ProductionEnvironment(config('paypal.client_id'), config('paypal.secret'));

        $this->client = new PayPalHttpClient($environment);
    }

    /**
    * $invoiceId is shown as the Invoice ID in PayPal and must be unique for every paid order
    */
    public function createOrder($orderId, $amount, $invoiceId)
    {
        try {
            $request = new OrdersCreateRequest();
            $request->prefer('return=representation');
            $request->body = [
                "intent" => "CAPTURE",
                "purchase_units" => [
                [
                    "custom_id" => $orderId,
                    "invoice_id" => $invoiceId,
                    "reference_id" =>  General::hash(),
                    "amount" =>  [
                    "currency_code" =>  "GBP",
                    "value" =>  $amount
                    ]
                ]
                ]
            ];

        
            $response = $this->client->execute($request);
            return $response;
        } catch (IOException $ex) {
            return $this->failed($ex);
        }
    }

    public function captureOrder($orderId)
    {
        try {
            $request = new OrdersCaptureRequest($orderId);
            $request->prefer('return=representation');
        
            $response = $this->client->execute($request);
            return $response;
        } catch (IOException $ex) {
            return $this->failed($ex);
        }
    }

    /**
    * To get the current state of an order from PayPal
    */
    public function getOrder($orderId)
    {
        try {
            return $this->client->execute(new OrdersGetRequest($orderId));
        } catch (IOException $ex) {
            return $this->failed($ex);
        }
    }

    /**
    * To check that a webhook was really sent by PayPal.
    * Returns true / false, or null when PayPal could not be asked.
    */
    public function verifyWebhook(array $headers, $rawEvent)
    {
        $request = new HttpRequest('/v1/notifications/verify-webhook-signature', 'POST');
        $request->headers['Content-Type'] = 'application/json';
        // The event must be sent back exactly as received, so it is not decoded and encoded again
        $request->body = substr(json_encode($headers + ['webhook_id' => config('paypal.webhook_id')]), 0, -1)
            . ',"webhook_event":' . $rawEvent . '}';

        try {
            $response = $this->client->execute($request);
            return ($response->result->verification_status ?? null) === 'SUCCESS';
        } catch (IOException $ex) {
            $this->failed($ex);
            return null;
        }
    }

    private function failed(IOException $ex)
    {
        Log::error('PayPal request failed: ' . $ex->getMessage());
        return ['status' => false, 'message' => 'Payment could not be completed. Please try again or contact us.'];
    }
}
