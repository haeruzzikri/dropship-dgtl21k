<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipping_addresses', function (Blueprint $table) {
            $table->string('destination_id', 20)->nullable()->after('phone');
            $table->string('province_name')->nullable()->after('destination_id');
            $table->string('city_name')->nullable()->after('province_name');
            $table->string('district_name')->nullable()->after('city_name');
        });

        Schema::table('shipping_addresses', function (Blueprint $table) {
            $table->dropColumn(['province_id', 'city_id', 'subdistrict_id']);
        });
    }

    public function down(): void
    {
        Schema::table('shipping_addresses', function (Blueprint $table) {
            $table->string('province_id')->after('phone');
            $table->string('city_id')->after('province_id');
            $table->string('subdistrict_id')->nullable()->after('city_id');
        });

        Schema::table('shipping_addresses', function (Blueprint $table) {
            $table->dropColumn(['destination_id', 'province_name', 'city_name', 'district_name']);
        });
    }
};
