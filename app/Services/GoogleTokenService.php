<?php

namespace App\Services;

use Google\Client;
use Illuminate\Validation\ValidationException;

class GoogleTokenService
{
    public function verify(string $idToken): array
    {
        $clientId = config('services.google.client_id');

        if (!$clientId) {
            throw new \RuntimeException(
                'Google authentication is not configured.'
            );
        }

        $client = new Client([
            'client_id' => $clientId,
        ]);

        $payload = $client->verifyIdToken($idToken);

        if (
            !$payload ||
            empty($payload['sub']) ||
            empty($payload['email']) ||
            !($payload['email_verified'] ?? false)
        ) {
            throw ValidationException::withMessages([
                'id_token' => ['The Google authentication token is invalid.'],
            ]);
        }

        return [
            'google_id' => $payload['sub'],
            'email' => strtolower(trim($payload['email'])),
            'name' => $payload['name'] ?? null,
        ];
    }
}