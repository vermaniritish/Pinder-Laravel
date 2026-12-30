<?php

namespace Tests\Feature;

use App\Http\Controllers\PayPalController;
use App\Libraries\PayPal;
use App\Models\Admin\Orders;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

/**
 * Needs a migrated MySQL database. Everything is rolled back.
 * PayPal, emails and SMS are faked.
 */
class PayPalWebhookTest extends TestCase
{
    use DatabaseTransactions;

    const PAYPAL_ID = 'TESTPAYPALORDER1';

    private $payPal;

    protected function setUp(): void
    {
        parent::setUp();
        config(['paypal.webhook_id' => 'WH-TEST']);
        FakeNotifyController::$notified = [];
        $this->payPal = Mockery::mock(PayPal::class);
        $this->app->instance(PayPal::class, $this->payPal);
        $this->app->bind(PayPalController::class, FakeNotifyController::class);
    }

    private function order(array $values = [])
    {
        return DB::table('orders')->insertGetId(array_merge([
            'prefix_id' => 'PSW-TEST-1', 'customer_email' => 'x@example.test', 'status' => 'pending', 'paid' => 0,
            'total_amount' => 60, 'wallet_applied' => 0, 'paypal_payment_data' => self::PAYPAL_ID, 'created' => now(),
        ], $values));
    }

    private function payment($value = '60.00', $status = 'COMPLETED')
    {
        return (object) ['result' => json_decode(json_encode([
            'id' => self::PAYPAL_ID, 'intent' => 'CAPTURE', 'status' => $status,
            'purchase_units' => [['payments' => ['captures' => [['amount' => ['currency_code' => 'GBP', 'value' => $value]]]]]],
        ]))];
    }

    private function sendWebhook($type = 'PAYMENT.CAPTURE.COMPLETED', $payPalId = self::PAYPAL_ID)
    {
        return $this->postJson('/api/paypal/webhook', [
            'event_type' => $type,
            'resource' => ['supplementary_data' => ['related_ids' => ['order_id' => $payPalId]]],
        ], ['PAYPAL-TRANSMISSION-SIG' => 'sig']);
    }

    public function test_webhook_marks_the_order_paid_only_once()
    {
        $id = $this->order();
        $this->payPal->shouldReceive('verifyWebhook')->andReturn(true);
        $this->payPal->shouldReceive('getOrder')->once()->andReturn($this->payment());

        $this->sendWebhook()->assertOk();
        $this->sendWebhook()->assertOk();

        $order = Orders::find($id);
        $this->assertEquals(1, $order->paid);
        $this->assertEquals('received', $order->status);
        $this->assertEquals(self::PAYPAL_ID, json_decode($order->paypal_payment_data)->id);
        $this->assertEquals([$id], FakeNotifyController::$notified);

        // Browser comes back after the webhook: success, without capturing again
        $this->payPal->shouldNotReceive('captureOrder');
        $this->postJson('/paypal/capture-order', ['orderId' => self::PAYPAL_ID])->assertJson(['status' => true, 'id' => 'PSW-TEST-1']);
        $this->assertCount(1, FakeNotifyController::$notified);
    }

    public function test_webhook_deducts_the_wallet_part_once()
    {
        $user = DB::table('users')->insertGetId(['first_name' => 'T', 'last_name' => 'U', 'email' => 'wallet@example.test', 'password' => 'x', 'wallet' => 25, 'created' => now()]);
        $this->order(['customer_id' => $user, 'wallet_applied' => 10]);
        $this->payPal->shouldReceive('verifyWebhook')->andReturn(true);
        $this->payPal->shouldReceive('getOrder')->andReturn($this->payment('50.00'));

        $this->sendWebhook()->assertOk();
        $this->sendWebhook()->assertOk();

        $this->assertEquals(15, DB::table('users')->where('id', $user)->value('wallet'));
        $this->assertEquals(1, DB::table('wallet')->where('user_id', $user)->count());
    }

    public function test_unsafe_webhooks_do_not_change_the_order()
    {
        $id = $this->order();
        $this->payPal->shouldReceive('verifyWebhook')->andReturn(false, null, true, true, true, true);
        $this->payPal->shouldReceive('getOrder')->andReturn($this->payment('0.01'), ['status' => false, 'message' => 'x']);

        $this->postJson('/api/paypal/webhook', ['event_type' => 'PAYMENT.CAPTURE.COMPLETED'])->assertStatus(400);
        $this->sendWebhook()->assertStatus(400);
        $this->sendWebhook()->assertStatus(500);
        $this->sendWebhook('CHECKOUT.ORDER.APPROVED')->assertOk();
        $this->sendWebhook('PAYMENT.CAPTURE.COMPLETED', 'UNKNOWN1')->assertOk();
        $this->sendWebhook()->assertOk();              // wrong amount
        $this->sendWebhook()->assertStatus(500);       // PayPal unreachable, retried later

        $this->assertEquals(0, Orders::find($id)->paid);
        $this->assertSame([], FakeNotifyController::$notified);
    }

    public function test_webhook_without_configuration_asks_paypal_to_retry()
    {
        config(['paypal.webhook_id' => null]);
        $this->sendWebhook()->assertStatus(500);
    }

    public function test_browser_capture_and_already_captured_payment()
    {
        $id = $this->order();
        $this->payPal->shouldReceive('captureOrder')->andReturn(['status' => false, 'message' => 'x']);
        $this->payPal->shouldReceive('getOrder')->andReturn($this->payment('60.00', 'APPROVED'), $this->payment());

        $this->postJson('/paypal/capture-order', ['orderId' => self::PAYPAL_ID])->assertJson(['status' => false]);
        $this->assertEquals(0, Orders::find($id)->paid);
        $this->postJson('/paypal/capture-order', ['orderId' => self::PAYPAL_ID])->assertJson(['status' => true]);
        $this->assertEquals(1, Orders::find($id)->paid);
        $this->assertEquals([$id], FakeNotifyController::$notified);
    }

    public function test_normal_browser_payment()
    {
        $id = $this->order();
        $this->payPal->shouldReceive('captureOrder')->once()->andReturn($this->payment());
        $this->postJson('/paypal/capture-order', ['orderId' => self::PAYPAL_ID])->assertJson(['status' => true, 'id' => 'PSW-TEST-1']);
        $this->assertEquals('received', Orders::find($id)->status);
    }

    public function test_amount_comes_from_the_saved_order()
    {
        $this->order(['wallet_applied' => 10]);
        $this->payPal->shouldReceive('createOrder')->once()->with('PSW-TEST-1', 50.0)->andReturn((object) ['result' => (object) ['id' => 'NEW1']]);
        $this->postJson('/paypal/create-order', ['id' => 'PSW-TEST-1', 'amount' => 0.01])->assertJsonPath('result.id', 'NEW1');
        $this->postJson('/paypal/create-order', ['id' => 'PSW-NOPE', 'amount' => 1])->assertJson(['status' => false]);
    }

    public function test_wallet_only_order()
    {
        $user = DB::table('users')->insertGetId(['first_name' => 'T', 'last_name' => 'U', 'email' => 'wallet@example.test', 'password' => 'x', 'wallet' => 100, 'created' => now()]);
        $id = $this->order(['customer_id' => $user, 'paypal_payment_data' => null]);
        $this->withSession(['user' => \App\Models\Admin\Users::find($user)])
            ->postJson('/paypal/capture-order', ['orderId' => $id, 'wallet' => 1])->assertJson(['status' => true]);
        $this->assertEquals('received', Orders::find($id)->status);
        $this->assertEquals(40, DB::table('users')->where('id', $user)->value('wallet'));
        $this->assertEquals([$id], FakeNotifyController::$notified);
    }
}

class FakeNotifyController extends PayPalController
{
    public static $notified = [];

    protected function notifyOrderPaid($order)
    {
        self::$notified[] = $order->id;
    }
}
