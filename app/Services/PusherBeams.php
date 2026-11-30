<?php

namespace App\Services;

use Illuminate\Http\Client\Factory;
use RuntimeException;

class PusherBeams
{
    public function __construct(private Factory $http) {}

    /** @return array{token: string} */
    public function tokenFor(string $userId): array
    {
        $issuedBy = $this->endpoint();
        $header = $this->encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = $this->encode([
            'iss' => $issuedBy,
            'sub' => $userId,
            'exp' => now()->addDay()->timestamp,
        ]);
        $signature = $this->base64Url(hash_hmac('sha256', $header.'.'.$payload, $this->secretKey(), true));

        return ['token' => $header.'.'.$payload.'.'.$signature];
    }

    public function publishToUser(string $userId, string $title, string $body, string $deepLink): void
    {
        $this->http
            ->withToken($this->secretKey())
            ->acceptJson()
            ->post($this->endpoint().'/publish_api/v1/instances/'.$this->instanceId().'/publishes/users', [
                'users' => [$userId],
                'web' => [
                    'time_to_live' => 604800,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                        'deep_link' => $deepLink,
                        'hide_notification_if_site_has_focus' => false,
                    ],
                ],
            ])
            ->throw();
    }

    public function configured(): bool
    {
        return is_string(config('services.pusher_beams.instance_id'))
            && config('services.pusher_beams.instance_id') !== ''
            && is_string(config('services.pusher_beams.secret_key'))
            && config('services.pusher_beams.secret_key') !== '';
    }

    /** @param array<string, mixed> $value */
    private function encode(array $value): string
    {
        $json = json_encode($value, JSON_THROW_ON_ERROR);

        return $this->base64Url($json);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function instanceId(): string
    {
        $instanceId = config('services.pusher_beams.instance_id');

        if (! is_string($instanceId) || $instanceId === '') {
            throw new RuntimeException('Pusher Beams instance ID belum dikonfigurasi.');
        }

        return $instanceId;
    }

    private function secretKey(): string
    {
        $secretKey = config('services.pusher_beams.secret_key');

        if (! is_string($secretKey) || $secretKey === '') {
            throw new RuntimeException('Pusher Beams secret key belum dikonfigurasi.');
        }

        return $secretKey;
    }

    private function endpoint(): string
    {
        $configuredEndpoint = config('services.pusher_beams.endpoint');

        if (is_string($configuredEndpoint) && $configuredEndpoint !== '') {
            return rtrim($configuredEndpoint, '/');
        }

        return 'https://'.$this->instanceId().'.pushnotifications.pusher.com';
    }
}
