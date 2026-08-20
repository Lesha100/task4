<?php

namespace App\Repository;

use App\Entity\User;
use App\Enum\UserStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    private const SORT_FIELDS = [
        'name' => 'u.name',
        'email' => 'u.email',
        'lastLoginAt' => 'u.lastLoginAt',
        'status' => 'u.status',
        'createdAt' => 'u.createdAt',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy([
            'email' => mb_strtolower(trim($email)),
        ]);
    }

    public function findAllOrdered(
        string $sort = 'lastLoginAt',
        string $direction = 'desc',
    ): array {
        $sortField = self::SORT_FIELDS[$sort] ?? self::SORT_FIELDS['lastLoginAt'];

        $direction = strtolower($direction);

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $queryBuilder = $this->createQueryBuilder('u')
            ->orderBy($sortField, strtoupper($direction));

        if ($sort === 'lastLoginAt') {
            $queryBuilder
                ->addOrderBy('u.createdAt', 'DESC');
        } else {
            $queryBuilder
                ->addOrderBy('u.createdAt', 'DESC');
        }

        return $queryBuilder
            ->getQuery()
            ->getResult();
    }

    public function findAllOrderedByActivity(): array
    {
        return $this->findAllOrdered(
            'lastLoginAt',
            'desc'
        );
    }

    public function findUnverified(): array
    {
        return $this->findBy([
            'status' => UserStatus::UNVERIFIED,
        ]);
    }

    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->createQueryBuilder('u')
            ->andWhere('u.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }

    public function findById(int $id): ?User
    {
        return $this->find($id);
    }

    public function findExistingActiveUser(int $id): ?User
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.id = :id')
            ->andWhere('u.status != :blocked')
            ->setParameter('id', $id)
            ->setParameter('blocked', UserStatus::BLOCKED)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy([
            'email' => mb_strtolower(trim($email)),
        ]);
    }

    public function findAllOrderedByCreatedAt(): array
    {
        return $this->createQueryBuilder('u')
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
