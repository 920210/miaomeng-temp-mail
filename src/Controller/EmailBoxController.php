<?php

namespace App\Controller;

use App\DTO\Request\CreateEmailBoxRequestDto;
use App\DTO\Request\RestoreEmailBoxRequestDto;
use App\DTO\Request\ValidateEmailBoxRequestDto;
use App\DTO\Response\AccountEmailBoxDto;
use App\DTO\Response\CreateEmailBoxResponseDto;
use App\DTO\Response\ReceivedEmailResponseDto;
use App\DTO\Response\ReceivedEmailResponseListDto;
use App\DTO\Response\ValidateEmailBoxResponseDto;
use App\Entity\TemporaryEmailBox;
use App\Entity\User;
use App\Exception\EmailBox\EmailBoxAccessDeniedException;
use App\Exception\EmailBox\EmailBoxNotFoundException;
use App\Repository\TemporaryEmailBoxRepository;
use App\Service\Client\ClientIpRetriever;
use App\Service\Client\CloudflareCountryRetriever;
use App\Service\Handler\Domain\ChosenDomainResolver;
use App\Service\Handler\ReceivedEmail\ReceivedEmailsFetcher;
use App\Service\Handler\ReceivedEmail\ReceivedEmailUpdater;
use App\Service\Handler\TemporaryEmailBox\CreateEmailBoxHandler;
use App\Service\Handler\TemporaryEmailBox\TemporaryEmailBoxFetcher;
use App\Service\Handler\TemporaryEmailBox\TemporaryEmailBoxUpdater;
use App\Service\RateLimit\RateLimitService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class EmailBoxController extends AbstractController
{
    public function __construct(
        private TemporaryEmailBoxRepository $temporaryEmailBoxRepository,
        private CreateEmailBoxHandler $createEmailBoxHandler,
        private ReceivedEmailsFetcher $receivedEmailsFetcher,
        private ClientIpRetriever $clientIpRetriever,
        private ReceivedEmailUpdater $receivedEmailUpdater,
        private TemporaryEmailBoxFetcher $temporaryEmailBoxFetcher,
        private TemporaryEmailBoxUpdater $temporaryEmailBoxUpdater,
        private CloudflareCountryRetriever $cloudflareCountryRetriever,
        private ChosenDomainResolver $chosenDomainResolver,
        private EntityManagerInterface $entityManager,
        private Security $security,
        private RateLimitService $rateLimitService,
    ) {
    }

    #[Route('/api/email-box', name: 'api_create_email_box', methods: ['POST'])]
    public function createEmailBox(
        Request $request,
        #[MapRequestPayload] ?CreateEmailBoxRequestDto $createEmailBoxRequestDto = null,
    ): Response
    {
        $creatorIp = $this->clientIpRetriever->getClientIp($request);
        $countryCode = $this->cloudflareCountryRetriever->getCountryCode($request);

        $user = $this->currentUser();

        if (!$this->security->isGranted(User::ROLE_ADMIN)) {
            $this->rateLimitService->checkCreateEmailBox($creatorIp, $user?->getId());
        }

        $domain = $createEmailBoxRequestDto?->domain !== null
            ? $this->chosenDomainResolver->resolve($createEmailBoxRequestDto->domain)
            : null;

        $emailBox = $this->createEmailBoxHandler->create(
            $creatorIp,
            $countryCode,
            $domain,
            $user,
            $createEmailBoxRequestDto?->prefix,
        );

        return $this->json(CreateEmailBoxResponseDto::fromEntity($emailBox));
    }

    #[Route('/api/email-box/restore', name: 'api_restore_email_box', methods: ['POST'])]
    public function restoreEmailBox(
        Request $request,
        #[MapRequestPayload] RestoreEmailBoxRequestDto $restoreEmailBoxRequestDto,
    ): Response
    {
        if (!$this->security->isGranted(User::ROLE_ADMIN)) {
            $this->rateLimitService->checkRestoreEmailBox(
                $this->clientIpRetriever->getClientIp($request),
                $this->currentUser()?->getId(),
            );
        }

        $emailBox = $this->temporaryEmailBoxRepository->findOneByEmailInsensitive($restoreEmailBoxRequestDto->email);

        if ($emailBox === null || $emailBox->isDeleted()) {
            throw new EmailBoxNotFoundException();
        }

        $this->assertCanAccess($emailBox);

        return $this->json(CreateEmailBoxResponseDto::fromEntity($emailBox));
    }

    #[Route('/api/email-box/validate', name: 'api_email_box_validate', methods: ['POST'])]
    public function validateEmailBox(
        #[MapRequestPayload] ValidateEmailBoxRequestDto $validateEmailBoxRequestDto,
    ): Response
    {
        $emailBox = $this->temporaryEmailBoxRepository->findOneBy([
            'uuid' => $validateEmailBoxRequestDto->uuid,
            'email' => $validateEmailBoxRequestDto->email,
        ]);

        $isValid = false;
        if ($emailBox instanceof TemporaryEmailBox && !$emailBox->isDeleted()) {
            $owner = $emailBox->getOwner();
            $user = $this->currentUser();
            $isValid = $owner === null || ($user !== null && $user->getId() === $owner->getId());
        }

        return $this->json(new ValidateEmailBoxResponseDto(
            is_valid: $isValid,
        ));
    }

    #[Route('/api/email-box/{emailBoxUuid}/emails', name: 'api_get_email_box_messages', methods: ['GET'])]
    public function getEmailBoxByUuid(Uuid $emailBoxUuid): Response
    {
        $temporaryEmailBox = $this->resolveVisibleEmailBox($emailBoxUuid);
        $this->temporaryEmailBoxUpdater->markAsLastAccessedNow($temporaryEmailBox);

        $receivedEmails = $this->receivedEmailsFetcher->fetchByTemporaryEmailBox($temporaryEmailBox);

        $this->receivedEmailUpdater->markEmailsSubjectAsRead($receivedEmails);

        $receivedEmailsResponseDtos = array_map(
            fn ($receivedEmail) => ReceivedEmailResponseListDto::fromEntity($receivedEmail),
            $receivedEmails
        );

        return $this->json($receivedEmailsResponseDtos);
    }

    #[Route('/api/email-box/{emailBoxUuid}/email/{emailUuid}', name: 'api_get_email_box_one_message', methods: ['GET'])]
    public function getOneReceivedEmailMessage(Uuid $emailBoxUuid, Uuid $emailUuid): Response
    {
        $this->resolveVisibleEmailBox($emailBoxUuid);

        $receivedEmail = $this->receivedEmailsFetcher->findOneByTemporaryEmailBoxUuidAndReceivedEmailUuid($emailBoxUuid, $emailUuid);

        $this->receivedEmailUpdater->markEmailAsRead($receivedEmail);

        return $this->json(
            ReceivedEmailResponseDto::fromEntity(
                $receivedEmail
            )
        );
    }

    #[Route('/email-box/{emailBoxUuid}/email/{emailUuid}', name: 'api_view_email_box_one_message', methods: ['GET'])]
    public function viewOneReceivedEmailMessage(Uuid $emailBoxUuid, Uuid $emailUuid): Response
    {
        $this->resolveVisibleEmailBox($emailBoxUuid);

        $receivedEmail = $this->receivedEmailsFetcher->findOneByTemporaryEmailBoxUuidAndReceivedEmailUuid($emailBoxUuid, $emailUuid);

        return $this->render('email_box/view.html.twig', [
            'receivedEmail' => $receivedEmail,
        ]);
    }

    #[Route('/api/account/email-boxes', name: 'api_account_email_boxes', methods: ['GET'])]
    public function listMyEmailBoxes(): Response
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['error' => '请先登录。', 'code' => 401], Response::HTTP_UNAUTHORIZED);
        }

        $boxes = $this->temporaryEmailBoxRepository->findByOwner($user);

        return $this->json([
            'quota' => [
                'used' => count($boxes),
                'limit' => $this->createEmailBoxHandler->getQuota(),
            ],
            'boxes' => array_map(AccountEmailBoxDto::fromEntity(...), $boxes),
        ]);
    }

    #[Route('/api/email-box/{emailBoxUuid}', name: 'api_delete_email_box', methods: ['DELETE'])]
    public function deleteEmailBox(Uuid $emailBoxUuid): Response
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['error' => '请先登录。', 'code' => 401], Response::HTTP_UNAUTHORIZED);
        }

        $emailBox = $this->temporaryEmailBoxFetcher->fetchByUuid($emailBoxUuid);
        $this->assertOwnedByCurrentUser($emailBox, $user);

        if (!$emailBox->isDeleted()) {
            $emailBox->setDeletedAt(new \DateTimeImmutable());
            $this->entityManager->flush();
        }

        return $this->json(['ok' => true]);
    }

    #[Route('/api/email-box/{emailBoxUuid}/revive', name: 'api_revive_email_box', methods: ['POST'])]
    public function reviveEmailBox(Uuid $emailBoxUuid): Response
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['error' => '请先登录。', 'code' => 401], Response::HTTP_UNAUTHORIZED);
        }

        $emailBox = $this->temporaryEmailBoxFetcher->fetchByUuid($emailBoxUuid);
        $this->assertOwnedByCurrentUser($emailBox, $user);

        // Reviving restores the very slot that is already counted against the quota,
        // so it never consumes an extra slot and works even when the quota is full.
        if ($emailBox->isDeleted()) {
            $emailBox->setDeletedAt(null);
            $this->entityManager->flush();
        }

        return $this->json(CreateEmailBoxResponseDto::fromEntity($emailBox));
    }

    private function currentUser(): ?User
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user : null;
    }

    private function resolveVisibleEmailBox(Uuid $uuid): TemporaryEmailBox
    {
        $emailBox = $this->temporaryEmailBoxRepository->findOneBy(['uuid' => $uuid]);

        if ($emailBox === null || $emailBox->isDeleted()) {
            throw new EmailBoxNotFoundException();
        }

        $this->assertCanAccess($emailBox);

        return $emailBox;
    }

    private function assertCanAccess(TemporaryEmailBox $emailBox): void
    {
        $owner = $emailBox->getOwner();
        if ($owner === null) {
            return;
        }

        $user = $this->currentUser();
        if ($user === null || $user->getId() !== $owner->getId()) {
            throw new EmailBoxAccessDeniedException();
        }
    }

    private function assertOwnedByCurrentUser(TemporaryEmailBox $emailBox, User $user): void
    {
        $owner = $emailBox->getOwner();
        if ($owner === null || $owner->getId() !== $user->getId()) {
            throw new EmailBoxAccessDeniedException();
        }
    }
}
