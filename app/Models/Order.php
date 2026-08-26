<?php

namespace App\Models;

use App\Notifications\AdminNotification;
use App\Notifications\OrderNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'user_id',
        'total_product_amount',
        'shipping_fee',
        'shipping_markup',
        'discount_code',
        'discount_amount',
        'grand_total',
        'status',
        'payment_type',
        'payment_method',
        'snap_token',
        'shipping_address_json',
        'shipping_packages_json',
        'shipping_courier',
        'tracking_number',
        'digital_notes',
        'customer_note',
    ];

    protected function casts(): array
    {
        return [
            'total_product_amount' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'shipping_markup' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'shipping_address_json' => 'array',
            'shipping_packages_json' => 'array',
        ];
    }

    public function markAsPaid(?string $paymentType = null, ?string $paymentMethod = null): void
    {
        if ($this->status === 'paid') {
            return;
        }

        $this->status = 'paid';

        if ($paymentType) {
            $this->payment_type = $paymentType;
        }

        if ($paymentMethod) {
            $this->payment_method = $paymentMethod;
        }

        $this->save();

        if ($this->discount_code) {
            Discount::where('code', $this->discount_code)->increment('times_used');
        }

        $this->user?->notify(new OrderNotification($this, 'paid'));

        NotificationFacade::send(
            User::query()->where('role', 'admin')->get(),
            new AdminNotification($this, "Pesanan baru dibayar: #{$this->order_number}"),
        );
    }

    public function markAsCancelled(): void
    {
        if ($this->status === 'cancelled') {
            return;
        }

        $this->status = 'cancelled';
        $this->save();

        foreach ($this->items as $item) {
            $item->product()->increment('stock', $item->quantity);
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasPhysicalItems(): bool
    {
        return $this->items->contains(fn (OrderItem $item) => $item->product !== null && ! $item->product->isDigital());
    }

    public function hasInstantDigitalItems(): bool
    {
        return $this->items->contains(fn (OrderItem $item) => $item->product?->type === 'digital_instant');
    }

    public function hasManualDigitalItems(): bool
    {
        return $this->items->contains(fn (OrderItem $item) => $item->product?->type === 'digital_manual');
    }

    /**
     * Semua item adalah produk digital (tanpa pengiriman fisik sama sekali).
     */
    public function isDigitalOnly(): bool
    {
        return $this->items->isNotEmpty()
            && ! $this->hasPhysicalItems();
    }

    /**
     * Pesanan sudah melewati pembayaran (paid dan setelahnya).
     */
    public function hasBeenPaid(): bool
    {
        return in_array($this->status, ['paid', 'processing', 'shipped', 'completed']);
    }

    /**
     * Pesanan sudah diproses admin (processing dan setelahnya).
     */
    public function hasBeenProcessed(): bool
    {
        return in_array($this->status, ['processing', 'shipped', 'completed']);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
