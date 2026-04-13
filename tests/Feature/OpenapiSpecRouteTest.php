<?php

namespace Tests\Feature;

use Tests\TestCase;

class OpenapiSpecRouteTest extends TestCase
{
    public function test_openapi_spec_is_served(): void
    {
        $response = $this->get('/openapi.yaml');
        $response->assertOk();
        $this->assertStringContainsString(
            'application/yaml',
            strtolower($response->headers->get('Content-Type', ''))
        );
    }
}
