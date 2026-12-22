<?php

namespace App\Repository;

use App\Entity\TemporaryEmailBox;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TemporaryEmailBox>
 */
class TemporaryEmailBoxRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TemporaryEmailBox::class);
    }

    /**
     * Every address ever created by the user, including soft-deleted ones (they keep consuming quota).
     *
     * @return list<TemporaryEmailBox>
     */
    public function findByOwner(User $owner): array
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.owner = :owner')
            ->setParameter('owner', $owner)
            ->orderBy('t.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countByOwner(User $owner): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.owner = :owner')
            ->setParameter('owner', $owner)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findOneByEmailInsensitive(string $email): ?TemporaryEmailBox
    {
        return $this->createQueryBuilder('t')
            ->andWhere('LOWER(t.email) = :email')
            ->setParameter('email', mb_strtolower(trim($email)))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOlderThan(\DateTimeImmutable $olderThan): array
    {
        return $this->createQueryBuilder('t')
            ->where('t.createdAt < :olderThan')
            ->setParameter('olderThan', $olderThan)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<array{countryCode: string, emailBoxCount: int|string}>
     */
    public function findTopCountriesByEmailBoxCount(int $limit = 5): array
    {
        return $this->createQueryBuilder('t')
            ->select('t.countryCode AS countryCode, COUNT(t.id) AS emailBoxCount')
            ->where('t.countryCode IS NOT NULL')
            ->groupBy('t.countryCode')
            ->orderBy('emailBoxCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }
}
