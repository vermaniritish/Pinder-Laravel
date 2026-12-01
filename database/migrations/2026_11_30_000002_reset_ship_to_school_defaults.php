<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE products ALTER COLUMN ship_to_school SET DEFAULT 0');
        DB::table('products')->update(['ship_to_school' => 0]);
    }

    public function down()
    {
        DB::statement('ALTER TABLE products ALTER COLUMN ship_to_school SET DEFAULT 1');
    }
};
