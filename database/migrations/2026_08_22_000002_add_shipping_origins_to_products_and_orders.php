<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('origin_destination_id', 20)->nullable()->after('weight_grams');
            $table->string('origin_label')->nullable()->after('origin_destination_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->json('shipping_packages_json')->nullable()->after('shipping_address_json');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['origin_destination_id', 'origin_label']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('shipping_packages_json');
        });
    }
};
