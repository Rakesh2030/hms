<?php

namespace App\Services;

use App\Models\Billing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class PaymentGatewayService
{
    public function createCheckout(Billing $billing, ?string $gateway = null): array
    {
        $gateway = $gateway ?: (string) config('services.payment.default', 'razorpay');

        if ($billing->payment_status === 'paid') {
            throw ValidationException::withMessages([
                'billing' => ['This invoice has already been paid.'],
            ]);
        }

        if ((float) $billing->amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => ['Invoice amount must be greater than zero to initiate online payment.'],
            ]);
        }

        return match ($gateway) {
            'razorpay' => $this->createRazorpayOrder($billing),
            'stripe' => $this->createStripeCheckoutSession($billing),
            default => throw ValidationException::withMessages([
                'gateway' => ["Unsupported payment gateway '{$gateway}'."],
            ]),
        };
    }

    public function verifyRazorpayPayment(
        Billing $billing,
        string $orderId,
        string $paymentId,
        string $signature
    ): Billing {
        $secret = (string) config('services.razorpay.secret');

        if ($secret === '') {
            throw ValidationException::withMessages([
                'gateway' => ['Razorpay credentials are not configured.'],
            ]);
        }

        if ($billing->gateway_order_id !== $orderId) {
            throw ValidationException::withMessages([
                'razorpay_order_id' => ['Order ID does not match this invoice.'],
            ]);
        }

        $expectedSignature = hash_hmac('sha256', "{$orderId}|{$paymentId}", $secret);

        if (! hash_equals($expectedSignature, $signature)) {
            throw ValidationException::withMessages([
                'razorpay_signature' => ['Invalid payment signature.'],
            ]);
        }

        return $this->markBillingPaid($billing->id, 'razorpay', $orderId, $paymentId);
    }

    public function handleWebhook(string $provider, string $rawBody, ?string $signatureHeader): bool
    {
        return match ($provider) {
            'razorpay' => $this->handleRazorpayWebhook($rawBody, $signatureHeader),
            'stripe' => $this->handleStripeWebhook($rawBody, $signatureHeader),
            default => false,
        };
    }

    private function createRazorpayOrder(Billing $billing): array
    {
        $key = (string) config('services.razorpay.key');
        $secret = (string) config('services.razorpay.secret');

        if ($key === '' || $secret === '') {
            throw ValidationException::withMessages([
                'gateway' => ['Razorpay API keys are not configured in .env.'],
            ]);
        }

        $amountInPaise = (int) round((float) $billing->amount * 100);
        $receipt = $billing->invoice_number ?: 'INV-' . $billing->id;

        $response = Http::withBasicAuth($key, $secret)
            ->timeout(15)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'receipt' => $receipt,
                'notes' => [
                    'billing_id' => (string) $billing->id,
                    'patient_id' => (string) $billing->patient_id,
                ],
            ]);

        if (! $response->successful()) {
            throw ValidationException::withMessages([
                'gateway' => ['Failed to create Razorpay order: ' . ($response->json('error.description') ?? $response->status())],
            ]);
        }

        $order = $response->json();

        $billing->update([
            'gateway' => 'razorpay',
            'gateway_order_id' => $order['id'],
        ]);

        return [
            'gateway' => 'razorpay',
            'key' => $key,
            'order_id' => $order['id'],
            'amount' => $order['amount'],
            'currency' => $order['currency'],
            'billing_id' => $billing->id,
            'invoice_number' => $receipt,
        ];
    }

    private function createStripeCheckoutSession(Billing $billing): array
    {
        $secret = (string) config('services.stripe.secret');

        if ($secret === '') {
            throw ValidationException::withMessages([
                'gateway' => ['Stripe secret key is not configured in .env.'],
            ]);
        }

        $amountInMinorUnits = (int) round((float) $billing->amount * 100);
        $invoiceLabel = $billing->invoice_number ?: 'Invoice #' . $billing->id;

        $response = Http::withToken($secret)
            ->asForm()
            ->timeout(15)
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => url('/patient/dashboard?payment=success&billing_id=' . $billing->id),
                'cancel_url' => url('/patient/dashboard?payment=cancelled&billing_id=' . $billing->id),
                'line_items[0][price_data][currency]' => 'inr',
                'line_items[0][price_data][product_data][name]' => $invoiceLabel,
                'line_items[0][price_data][unit_amount]' => $amountInMinorUnits,
                'line_items[0][quantity]' => 1,
                'metadata[billing_id]' => (string) $billing->id,
            ]);

        if (! $response->successful()) {
            throw ValidationException::withMessages([
                'gateway' => ['Failed to create Stripe checkout session: ' . ($response->json('error.message') ?? $response->status())],
            ]);
        }

        $session = $response->json();

        $billing->update([
            'gateway' => 'stripe',
            'gateway_order_id' => $session['id'],
        ]);

        return [
            'gateway' => 'stripe',
            'session_id' => $session['id'],
            'checkout_url' => $session['url'],
            'billing_id' => $billing->id,
            'invoice_number' => $invoiceLabel,
        ];
    }

    private function handleRazorpayWebhook(string $rawBody, ?string $signatureHeader): bool
    {
        $webhookSecret = (string) config('services.razorpay.webhook_secret');

        if ($webhookSecret === '' || empty($signatureHeader)) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $webhookSecret);
        if (! hash_equals($expected, $signatureHeader)) {
            return false;
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return false;
        }

        $event = $payload['event'] ?? '';
        if (! in_array($event, ['payment.captured', 'order.paid'], true)) {
            return true;
        }

        $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
        $orderEntity = $payload['payload']['order']['entity'] ?? [];

        $orderId = $paymentEntity['order_id'] ?? $orderEntity['id'] ?? null;
        $paymentId = $paymentEntity['id'] ?? null;

        if ($orderId && $paymentId) {
            $billing = Billing::where('gateway_order_id', $orderId)->first();
            if ($billing) {
                $this->markBillingPaid($billing->id, 'razorpay', $orderId, $paymentId);
            }
        }

        return true;
    }

    private function handleStripeWebhook(string $rawBody, ?string $signatureHeader): bool
    {
        $webhookSecret = (string) config('services.stripe.webhook_secret');

        if ($webhookSecret === '' || empty($signatureHeader)) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signatureHeader) as $segment) {
            [$k, $v] = array_pad(explode('=', trim($segment), 2), 2, null);
            if ($k && $v) {
                $parts[$k][] = $v;
            }
        }

        $timestamp = $parts['t'][0] ?? null;
        $signatures = $parts['v1'] ?? [];

        if (! $timestamp || empty($signatures) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $webhookSecret);
        $valid = false;
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                $valid = true;
                break;
            }
        }

        if (! $valid) {
            return false;
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return false;
        }

        if (($payload['type'] ?? '') !== 'checkout.session.completed') {
            return true;
        }

        $session = $payload['data']['object'] ?? [];
        $sessionId = $session['id'] ?? null;
        $billingId = $session['metadata']['billing_id'] ?? null;
        $transactionId = $session['payment_intent'] ?? $sessionId;

        $billing = $sessionId
            ? Billing::where('gateway_order_id', $sessionId)->first()
            : null;

        if (! $billing && $billingId) {
            $billing = Billing::find($billingId);
        }

        if ($billing && $transactionId) {
            $this->markBillingPaid($billing->id, 'stripe', $sessionId ?? '', $transactionId);
        }

        return true;
    }

    private function markBillingPaid(
        int $billingId,
        string $gateway,
        string $orderId,
        string $transactionId
    ): Billing {
        return DB::transaction(function () use ($billingId, $gateway, $orderId, $transactionId) {
            $billing = Billing::whereKey($billingId)->lockForUpdate()->firstOrFail();

            if ($billing->payment_status === 'paid') {
                return $billing->load(['patient', 'items']);
            }

            $billing->update([
                'payment_status' => 'paid',
                'gateway' => $gateway,
                'gateway_order_id' => $orderId ?: $billing->gateway_order_id,
                'transaction_id' => $transactionId,
                'paid_at' => now(),
            ]);

            return $billing->load(['patient', 'items']);
        });
    }
}
