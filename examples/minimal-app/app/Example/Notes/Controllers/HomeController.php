<?php

namespace Example\Notes\Controllers;

use Example\Notes\Views\HomeView;
use Pivel\Hydro2\Extensions\Route;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\HTTP\JsonResponse;
use Pivel\Hydro2\Models\HTTP\Method;
use Pivel\Hydro2\Models\HTTP\Request;
use Pivel\Hydro2\Models\HTTP\Response;
use Pivel\Hydro2\Models\HTTP\StatusCode;
use Pivel\Hydro2\Services\IConfigurationService;

class HomeController
{
    public function __construct(
        private Hydro2 $app,
        private IConfigurationService $configuration,
        private Request $request,
    ) {
    }

    #[Route(Method::GET, '')]
    public function Home(): Response
    {
        $message = $this->configuration->Get(
            'minimal_app.message',
            'Welcome to Hydro2.',
        ) ?? 'Welcome to Hydro2.';

        return new Response(
            (new HomeView($message))->Render($this->app),
            headers: ['Content-Type' => 'text/html; charset=utf-8'],
        );
    }

    #[Route(Method::POST, 'api/message')]
    public function SaveMessage(): Response
    {
        $message = $this->request->Args['message'] ?? null;
        if (!is_string($message) || trim($message) === '') {
            return new JsonResponse(
                ['error' => 'A non-empty message is required.'],
                StatusCode::BadRequest,
            );
        }

        $this->configuration->Set('minimal_app.message', $message);

        return new JsonResponse(['saved' => true]);
    }
}
