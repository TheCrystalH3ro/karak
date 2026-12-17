<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use Override;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Jwt\TokenFactoryInterface;
use Symfony\Component\Mercure\Update;

final class FakeHub implements HubInterface
{
    /**
     * @var Update[]
     */
    private array $published = [];

    public function __construct(
        private readonly string $publicUrl,
        private readonly ?TokenFactoryInterface $jwtFactory = null,
    ) {
    }

    #[Override]
    public function publish(Update $update): string
    {
        $this->published[] = $update;
        return 'fake-id';
    }

    /**
     * @return Update[]
     */
    public function getPublished() : array
    {
        return $this->published;
    }

    #[Override]
    public function getFactory(): ?TokenFactoryInterface
    {
        return $this->jwtFactory;
    }

    #[Override]
    public function getPublicUrl(): string
    {
        return $this->publicUrl;
    }
}
