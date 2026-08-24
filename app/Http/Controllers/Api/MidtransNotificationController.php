<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransNotificationController extends Controller
{
    public function __construct(
        protected MidtransService $midtrans,
    ) {}

    public function notify(Request $request): JsonResponse
    {
        $payload = $request->json()->all();

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if (! $this->midtrans->isSignatureVerified($orderId, $statusCode, $grossAmount, $signatureKey)) {
            Log::error('Midtrans signature mismatch', [
                'order_id' => $orderId,
                'status_code' => $statusCode,
                'gross_amount' => $grossAmount,
                'received_signature' => $signatureKey,
                'computed_signature' => hash('sha512', $orderId.$statusCode.$grossAmount.(string) config('midtrans.server_key')),
                'server_key_configured' => ((string) config('midtrans.server_key')) !== '',
            ]);

            abort(403, 'Signature tidak valid.');
        }

        $order = Order::where('order_number', $orderId)->first();
        abort_if(! $order, 404, 'Pesanan tidak ditemukan.');

        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');
        $paymentType = $payload['payment_type'] ?? null;
        $paymentMethod = $this->formatPaymentMethod($payload);

        if ($transactionStatus === 'capture') {
            if ($fraudStatus === 'accept') {
                $order->markAsPaid($paymentType, $paymentMethod);
            }
        } elseif (in_array($transactionStatus, ['settlement', 'accept'])) {
            $order->markAsPaid($paymentType, $paymentMethod);
        } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'])) {
            $order->markAsCancelled();
        }

        return response()->json(['message' => 'OK']);
    }

    private function formatPaymentMethod(array $payload): ?string
    {
        $paymentType = (string) ($payload['payment_type'] ?? '');

        if ($paymentType === '') {
            return null;
        }

        return match ($paymentType) {
            'bank_transfer' => isset($payload['va_numbers'][0]['bank'])
                ? strtoupper((string) $payload['va_numbers'][0]['bank']).' VA'
                : 'Virtual Account',
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            default => ucwords(str_replace('_', ' ', $paymentType)),
        };
    }
}
