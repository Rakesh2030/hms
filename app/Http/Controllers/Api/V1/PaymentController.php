<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\BillingResource;
use App\Models\Billing;
use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends BaseV1Controller
{
    public function checkout(Request $request, Billing $billing, PaymentGatewayService $paymentService): JsonResponse
    {
        $this->authorize('view', $billing);

        $validated = $request->validate([
            'gateway' => ['nullable', 'in:razorpay,stripe'],
        ]);

        $payload = $paymentService->createCheckout($billing, $validated['gateway'] ?? null);

        return response()->json([
            'status' => true,
            'message' => 'Payment checkout initialized.',
            'data' => $payload,
        ]);
    }

    public function verify(Request $request, Billing $billing, PaymentGatewayService $paymentService): JsonResponse
    {
        $this->authorize('view', $billing);

        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        $updatedBilling = $paymentService->verifyRazorpayPayment(
            $billing,
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature']
        );

        return $this->item(new BillingResource($updatedBilling), 'Payment verified and recorded.');
    }

    public function webhook(Request $request, string $provider, PaymentGatewayService $paymentService): JsonResponse
    {
        $signatureHeader = $provider === 'stripe'
            ? $request->header('Stripe-Signature')
            : $request->header('X-Razorpay-Signature');

        $handled = $paymentService->handleWebhook($provider, $request->getContent(), $signatureHeader);

        if (! $handled) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid webhook signature or payload.',
            ], 400);
        }

        return response()->json([
            'status' => true,
            'message' => 'Webhook processed.',
        ]);
    }
}
