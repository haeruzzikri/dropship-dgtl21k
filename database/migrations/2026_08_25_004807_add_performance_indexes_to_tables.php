<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // notifications: badge unread count & "tandai semua dibaca" memfilter
        // notifiable + read_at pada setiap request yang terautentikasi.
        // Composite (notifiable_type, notifiable_id, read_at) meng-cover keduanya.
        Schema::table('notifications', function (Blueprint $table) {
            if (! Schema::hasIndex('notifications', ['notifiable_type', 'notifiable_id', 'read_at'])) {
                $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
            }

            if (! Schema::hasIndex('notifications', ['created_at'])) {
                $table->index('created_at');
            }
        });

        Schema::table('reviews', function (Blueprint $table) {
            // Halaman detail produk menghitung AVG(rating) WHERE product_id AND is_approved.
            if (! Schema::hasIndex('reviews', ['product_id', 'is_approved'])) {
                $table->index(['product_id', 'is_approved']);
            }
        });

        // CATATAN — sudah terindeks sebelumnya, tidak perlu duplikat:
        // - orders.order_number  : UNIQUE (create_orders_table)
        // - orders.user_id       : FK otomatis terindeks
        // - orders.status        : index tunggal + composite [status, created_at]
        // - products.is_active   : index (create_products_table)
        // - products.category_id : FK + index (2026_08_23_000005)
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            if (Schema::hasIndex('notifications', ['notifiable_type', 'notifiable_id', 'read_at'])) {
                $table->dropIndex(['notifiable_type', 'notifiable_id', 'read_at']);
            }

            if (Schema::hasIndex('notifications', ['created_at'])) {
                $table->dropIndex(['created_at']);
            }
        });

        Schema::table('reviews', function (Blueprint $table) {
            if (Schema::hasIndex('reviews', ['product_id', 'is_approved'])) {
                $table->dropIndex(['product_id', 'is_approved']);
            }
        });
    }
};
