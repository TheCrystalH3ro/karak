<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Api\ApiException;
use App\Api\ErrorCode;
use App\Api\ErrorResponseFactory;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -10)]
final class ApiExceptionListener
{
    public function __construct(
        private readonly ErrorResponseFactory $responses,
        #[Autowire('%kernel.debug%')] private readonly bool $debug
    )
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api'))
            return;

        $e = $event->getThrowable();
        $detail = $this->debug && !$e instanceof ApiException ? $e->getMessage() : null;

        $event->setResponse(match(true)
        {
            $e instanceof ApiException => $this->responses->build($e->errorCode, $e->status, $e->fields),
            $e instanceof HttpExceptionInterface && $e->getPrevious() instanceof ValidationFailedException => $this->responses->create(ErrorCode::ValidationFailed, $this->fieldsFrom($e->getPrevious())),
            $e instanceof HttpExceptionInterface => $this->responses->create(ErrorCode::fromHttpStatus($e->getStatusCode()), message: $detail),
            $e instanceof AuthenticationException => $this->responses->create(ErrorCode::Unauthorized),
            $e instanceof AccessDeniedException => $this->responses->create(ErrorCode::Forbidden),
            default => $this->responses->create(ErrorCode::InternalError, message: $detail),
        });
    }

    private function fieldsFrom(ValidationFailedException $e): array
    {
        $fields = [];

        foreach ($e->getViolations() as $violation)
        {
            $fields[$violation->getPropertyPath()] ??= (string) $violation->getMessage();
        }

        return $fields;
    }
}
