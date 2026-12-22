<?php

namespace App\Service\Handler\Domain;

use App\Entity\Domain;
use App\Entity\User;
use App\Exception\Domain\DomainNotAvailableException;
use App\Repository\DomainRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Resolves a domain explicitly chosen by the client.
 * Logged-in users may choose any active public (non-premium) domain; premium domains still require ROLE_PREMIUM.
 */
class ChosenDomainResolver
{
    public function __construct(
        private DomainRepository $domainRepository,
        private Security $security,
    ) {
    }

    public function resolve(string $domainName): Domain
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new DomainNotAvailableException();
        }

        $domain = $this->domainRepository->findOneActiveByDomain($domainName);

        if ($domain === null) {
            throw new DomainNotAvailableException();
        }

        if ($domain->isPremium() && !$this->security->isGranted(User::ROLE_PREMIUM)) {
            throw new DomainNotAvailableException();
        }

        return $domain;
    }
}
