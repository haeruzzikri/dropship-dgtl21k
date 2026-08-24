<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // products.status tidak ada — padanannya is_active (sudah terindeks di migrasi awal).
            if (! Schema::hasIndex('products', ['category_id'])) {
                $table->index('category_id');
            }

            if (! Schema::hasIndex('products', ['created_at'])) {
                $table->index('created_at');
            }
        });

        // orders: user_id (FK), status, dan composite [status, created_at]
        // sudah terindeks di migrasi create_orders_table — tidak perlu duplikat.

        Schema::table('visitors', function (Blueprint $table) {
            if (! Schema::hasIndex('visitors', ['visited_date'])) {
                // Unique(ip, visited_date) tidak bisa dipakai untuk hitung
                // pengunjung per tanggal saja — butuh index tunggal.
                $table->index('visited_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['created_at']);

            if (Schema::hasIndex('products', 'products_category_id_index')) {
                $table->dropIndex(['category_id']);
            }
        });

        Schema::table('visitors', function (Blueprint $table) {
            $table->dropIndex(['visited_date']);
        });
    }
};
