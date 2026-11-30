<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PusherBeamsAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_device_receives_token_for_its_own_uuid(): void
    {
        config()->set('services.pusher_beams.instance_id', 'instance-id');
        config()->set('services.pusher_beams.secret_key', 'secret-key');
        config()->set('services.pusher_beams.endpoint', 'https://beams.test');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson(route('notifications.beams-auth', [
            'user_id' => $user->id,
        ]));

        $response->assertOk()->assertJsonStructure(['token']);

        $payload = json_decode($this->decodeJwtPart(explode('.', $response->json('token'))[1]), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($user->id, $payload['sub']);
        $this->assertSame('https://beams.test', $payload['iss']);
    }

    public function test_device_cannot_request_token_for_another_user(): void
    {
        config()->set('services.pusher_beams.instance_id', 'instance-id');
        config()->set('services.pusher_beams.secret_key', 'secret-key');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('notifications.beams-auth', ['user_id' => User::factory()->create()->id]))
            ->assertForbidden();
    }

    private function decodeJwtPart(string $value): string
    {
        $padding = (4 - mb_strlen($value) % 4) % 4;

        return base64_decode(strtr($value.str_repeat('=', $padding), '-_', '+/'), true);
    }
}
