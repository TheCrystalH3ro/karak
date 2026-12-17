<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Api\ApiException;
use App\Api\ErrorCode;
use App\Api\ErrorResponseFactory;
use App\Api\Listener\ApiExceptionListener;
use App\Game\Domain\RejectionReason;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ApiExceptionListenerTest extends TestCase
{
    private function handle(\Throwable $e, string $path = '/api/x', bool $debug = false): ExceptionEvent
    {
        $event = new ExceptionEvent($this->createStub(HttpKernelInterface::class), Request::create($path), HttpKernelInterface::MAIN_REQUEST, $e);
        (new ApiExceptionListener(new ErrorResponseFactory(), $debug))($event);

        return $event;
    }

    private function body(ExceptionEvent $event): array
    {
        return json_decode((string) $event->getResponse()->getContent(), true);
    }

    public function testUnexpectedErrorBecomesInternalErrorWithoutDetails(): void
    {
        $event = $this->handle(new \RuntimeException('tajná chyba'));

        self::assertSame(500, $event->getResponse()->getStatusCode());
        self::assertSame(['error' => ['code' => 'internal_error']], $this->body($event));
    }

    public function testDebugModeIncludesMessage(): void
    {
        self::assertSame('tajná chyba', $this->body($this->handle(new \RuntimeException('tajná chyba'), debug: true))['error']['message']);
    }

    public function testApiExceptionsKeepTheirStatusAndCode(): void
    {
        $event = $this->handle(ApiException::of(ErrorCode::NotInSession));
        self::assertSame(404, $event->getResponse()->getStatusCode());
        self::assertSame('not_in_session', $this->body($event)['error']['code']);

        $event = $this->handle(ApiException::rejected(RejectionReason::NotYourTurn));
        self::assertSame(409, $event->getResponse()->getStatusCode());
        self::assertSame('not_your_turn', $this->body($event)['error']['code']);
    }

    public function testPathsOutsideApiAreNotTouched(): void
    {
        self::assertNull($this->handle(new \RuntimeException('x'), '/_profiler')->getResponse());
    }
}
