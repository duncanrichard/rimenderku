<?php

namespace App\Services;

use Illuminate\Http\Client\Factory;
use RuntimeException;

class Fonnte
{
    public function __construct(private Factory $http) {}

    /** @param array<int, string> $targets */
    public function sendReminder(array $targets, string $message): void
    {
        if ($targets === []) {
            return;
        }

        $request = $this->http
            ->asForm()
            ->withOptions(['proxy' => ''])
            ->withHeaders(['Authorization' => $this->token()])
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(10);

        if (config('services.fonnte.verify_ssl') !== true) {
            $request->withoutVerifying();
        }

        $response = $request->post($this->endpoint(), [
            'target' => implode(',', $targets),
            'message' => $message,
            'countryCode' => '62',
        ])->throw();

        if ($response->json('status') !== true) {
            $reason = $response->json('reason');

            throw new RuntimeException(is_string($reason) && $reason !== ''
                ? 'Fonnte menolak pengiriman WhatsApp: '.$reason
                : 'Fonnte menolak pengiriman WhatsApp.');
        }
    }

    private function token(): string
    {
        $token = config('services.fonnte.token');

        if (! is_string($token) || $token === '') {
            throw new RuntimeException('FONNTE_TOKEN belum dikonfigurasi.');
        }

        return $token;
    }

    private function endpoint(): string
    {
        $endpoint = config('services.fonnte.endpoint');

        return is_string($endpoint) && $endpoint !== ''
            ? $endpoint
            : 'https://api.fonnte.com/send';
    }
}
