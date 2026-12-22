<?php

namespace App\Service\Handler\TemporaryEmailBox;

use App\Entity\Domain;
use App\Entity\TemporaryEmailBox;
use App\Entity\User;
use App\Exception\Domain\ThereAreNoDomainsException;
use App\Exception\EmailBox\EmailBoxPrefixRequiresLoginException;
use App\Exception\EmailBox\EmailBoxPrefixTakenException;
use App\Exception\EmailBox\EmailBoxQuotaExceededException;
use App\Repository\DomainRepository;
use App\Repository\TemporaryEmailBoxRepository;
use App\Service\Factory\TemporaryEmailBoxFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class CreateEmailBoxHandler
{
    public function __construct(
        private DomainRepository $domainRepository,
        private TemporaryEmailBoxFactory $emailBoxFactory,
        private EntityManagerInterface $entityManager,
        private TemporaryEmailBoxGenerator $temporaryEmailBoxGenerator,
        private TemporaryEmailBoxRepository $temporaryEmailBoxRepository,
        #[Autowire(env: 'PRIVATE_EMAIL_QUOTA')]
        private string $privateEmailQuota = '10',
    ) {
    }

    public function getQuota(): int
    {
        return max(1, (int) $this->privateEmailQuota);
    }

    /**
     * When no domain is given, a random active non-premium domain is used.
     * Callers are responsible for authorizing an explicitly chosen domain.
     *
     * Logged-in users get personal addresses (owned + limited by quota). The prefix can only be
     * customized by logged-in users.
     */
    public function create(
        string $creatorIp,
        ?string $countryCode,
        ?Domain $domain = null,
        ?User $owner = null,
        ?string $prefix = null,
    ): TemporaryEmailBox {
        $prefix = $prefix !== null ? trim($prefix) : null;
        if ($prefix === '') {
            $prefix = null;
        }

        if ($prefix !== null && $owner === null) {
            throw new EmailBoxPrefixRequiresLoginException();
        }

        if ($owner !== null && $this->temporaryEmailBoxRepository->countByOwner($owner) >= $this->getQuota()) {
            throw new EmailBoxQuotaExceededException($this->getQuota());
        }

        $domain ??= $this->domainRepository->findOneActiveRandomNonPremiumDomain();

        if ($domain === null) {
            throw new ThereAreNoDomainsException();
        }

        if ($prefix !== null) {
            $prefix = mb_strtolower($prefix);
            $emailAddress = $prefix . '@' . $domain->getDomain();

            if ($this->temporaryEmailBoxRepository->findOneByEmailInsensitive($emailAddress) !== null) {
                throw new EmailBoxPrefixTakenException();
            }
        } else {
            $emailAddress = $this->temporaryEmailBoxGenerator->generateUniqueEmailAddress($domain->getDomain());
        }

        $emailBox = $this->emailBoxFactory->create($emailAddress, $creatorIp, $countryCode);

        if ($owner !== null) {
            $emailBox->setOwner($owner);
        }

        $this->entityManager->persist($emailBox);
        $this->entityManager->flush();

        return $emailBox;
    }
}
