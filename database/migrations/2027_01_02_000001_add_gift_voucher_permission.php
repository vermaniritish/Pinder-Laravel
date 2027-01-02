<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        if (DB::table('permissions')->where('type', 'gift_voucher')->exists()) {
            return;
        }

        // Gift vouchers can only be viewed in the admin
        DB::table('permissions')->insert([
            'title' => 'Gift Voucher',
            'type' => 'gift_voucher',
            'permissions' => json_encode(['listing' => '1', 'create' => '0', 'update' => '0', 'delete' => '0']),
        ]);
    }

    public function down()
    {
        // Admins may already have been given this permission, so preserve the row on rollback.
    }
};
