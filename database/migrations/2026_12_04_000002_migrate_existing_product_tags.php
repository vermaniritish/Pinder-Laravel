<?php

use App\Models\Admin\ProductTag;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        DB::table('products')
            ->select(['id', 'tags'])
            ->whereNotNull('tags')
            ->orderBy('id')
            ->chunkById(200, function ($products) {
                foreach ($products as $product) {
                    $names = ProductTag::namesFor($product->tags);
                    $ids = ProductTag::resolveIds($names);

                    DB::table('products')
                        ->where('id', $product->id)
                        ->update(['tags' => json_encode($ids)]);
                }
            });
    }

    public function down()
    {
        if (!Schema::hasTable('product_tags')) {
            return;
        }

        DB::table('products')
            ->select(['id', 'tags'])
            ->whereNotNull('tags')
            ->orderBy('id')
            ->chunkById(200, function ($products) {
                foreach ($products as $product) {
                    $names = ProductTag::namesFor($product->tags);

                    DB::table('products')
                        ->where('id', $product->id)
                        ->update(['tags' => json_encode($names)]);
                }
            });
    }
};
