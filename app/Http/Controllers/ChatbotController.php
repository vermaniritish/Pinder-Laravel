<?php

namespace App\Http\Controllers;

use App\Libraries\General;
use App\Models\Admin\ContactUs;
use App\Models\Admin\Settings;
use App\Services\Chatbot\HelpSearch;
use App\Services\Chatbot\HelpService;
use App\Services\Chatbot\OrderLookupService;
use App\Services\Chatbot\UniformService;
use App\Services\Chatbot\VerificationService;
use App\Services\OrderAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChatbotController extends Controller
{
    const ACCESS_MINUTES = 15;

    /**
     * Orders this visitor may already see: their own when logged in, or the one just verified.
     */
    public function orders(Request $request, OrderLookupService $lookup)
    {
        if ($user = OrderAccess::sessionUser($request)) {
            return $this->reply(['logged_in' => true, 'orders' => $lookup->forCustomer($user)]);
        }

        $access = $request->session()->get('chatbot.access');
        if ($access && $access['until'] > now()->timestamp && $order = $lookup->forGuest($access['order_id'])) {
            return $this->reply(['logged_in' => false, 'orders' => [$order]]);
        }
        $request->session()->forget('chatbot.access');

        return $this->reply(['logged_in' => false, 'orders' => []]);
    }

    public function sendCode(Request $request, OrderLookupService $lookup, VerificationService $verification)
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:30'],
            'contact' => ['required', 'string', 'max:255'],
        ]);

        $id = $verification->start($lookup->findForGuest($data['order_number'], $data['contact']));
        $request->session()->put('chatbot.verification', $id);

        // The same words whether or not the order was found
        return $this->reply([
            'message' => 'If those details match an order, we have emailed a 6-digit code to the address on it. The code lasts ' . VerificationService::EXPIRES_MINUTES . ' minutes. If nothing arrives, check your spam folder or send us a message: orders placed without an email address can only be checked by our team.',
        ]);
    }

    public function verifyCode(Request $request, OrderLookupService $lookup, VerificationService $verification)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        $id = $request->session()->get('chatbot.verification');
        $orderId = $id ? $verification->check($id, $data['code']) : null;
        $order = $orderId ? $lookup->forGuest($orderId) : null;
        if (!$order) {
            return $this->reply(['message' => 'That code is not right or has expired. Please check it, or ask for a new one.'], 422);
        }

        $request->session()->migrate(true);
        $request->session()->forget('chatbot.verification');
        $request->session()->put('chatbot.access', [
            'order_id' => $orderId,
            'until' => now()->addMinutes(self::ACCESS_MINUTES)->timestamp,
        ]);

        return $this->reply(['orders' => [$order]]);
    }

    public function schools(Request $request, UniformService $uniforms)
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:60']]);

        return $this->reply(['schools' => $uniforms->searchSchools($data['q'])]);
    }

    public function uniforms(Request $request, UniformService $uniforms, $id)
    {
        $data = $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $result = $uniforms->uniforms((int) $id, (int) ($data['page'] ?? 1));

        return $result ? $this->reply($result) : $this->reply(['message' => 'School not found.'], 404);
    }

    public function help(HelpService $help)
    {
        return $this->reply(['topics' => $help->topics()]);
    }

    public function ask(Request $request, HelpService $help, HelpSearch $search)
    {
        $data = $request->validate(['question' => ['required', 'string', 'min:2', 'max:200']]);

        return $this->reply($search->search($data['question'], $help->topics()));
    }

    public function contact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:200'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+() .-]{7,}$/'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        $done = ['message' => 'Thank you. Your message has been sent and our team will reply by email.'];

        // Hidden field that people never see, so only automated spam fills it in
        if ($request->filled('website')) {
            return $this->reply($done);
        }

        ContactUs::create([
            'firstname' => $data['name'],
            'email' => $data['email'],
            'number' => $data['phone'],
            'subject' => 'Website chat',
            'message' => $data['message'],
        ]);

        app()->terminating(function () use ($data) {
            try {
                // The address shown to customers in the footer and on the contact page
                if ($to = Settings::get('company_email') ?: Settings::get('admin_notification_email')) {
                    General::sendTemplateEmail($to, 'admin-contact-us-request-received', [
                        '{name}' => e($data['name']),
                        '{email}' => e($data['email']),
                        '{number}' => e($data['phone']),
                        '{message}' => nl2br(e($data['message'])),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error('Chatbot: contact notification failed: ' . $e->getMessage());
            }
        });

        return $this->reply($done);
    }

    private function reply($data, $status = 200)
    {
        return response()->json($data, $status)->header('Cache-Control', 'no-store, private');
    }
}
