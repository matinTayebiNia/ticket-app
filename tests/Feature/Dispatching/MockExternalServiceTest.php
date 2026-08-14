<?php

declare(strict_types=1);

namespace Tests\Feature\Dispatching;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MockExternalServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rejects_requests_without_the_correct_token(): void
    {
        $this->postJson('/mock-external-service/deliver', [], ['X-Mock-Token' => 'wrong'])
            ->assertForbidden();

        $this->postJson('/mock-external-service/deliver')
            ->assertForbidden();
    }

    public function test_it_returns_either_200_or_500_for_a_correctly_authenticated_request(): void
    {
        $response = $this->postJson('/mock-external-service/deliver', [], [
            'X-Mock-Token' => config('dispatching.mock_service_token'),
        ]);

        $this->assertContains($response->status(), [200, 500]);
    }
}
