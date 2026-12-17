<?php

declare(strict_types=1);

namespace App\Identity;

use App\Identity\Infrastructure\DoctrineUserRepository;
use Doctrine\ORM\Mapping as ORM;
use Override;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: DoctrineUserRepository::class)]
#[ORM\Table(name: "users")]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue()]
    #[ORM\Column()]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    private string $username;

    #[ORM\Column(length: 255)]
    private string $password;

    #[ORM\Column()]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $username)
    {
        $this->username = $username;
        $this->createdAt = new \DateTimeImmutable();
    }

    #[Override]
    public function getUserIdentifier(): string
    {
        return $this->username;
    }

    #[Override]
    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    #[Override]
    public function eraseCredentials(): void
    {
    }

    public function setId(int $id) : void
    {
        $this->id = $id;
    }

    public function id() : ?int
    {
        return $this->id;
    }

    public function username() : string
    {
        return $this->username;
    }

    public function setPassword(string $password) : void
    {
        $this->password = $password;
    }

    #[Override]
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function createdAt() : \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
