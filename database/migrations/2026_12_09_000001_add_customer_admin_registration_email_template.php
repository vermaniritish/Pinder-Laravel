<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $slug = 'customer-admin-registration';

        if (DB::table('email_templates')->where('slug', $slug)->exists()) {
            return;
        }

        DB::table('email_templates')->insert([
            'title' => 'Customer Admin Registration',
            'slug' => $slug,
            'type' => 'client',
            'subject' => 'Your {company_name} account details',
            'description' => '<p>Dear {first_name} {last_name},</p><p>An account has been created for you at {website_link}.</p><p>Email: {email}<br>Password: {password}</p><p>Please sign in and change your password.</p>',
            'short_codes' => '{first_name},{last_name},{email},{password},{company_name},{website_link}',
            'created' => now(),
            'modified' => now(),
        ]);
    }

    public function down()
    {
        // Email templates are admin-editable data, so preserve the row on rollback.
    }
};
