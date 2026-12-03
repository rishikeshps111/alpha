<?php

namespace App\Services;

use App\Models\RegistrationGuestSession;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class RegistrationWfaBridge
{
    public function unlock(RegistrationGuestSession $visit, string $passcode): ?Response
    {
        return $this->request('POST', 'unlock', [
            'visit_id' => $visit->id,
            'expected_owner_id' => $visit->wfa_owner_id,
            'passcode' => $passcode,
            'guest_name' => $visit->application->name,
            'guest_mobile' => $visit->application->mobile,
        ]);
    }

    public function access(RegistrationGuestSession $visit): ?Response
    {
        return $this->request('GET', 'access', grant: $visit->wfa_grant_token);
    }

    public function upload(RegistrationGuestSession $visit, string $key, array $fields, array $files): ?Response
    {
        return $this->request('POST', 'documents', $fields, $visit->wfa_grant_token, $key, $files);
    }

    public function verifyPasscode(string $passcode): ?Response
    {
        return $this->request('POST', 'verify', ['passcode' => $passcode]);
    }

    public function uploadWithPasscode(string $passcode, string $key, array $fields, array $files): ?Response
    {
        return $this->request('POST', 'documents', ['passcode' => $passcode, ...$fields], key: $key, files: $files);
    }

    private function request(string $method, string $path, array $fields = [], ?string $grant = null, ?string $key = null, array $files = []): ?Response
    {
        $url = config('registration-intake.wfa_url');
        $bridgeKey = config('registration-intake.bridge_key');
        if (!$url || !is_string($bridgeKey) || strlen($bridgeKey) < 32) {
            return null;
        }

        $client = Http::acceptJson()->withHeaders(['X-Registration-Bridge-Key' => $bridgeKey])
            ->connectTimeout(4)->timeout($files ? 30 : 8)->withoutRedirecting();
        if ($grant) {
            $client->withToken($grant);
        }
        if ($key) {
            $client->withHeaders(['Idempotency-Key' => $key]);
        }

        $streams = [];
        try {
            foreach ($files as $field => $file) {
                $stream = fopen($file->getPathname(), 'rb');
                $streams[] = $stream;
                $client->attach($field, $stream, $field.'.'.$file->extension());
            }

            $options = $files ? ['multipart' => $fields] : ($method === 'POST' ? ['json' => $fields] : []);
            return $client->send($method, rtrim($url, '/').'/api/internal/registration-intake/'.$path, $options);
        } catch (ConnectionException) {
            return null;
        } finally {
            foreach ($streams as $stream) {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }
    }
}
