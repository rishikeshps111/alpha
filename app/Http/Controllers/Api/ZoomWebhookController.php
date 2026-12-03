<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ZoomWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ZoomWebhookController extends Controller
{
    public function handle(Request $request, ZoomWebhookService $zoomWebhookService): JsonResponse
    {
        try {
            $zoomWebhookService->assertValidSignature($request);

            $payload = $request->all();

            if (($payload['event'] ?? '') === 'endpoint.url_validation') {
                return response()->json(
                    $zoomWebhookService->buildEndpointValidationResponse((string) data_get($payload, 'payload.plainToken'))
                );
            }

            return response()->json($zoomWebhookService->handle($payload));
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 401);
        }
    }
}