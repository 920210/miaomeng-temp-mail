<?php

namespace App\Repository;

use App\Entity\RateLimitSetting;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RateLimitSetting>
 */
class RateLimitSettingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RateLimitSetting::class);
    }

    public function findCurrent(): ?RateLimitSetting
    {
        return $this->findOneBy([], ['id' => 'ASC']);
    }

    public function getOrCreate(): RateLimitSetting
    {
        $setting = $this->findCurrent();
        if ($setting instanceof RateLimitSetting) {
            return $setting;
        }

        $setting = new RateLimitSetting();
        $this->getEntityManager()->persist($setting);
        $this->getEntityManager()->flush();

        return $setting;
    }
}