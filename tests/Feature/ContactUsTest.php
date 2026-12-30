<?php

namespace Tests\Feature;

use App\Models\Admin\Settings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Needs a migrated MySQL database. Everything is rolled back and no email is sent.
 */
class ContactUsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_contact_form_goes_to_the_company_email()
    {
        config(['mail.mailers.smtp.transport' => 'array']);
        $to = [];
        Event::listen(MessageSent::class, function ($event) use (&$to) {
            $to = array_merge($to, array_keys($event->message->getTo()));
        });
        Settings::put('email_method', 'smtp');
        Settings::put('from_email', 'shop@example.test');
        Settings::put('company_email', 'team@example.test');
        Settings::put('admin_notification_email', 'other@example.test');

        $this->post('/contact-us', [
            'firstname' => 'Jo', 'email' => 'jo@example.test', 'number' => '07700900123', 'subject' => 'Hi', 'message' => 'Hello',
        ])->assertRedirect(route('contactUs'));

        $this->assertDatabaseHas('contact_us', ['email' => 'jo@example.test']);
        $this->assertSame(['jo@example.test', 'team@example.test'], $to);
    }
}
