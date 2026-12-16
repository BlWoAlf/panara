<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;

#[AsEventListener(priority: 16)]
final class AuthRequestListener
{
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!in_array($request->attributes->get('_route'), ['auth_login', 'auth_register', 'refresh_token', 'auth_logout'], true)) {
            return;
        }

        // Require a CORS preflight for cross-origin browser requests before the firewall runs.
        if ($request->getContentTypeFormat() !== 'json') {
            $event->setResponse(new JsonResponse(['message' => 'Ожидается application/json.'], Response::HTTP_UNSUPPORTED_MEDIA_TYPE));
        }
    }
}
