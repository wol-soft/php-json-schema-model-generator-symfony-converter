<?php

declare(strict_types=1);

namespace App\Event;

use PHPModelGenerator\Exception\JSONModelValidationException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class ExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if (
            !$exception instanceof BadRequestHttpException ||
            !$exception->getPrevious() instanceof JSONModelValidationException
        ) {
            return;
        }

        $event->setResponse(new JsonResponse(['error' => $exception->getMessage()], $exception->getStatusCode()));
    }
}
