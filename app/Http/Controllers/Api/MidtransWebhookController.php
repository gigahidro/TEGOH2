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
        $payload = $request->all();

        Log::info('Midtrans Webhook Received', ['payload' => $payload]);

        // Verifikasi signature key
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
