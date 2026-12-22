<?php

namespace App\Service\Handler\TemporaryEmailBox;

use App\Repository\TemporaryEmailBoxRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Addresses never expire (喵盟-style): only the received emails are purged, the inbox itself is kept forever
 * so its owner can restore it at any time. Kept as a service for backwards compatibility.
 */
class DeleteOldEmailBoxesHandler
{
    public function __construct(
        private TemporaryEmailBoxRepository $temporaryEmailBoxRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function deleteOlderThan(\DateTimeImmutable $olderThan): int
    {
        return 0;
    }
}
