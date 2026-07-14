<?php

declare(strict_types=1);

namespace App\Repository\Doctrine;

use App\Entity\Models\User;
use App\Repository\UserRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Override;

class DoctrineUserRepository extends ServiceEntityRepository implements UserRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        return parent::__construct($registry, User::class);
    }

    #[Override]
    public function get(int $id): ?User
    {
        return $this->find($id);
    }

    #[Override]
    public function save(User $user): void
    {
        $em = $this->getEntityManager();
        $em->persist($user);
        $em->flush();
    }

    #[Override]
    public function persist(User $user): void
    {
        $this->getEntityManager()->persist($user);
    }

    #[Override]
    public function findByUsername(string $username): ?User
    {
        return $this->findOneBy(["username" => $username]);
    }
}
