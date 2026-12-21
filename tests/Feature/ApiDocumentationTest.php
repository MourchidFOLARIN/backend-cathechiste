<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    public function test_html_documentation_is_available(): void
    {
        $response = $this->get('/docs');

        $response->assertOk()
            ->assertSee('API de gestion de la catéchèse', false)
            ->assertSee('POST /api/auth/login', false)
            ->assertSee('TOKEN_SANCTUM', false);
    }

    public function test_openapi_specification_is_available(): void
    {
        $response = $this->get('/docs/openapi.yaml');

        $response->assertOk();

        $content = $response->getContent();

        $this->assertIsString($content);
        $this->assertStringContainsString('openapi: 3.0.3', $content);
        $this->assertStringContainsString('API de gestion de la catéchèse', $content);
        $this->assertStringContainsString('/api/auth/login', $content);
    }

    public function test_postman_collection_is_available(): void
    {
        $response = $this->get('/docs/collection.json');

        $response->assertOk()
            ->assertJsonPath('info.name', 'API de gestion de la catéchèse')
            ->assertJsonPath('variable.0.key', 'baseUrl');
    }

    public function test_documentation_asset_is_available(): void
    {
        $this->get('/docs/css/theme-default.style.css')->assertOk();
    }

    public function test_missing_documentation_file_returns_404(): void
    {
        $this->get('/docs/fichier-inexistant.json')->assertNotFound();
    }
}
