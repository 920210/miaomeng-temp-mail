<?php

namespace App\Entity;

use App\Entity\TemporaryEmailBox;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ROLE_USER = 'ROLE_USER';
    public const ROLE_ADMIN = 'ROLE_ADMIN';
    public const ROLE_PREMIUM = 'ROLE_PREMIUM';

    public const ROLES = [self::ROLE_USER, self::ROLE_ADMIN, self::ROLE_PREMIUM];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column(nullable: true)]
    private ?string $password = null;

    /**
     * @var Collection<int, TemporaryEmailBox>
     */
    #[ORM\OneToMany(targetEntity: TemporaryEmailBox::class, mappedBy: 'owner')]
    private Collection $temporaryEmailBoxes;

    #[ORM\Column(length: 100, unique: true, nullable: true)]
    private ?string $linuxdoId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $displayName = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $avatarUrl = null;

    #[ORM\Column(nullable: true)]
    private ?int $linuxdoTrustLevel = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * 管理员为单个普通用户设置的每分钟生成邮箱上限；null 表示沿用后台“限速设置”的全局默认值。
     */
    #[ORM\Column(nullable: true)]
    private ?int $rateLimitPerMinute = null;

    public function __construct()
    {
        $this->temporaryEmailBoxes = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = self::ROLE_USER;

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getNewPassword(): string
    {
        return '';
    }

    public function setNewPassword(?string $password): static
    {
        if ($password === null || $password === '') {
            return $this;
        }

        $this->password = password_hash($password, PASSWORD_ARGON2ID);

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password ?? '');

        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, to be removed when upgrading to Symfony 8
    }

    public function getLinuxdoId(): ?string
    {
        return $this->linuxdoId;
    }

    public function setLinuxdoId(?string $linuxdoId): static
    {
        $this->linuxdoId = $linuxdoId;

        return $this;
    }

    public function getDisplayName(): ?string
    {
        return $this->displayName;
    }

    public function setDisplayName(?string $displayName): static
    {
        $this->displayName = $displayName;

        return $this;
    }

    public function getAvatarUrl(): ?string
    {
        return $this->avatarUrl;
    }

    public function setAvatarUrl(?string $avatarUrl): static
    {
        $this->avatarUrl = $avatarUrl;

        return $this;
    }

    public function getLinuxdoTrustLevel(): ?int
    {
        return $this->linuxdoTrustLevel;
    }

    public function setLinuxdoTrustLevel(?int $linuxdoTrustLevel): static
    {
        $this->linuxdoTrustLevel = $linuxdoTrustLevel;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getRateLimitPerMinute(): ?int
    {
        return $this->rateLimitPerMinute;
    }

    public function setRateLimitPerMinute(?int $rateLimitPerMinute): static
    {
        $this->rateLimitPerMinute = $rateLimitPerMinute !== null && $rateLimitPerMinute > 0
            ? $rateLimitPerMinute
            : null;

        return $this;
    }

    public function __toString(): string
    {
        return $this->displayName ?: (string) $this->email;
    }

    /**
     * @return Collection<int, TemporaryEmailBox>
     */
    public function getTemporaryEmailBoxes(): Collection
    {
        return $this->temporaryEmailBoxes;
    }

    public function addTemporaryEmailBox(TemporaryEmailBox $temporaryEmailBox): static
    {
        if (!$this->temporaryEmailBoxes->contains($temporaryEmailBox)) {
            $this->temporaryEmailBoxes->add($temporaryEmailBox);
            $temporaryEmailBox->setOwner($this);
        }

        return $this;
    }

    public function removeTemporaryEmailBox(TemporaryEmailBox $temporaryEmailBox): static
    {
        if ($this->temporaryEmailBoxes->removeElement($temporaryEmailBox)) {
            // set the owning side to null (unless already changed)
            if ($temporaryEmailBox->getOwner() === $this) {
                $temporaryEmailBox->setOwner(null);
            }
        }

        return $this;
    }
}
