<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    protected MidtransService $midtransService;

    public function __construct(MidtransService $midtransService)
    {
        $this->midtransService = $midtransService;
    }

    public function handle(Request $request): JsonResponse
    {
        // Tangani GET / HEAD request (uji coba browser atau bot checker URL Midtrans)
        if ($request->isMethod('get') || $request->isMethod('head')) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Midtrans Payment Webhook endpoint is active and ready to receive POST notifications.',
                'environment' => config('services.midtrans.is_production') ? 'production' : 'sandbox',
                'timestamp' => now()->toIso8601String(),
            ], 200);
        }

        $payload = $request->all();

        Log::info('Midtrans Webhook Received', ['payload' => $payload]);

        // Tangani ping kosong atau probe tanpa payload dari tool testing URL
        if (empty($payload) || empty($payload['order_id'])) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Webhook probe received successfully.',
            ], 200);
        }

        // Tangani test notification dummy dari simulator atau MAP test button
        $orderIdLower = strtolower((string) ($payload['order_id'] ?? ''));
        if (in_array($orderIdLower, ['test', 'ping', 'check', 'sample']) || str_starts_with($orderIdLower, 'test-') || str_starts_with($orderIdLower, 'sample-')) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Test notification processed successfully.',
                'order_id' => $payload['order_id'],
            ], 200);
        }

        // Verifikasi signature key untuk transaksi riil
        if (!$this->midtransService->verifySignature($payload)) {
            Log::warning('Midtrans Webhook: Invalid Signature Key', ['payload' => $payload]);
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid signature key',
            ], 400);
        }

        $result = $this->midtransService->handleWebhook($payload);

        return response()->json($result);
    }
}
