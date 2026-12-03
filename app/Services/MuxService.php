<?php

namespace App\Services;

use MuxPhp\Api\AssetsApi;
use MuxPhp\Api\DirectUploadsApi;
use MuxPhp\Configuration;
use MuxPhp\Models\CreateAssetRequest;
use MuxPhp\Models\CreateUploadRequest;
use MuxPhp\Models\PlaybackPolicy;
use Firebase\JWT\JWT;

class MuxService
{
    private Configuration $config;
    private \GuzzleHttp\Client $httpClient;

    public function __construct()
    {
        $this->config = Configuration::getDefaultConfiguration()
            ->setUsername(config('services.mux.token_id'))
            ->setPassword(config('services.mux.token_secret'));

        $this->httpClient = new \GuzzleHttp\Client($this->httpClientOptions());
    }

    private function httpClientOptions(): array
    {
        $verify = (bool) config('services.mux.ssl_verify', true);
        $caBundlePath = config('services.mux.ca_bundle');

        // Prefer explicit CA bundle path when provided. Falls back to default verify behavior.
        if (!empty($caBundlePath)) {
            return ['verify' => $caBundlePath];
        }

        return ['verify' => $verify];
    }

    /**
     * Create a Mux Direct Upload URL and return [upload_id, upload_url].
     */
    public function createDirectUpload(): array
    {
        $api = new DirectUploadsApi($this->httpClient, $this->config);

        $request = new CreateUploadRequest([
            'new_asset_settings' => new CreateAssetRequest([
                'playback_policy' => [PlaybackPolicy::SIGNED],
            ]),
            'cors_origin' => '*',
        ]);

        $response = $api->createDirectUpload($request);
        $upload = $response->getData();

        return [
            'upload_id' => $upload->getId(),
            'upload_url' => $upload->getUrl(),
        ];
    }

    /**
     * Fetch the asset ID from a completed upload.
     * Returns null if the upload is not yet complete or asset is not ready.
     */
    public function getAssetFromUpload(string $uploadId): ?array
    {
        $api = new DirectUploadsApi($this->httpClient, $this->config);
        $response = $api->getDirectUpload($uploadId);
        $upload = $response->getData();

        $assetId = $upload->getAssetId();
        if (!$assetId) {
            return null;
        }

        $assetsApi = new AssetsApi($this->httpClient, $this->config);
        $assetResponse = $assetsApi->getAsset($assetId);
        $asset = $assetResponse->getData();

        $playbackIds = $asset->getPlaybackIds();
        $playbackId = $playbackIds ? $playbackIds[0]->getId() : null;

        return [
            'asset_id'    => $asset->getId(),
            'playback_id' => $playbackId,
            'status'      => $asset->getStatus(), // preparing | ready | errored
        ];
    }

    /**
     * Generate a signed playback JWT token, valid for 24 hours unless a deadline is supplied.
     * Uses RS256 with the Mux signing key (PEM private key, base64 encoded in .env).
     */
    public function generatePlaybackToken(string $playbackId, ?\DateTimeInterface $expiresAt = null): array
    {
        $keyId     = config('services.mux.signing_key_id');
        $keySecret = config('services.mux.signing_private_key'); // base64-encoded PEM

        $legacy = config('services.mux.legacy_signing', []);
        if (!empty($legacy['key_id']) && !empty($legacy['private_key'])
            && in_array($playbackId, $legacy['playback_ids'] ?? [], true)) {
            $keyId = $legacy['key_id'];
            $keySecret = $legacy['private_key'];
        }

        $expiresAt ??= now()->addHours(24);

        $payload = [
            'sub' => $playbackId,
            'aud' => 'v',                       // 'v' = video playback
            'exp' => $expiresAt->getTimestamp(),
            'kid' => $keyId,
        ];

        $privateKey = base64_decode($keySecret);
        $token = JWT::encode($payload, $privateKey, 'RS256');

        return [
            'token'      => $token,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Delete a Mux asset by asset ID.
     */
    public function deleteAsset(string $assetId): void
    {
        $api = new AssetsApi($this->httpClient, $this->config);
        $api->deleteAsset($assetId);
    }
}
