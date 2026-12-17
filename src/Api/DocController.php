<?php

declare(strict_types=1);

namespace App\Api;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DocController
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/docs/openapi.yaml')]
        private readonly string $specFile
    ) {}

    #[Route('/api/doc', methods: ['GET'])]
    public function ui(): Response
    {
        return new Response(<<<'HTML'
            <!DOCTYPE html>
            <html lang="sk">
            <head>
              <meta charset="utf-8">
              <title>Karak API</title>
              <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
            </head>
            <body>
              <div id="swagger-ui"></div>
              <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
              <script>
                SwaggerUIBundle({ url: '/api/doc.yaml', dom_id: '#swagger-ui', persistAuthorization: true });
              </script>
            </body>
            </html>
        HTML);
    }

    #[Route('/api/doc.yaml', methods: ['GET'])]
    public function spec(): Response
    {
        return new Response((string) file_get_contents($this->specFile), 200, ['Content-Type' => 'application/yaml']);
    }
}
