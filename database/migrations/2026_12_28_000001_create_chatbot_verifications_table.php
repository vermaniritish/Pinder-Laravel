<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('chatbot_verifications', function (Blueprint $table) {
            $table->id();
            // Empty when the details did not match an order. The customer is never told
            $table->integer('order_id')->nullable()->index();
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at')->index();
            $table->dateTime('used_at')->nullable();
            $table->dateTime('created_at');
        });

        $slug = 'order-tracking-code';
        if (!DB::table('email_templates')->where('slug', $slug)->exists()) {
            DB::table('email_templates')->insert([
                'title' => 'Order Tracking Code',
                'slug' => $slug,
                'type' => 'client',
                'subject' => 'Your {company_name} order tracking code',
                'description' => '<p>Hello,</p><p>Your code to view order {order_id} is:</p><p style="font-size:26px;letter-spacing:4px;"><strong>{verification_code}</strong></p><p>It works once and expires in 10 minutes. Our staff will never ask you for this code. If you did not request it, you can ignore this email.</p>',
                'short_codes' => '{order_id},{verification_code},{company_name}',
                'created' => now(),
                'modified' => now(),
            ]);
        }
    }

    public function down()
    {
        // The email template is admin-editable data, so it is kept on rollback.
        Schema::dropIfExists('chatbot_verifications');
    }
};
