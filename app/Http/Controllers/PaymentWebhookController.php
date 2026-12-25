<?php

namespace App\Http\Controllers;

use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __construct(protected PaymentGatewayService $paymentGatewayService)
    {
    }

    /**
     * Endpoint Webhook / Callback resmi untuk verifikasi otomatis pembayaran Gateway (Sandbox & Production).
     */
    public function handle(Request $request): JsonResponse
    {
        $result = $this->paymentGatewayService->handleWebhookNotification($request->all());

        return response()->json([
            'ok'             => $result['ok'],
            'message'        => $result['message'],
            'kode_order'     => $result['kode_order'] ?? null,
            'order_status'   => $result['order_status'] ?? null,
            'payment_status' => $result['payment_status'] ?? null,
        ], $result['code']);
    }
}
