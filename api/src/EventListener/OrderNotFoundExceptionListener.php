<?php

namespace App\EventListener;

use App\Exception\OrderNotFoundException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;

#[AsEventListener(event: 'kernel.exception')]
final class OrderNotFoundExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if ($exception instanceof OrderNotFoundException) {
            $event->setResponse(new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_NOT_FOUND));
        }
    }
}
