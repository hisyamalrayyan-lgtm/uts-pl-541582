<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    /**
     * Test /health returns 200 and healthy status structure.
     */
    public function test_health_endpoint_returns_healthy_when_services_are_up(): void
    {
        $response = $this->getJson('/health');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'healthy',
                'checks' => [
                    'database' => [
                        'status' => 'up',
                        'error'  => null,
                    ],
                    'cache' => [
                        'status' => 'up',
                        'error'  => null,
                    ],
                ],
            ])
            ->assertJsonStructure([
                'status',
                'timestamp',
                'checks' => [
                    'database' => ['status', 'error'],
                    'cache'    => ['status', 'error'],
                ],
            ]);
    }

    /**
     * Test /api/health returns 200 and healthy status structure.
     */
    public function test_api_health_endpoint_returns_healthy(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'healthy',
            ]);
    }
}
