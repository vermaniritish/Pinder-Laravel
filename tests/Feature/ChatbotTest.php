<?php

namespace Tests\Feature;

use App\Models\Admin\Settings;
use App\Models\Admin\Users;
use App\Models\ChatbotVerification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Needs a migrated MySQL database. Everything is rolled back and no email is sent.
 */
class ChatbotTest extends TestCase
{
    use DatabaseTransactions;

    private $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Kept in memory, nothing leaves the computer
        config(['mail.mailers.smtp.transport' => 'array']);
        Event::listen(MessageSent::class, function ($event) {
            $this->sent[] = ['to' => array_keys($event->message->getTo()), 'body' => $event->message->getBody()];
        });
        Settings::put('email_method', 'smtp');
        Settings::put('from_email', 'shop@example.test');
    }

    private function order(array $values = [])
    {
        $id = DB::table('orders')->insertGetId(array_merge([
            'prefix_id' => 'PSW-9900001', 'customer_email' => 'guest@example.test', 'customer_phone' => '+44 7700 900123',
            'address' => '1 Secret Street', 'status' => 'shipped', 'shipping_gateway' => 'DPD', 'shipment_tracking' => 'TRACK1', 'created' => now(),
        ], $values));
        DB::table('order_products')->insert([
            'order_id' => $id, 'product_id' => 1, 'size_title' => '32', 'color' => 'Navy|#000', 'product_title' => 'Test Blazer', 'amount' => 10, 'quantity' => 2,
        ]);

        return $id;
    }

    private function user(array $values = [])
    {
        return Users::find(DB::table('users')->insertGetId(array_merge([
            'first_name' => 'Test', 'last_name' => 'User', 'email' => 'guest@example.test', 'password' => 'x', 'status' => 1, 'verified_at' => now(), 'created' => now(),
        ], $values)));
    }

    private function sentCode()
    {
        $mail = end($this->sent);
        $this->assertNotFalse($mail, 'No email was sent');
        $this->assertSame(['guest@example.test'], $mail['to']);
        $this->assertSame(1, preg_match('/<strong>(\d{6})<\/strong>/', $mail['body'], $match));

        return $match[1];
    }

    private function askCode($number = 'PSW-9900001', $contact = 'guest@example.test')
    {
        return $this->postJson('/chatbot/orders/code', ['order_number' => $number, 'contact' => $contact]);
    }

    public function test_guest_sees_order_only_after_the_emailed_code()
    {
        $this->order();
        $this->getJson('/chatbot/orders')->assertOk()->assertExactJson(['logged_in' => false, 'orders' => []]);
        $this->askCode()->assertOk();
        $this->getJson('/chatbot/orders')->assertJsonCount(0, 'orders');

        $code = $this->sentCode();
        $reply = $this->postJson('/chatbot/orders/verify', ['code' => $code])->assertOk()
            ->assertJsonPath('orders.0.tracking.0.number', 'TRACK1')->assertJsonPath('orders.0.items.0.title', 'Test Blazer');
        foreach (['Secret Street', 'guest@example.test', '900123'] as $private) {
            $this->assertStringNotContainsString($private, $reply->getContent());
        }
        $this->getJson('/chatbot/orders')->assertJsonCount(1, 'orders');

        // One use only, and access ends after 15 minutes
        $this->postJson('/chatbot/orders/verify', ['code' => $code])->assertStatus(422);
        $this->travel(16)->minutes();
        $this->getJson('/chatbot/orders')->assertJsonCount(0, 'orders');
    }

    public function test_code_is_not_stored_in_readable_form()
    {
        $this->order();
        $this->askCode();
        $code = $this->sentCode();
        $this->assertStringNotContainsString($code, DB::table('email_logs')->orderByDesc('id')->value('description'));
        $this->assertNotSame($code, ChatbotVerification::orderByDesc('id')->value('code_hash'));
    }

    public function test_phone_and_short_number_match_but_code_goes_to_the_email()
    {
        $this->order();
        $this->askCode('9900001', '07700 900123')->assertOk();
        $this->assertNotNull($this->sentCode());
    }

    public function test_replies_do_not_reveal_whether_an_order_exists()
    {
        $this->order();
        $this->order(['prefix_id' => 'PSW-9900002', 'customer_email' => null]);
        $real = $this->askCode()->getContent();
        $this->assertCount(1, $this->sent);
        foreach ([['PSW-9900001', 'other@example.test'], ['PSW-9900001', '%'], ['PSW-990000%', 'guest@example.test'],
            ['PSW-0', 'guest@example.test'], ['PSW-9900002', '07700900123']] as $try) {
            $this->assertSame($real, $this->askCode(...$try)->assertOk()->getContent());
            $this->postJson('/chatbot/orders/verify', ['code' => '123456'])->assertStatus(422);
        }
        // One test app serves every request and repeats earlier after-response work, so count distinct emails
        $this->assertCount(1, array_unique(array_column($this->sent, 'body')));
    }

    public function test_code_stops_after_five_wrong_tries_and_after_ten_minutes()
    {
        $this->order();
        $this->askCode();
        $code = $this->sentCode();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/chatbot/orders/verify', ['code' => $code === '111111' ? '222222' : '111111'])->assertStatus(422);
        }
        $this->postJson('/chatbot/orders/verify', ['code' => $code])->assertStatus(422);

        $this->order(['prefix_id' => 'PSW-9900003']);
        $this->askCode('PSW-9900003');
        $code = $this->sentCode();
        $this->travel(11)->minutes();
        $this->postJson('/chatbot/orders/verify', ['code' => $code])->assertStatus(422);
    }

    public function test_code_requests_are_limited_per_order()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->askCode()->assertOk();
        }
        $this->askCode()->assertStatus(429);
        $this->askCode('psw 9900001')->assertStatus(429);
        $this->askCode('PSW-9900009')->assertOk();
    }

    public function test_logged_in_customer_sees_only_their_own_orders()
    {
        $user = $this->user();
        $this->order(['customer_id' => $user->id, 'customer_email' => null]);
        $this->order(['prefix_id' => 'PSW-9900002']);
        $this->order(['prefix_id' => 'PSW-9900003', 'customer_email' => 'other@example.test']);
        $orders = $this->withSession(['user' => $user])->getJson('/chatbot/orders')->assertOk()->json('orders');
        $this->assertEqualsCanonicalizing(['PSW-9900001', 'PSW-9900002'], array_column($orders, 'number'));

        // An unverified or wildcard email gives no access to orders by email
        $user->forceFill(['verified_at' => null])->save();
        $this->assertCount(1, $this->getJson('/chatbot/orders')->json('orders'));
        $user->forceFill(['verified_at' => now(), 'email' => '%@example.test'])->save();
        $this->assertCount(1, $this->getJson('/chatbot/orders')->json('orders'));
    }

    public function test_uniform_search_shows_only_public_records()
    {
        $id = DB::table('schools')->insertGetId(['name' => 'Zzqx Primary', 'schooltype' => 'Junior', 'status' => 1, 'website_visible' => 1, 'shops' => '[]']);
        DB::table('schools')->insert(['name' => 'Zzqx Hidden', 'schooltype' => 'Junior', 'status' => 1, 'website_visible' => 0, 'shops' => '[]']);
        foreach (['Shown' => 1, 'Hidden' => 0] as $title => $visible) {
            DB::table('products')->insert(['title' => "Zz $title", 'slug' => "zz-$title", 'school_id' => $id, 'price' => 12.5, 'status' => 1, 'website_visible' => $visible, 'created' => now()]);
        }
        $this->getJson('/chatbot/schools?q=zzqx')->assertOk()->assertExactJson(['schools' => [['id' => $id, 'name' => 'Zzqx Primary']]]);
        $this->getJson('/chatbot/schools?q=%25%25')->assertExactJson(['schools' => []]);
        $this->getJson("/chatbot/schools/$id/uniforms")->assertOk()->assertJsonCount(1, 'uniforms')->assertJsonPath('uniforms.0.price', '£12.50');
        $this->getJson('/chatbot/schools/99999999/uniforms')->assertNotFound();
    }

    public function test_help_comes_from_the_footer_pages()
    {
        DB::table('pages')->whereIn('slug', ['about-us', 'faqs', 'privacy-policy', 'terms-conditions', 'delivery-information', 'return-policy'])->update(['status' => 0]);
        $page = function ($slug, $html) {
            DB::table('pages')->where('slug', $slug)->update(['status' => 1, 'title' => 'T ' . $slug, 'description' => $html]);
        };
        $page('about-us', '<p>We are <strong>Pinders</strong>&nbsp;&amp; co.</p><script>alert(1)</script><p><strong>Call</strong><br />0114</p>');
        $page('faqs', '<div><p><strong>One?</strong> (note)<br />First<br />line</p><p>More</p><h2>Empty</h2><h3>Two?</h3><ul><li>a</li><li>b</li></ul></div><p><b>Three?</b><br>£6 – ok</p>');

        $topics = $this->getJson('/chatbot/help')->assertOk()->json('topics');
        $this->assertSame(['T about-us', 'T faqs', 'Contact Us'], array_column($topics, 'title'));
        $this->assertSame("We are Pinders & co.\n\nCall\n0114", $topics[0]['text']);
        $this->assertSame([], $topics[0]['sections']);
        $this->assertSame([
            ['title' => 'One? (note)', 'text' => "First\nline\n\nMore"],
            ['title' => 'Two?', 'text' => "• a\n• b"],
            ['title' => 'Three?', 'text' => '£6 – ok'],
        ], $topics[1]['sections']);
        $this->assertStringContainsString((string) Settings::get('company_email'), $topics[2]['text']);
    }

    public function test_questions_are_answered_from_the_pages()
    {
        DB::table('pages')->where('slug', 'faqs')->update(['status' => 1, 'title' => 'FAQs', 'description' =>
            '<p><strong>Do you charge for delivery?</strong><br>Delivery is £6.</p><p><strong>Do you provide a warranty?</strong><br>One year.</p><p><strong>Where is the size guide?</strong><br>On the product page.</p>']);
        $ask = function ($question) {
            return $this->postJson('/chatbot/help', ['question' => $question])->assertOk()->json();
        };

        $this->assertSame('Delivery is £6.', $ask('How much does shiping cost?')['answer']['text']);
        $this->assertSame('One year.', $ask('is there a guarantee')['answer']['text']);
        $this->assertSame('Contact Us', $ask('What are your opening hours?')['answer']['title']);
        $this->assertNotEmpty($ask('delivery charge')['suggestions']);

        DB::table('pages')->where('slug', 'return-policy')->update(['status' => 1, 'title' => 'Return Policy', 'description' =>
            '<p><strong>Returning An Item</strong><br>Tell us first.</p><p><strong>Let us handle it</strong><br>We give a refund for faulty items.</p><p><strong>Contact</strong><br>old@example.test</p>']);
        $this->assertSame('Return Policy', $ask('can I return an item')['answer']['topic']);
        $this->assertSame('Contact Us', $ask('how can I contact you')['answer']['title']);

        $order = $ask('Where is my order?');
        $this->assertNull($order['answer']);
        $this->assertTrue($order['find_order']);
        $this->assertNull($ask('zzxxqq <b>%_')['answer']);
        $this->postJson('/chatbot/help', ['question' => str_repeat('a', 201)])->assertStatus(422);
    }

    public function test_contact_message_is_saved_and_escaped()
    {
        Settings::put('company_email', 'team@example.test');
        Settings::put('admin_notification_email', 'other@example.test');
        $data = ['name' => 'Jo', 'email' => 'jo@example.test', 'phone' => '07700900123', 'message' => '<script>x</script> hello'];
        $this->postJson('/chatbot/contact', $data + ['website' => 'spam'])->assertOk();
        $this->assertDatabaseMissing('contact_us', ['email' => 'jo@example.test']);
        $this->postJson('/chatbot/contact', $data + ['id' => 1])->assertOk();
        $this->assertDatabaseHas('contact_us', ['email' => 'jo@example.test', 'subject' => 'Website chat']);
        $this->assertCount(1, $this->sent);
        $this->assertSame(['team@example.test'], $this->sent[0]['to']);
        $this->assertStringNotContainsString('<script>x', $this->sent[0]['body']);
    }
}
