<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[UniqueEntity(fields: ['email'], message: 'An account already exists with this email address.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    // Role constants
    public const ROLE_USER = 1;
    public const ROLE_ADMIN = 2;

    public const ROLE_MAP = [
        self::ROLE_USER  => 'ROLE_USER',
        self::ROLE_ADMIN => 'ROLE_ADMIN',
    ];

    // Age group constants
    public const AGE_GROUP_CHILDREN = 'Children';
    public const AGE_GROUP_YOUTH = 'Youth';
    public const AGE_GROUP_ADULT = 'Adult';

    // Membership status constants
    public const STATUS_ACTIVE = 'Active';
    public const STATUS_INACTIVE = 'Inactive';
    public const STATUS_TRANSFERRED = 'Transferred';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    #[ORM\Column(type: 'smallint')]
    private int $role = self::ROLE_USER;

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 100)]
    #[Assert\Regex(
        pattern: '/^[\p{L}\p{N}\s\'-]+$/u',
        message: 'First name contains invalid characters.',
    )]
    private ?string $firstName = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    #[Assert\Regex(
        pattern: '/^[\p{L}\p{N}\s\'-]+$/u',
        message: 'Middle name contains invalid characters.',
    )]
    private ?string $middleName = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 100)]
    #[Assert\Regex(
        pattern: '/^[\p{L}\p{N}\s\'-]+$/u',
        message: 'Last name contains invalid characters.',
    )]
    private ?string $lastName = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $gender = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $address = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateOfBirth = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $ageGroup = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Length(max: 30)]
    private ?string $phoneNumber = null;

    #[ORM\ManyToOne(targetEntity: Church::class, inversedBy: 'members')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Church $church = null;

    #[ORM\ManyToOne(targetEntity: District::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?District $district = null;

    #[ORM\ManyToOne(targetEntity: Mission::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Mission $mission = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $membershipStatus = self::STATUS_ACTIVE;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateOfMembership = null;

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
     * Returns the role as an integer.
     */
    public function getRole(): int
    {
        return $this->role;
    }

    /**
     * Set the role using an integer constant.
     */
    public function setRole(int $role): static
    {
        $this->role = $role;

        return $this;
    }

    /**
     * Returns the string role name (e.g. "Admin", "User").
     */
    public function getRoleName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Admin',
            default => 'User',
        };
    }

    /**
     * Check if the user has admin role.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * @see UserInterface
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];

        if ($this->role === self::ROLE_ADMIN) {
            $roles[] = 'ROLE_ADMIN';
        }

        return $roles;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // Clear any temporary, sensitive data on the user
        // $this->plainPassword = null;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getFullName(): string
    {
        $parts = array_filter([$this->firstName, $this->middleName, $this->lastName]);
        return trim(implode(' ', $parts));
    }

    public function getMiddleName(): ?string
    {
        return $this->middleName;
    }

    public function setMiddleName(?string $middleName): static
    {
        $this->middleName = $middleName;

        return $this;
    }

    public function getGender(): ?string
    {
        return $this->gender;
    }

    public function setGender(?string $gender): static
    {
        $this->gender = $gender;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getDateOfBirth(): ?\DateTimeInterface
    {
        return $this->dateOfBirth;
    }

    public function setDateOfBirth(?\DateTimeInterface $dateOfBirth): static
    {
        $this->dateOfBirth = $dateOfBirth;

        // Auto-calculate age group when DOB is set
        if ($dateOfBirth !== null) {
            $age = $dateOfBirth->diff(new \DateTime())->y;
            if ($age < 13) {
                $this->ageGroup = self::AGE_GROUP_CHILDREN;
            } elseif ($age < 30) {
                $this->ageGroup = self::AGE_GROUP_YOUTH;
            } else {
                $this->ageGroup = self::AGE_GROUP_ADULT;
            }
        }

        return $this;
    }

    public function getAgeGroup(): ?string
    {
        return $this->ageGroup;
    }

    public function setAgeGroup(?string $ageGroup): static
    {
        $this->ageGroup = $ageGroup;

        return $this;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function setPhoneNumber(?string $phoneNumber): static
    {
        $this->phoneNumber = $phoneNumber;

        return $this;
    }

    public function getChurch(): ?Church
    {
        return $this->church;
    }

    public function setChurch(?Church $church): static
    {
        $this->church = $church;

        return $this;
    }

    public function getDistrict(): ?District
    {
        return $this->district;
    }

    public function setDistrict(?District $district): static
    {
        $this->district = $district;

        return $this;
    }

    public function getMission(): ?Mission
    {
        return $this->mission;
    }

    public function setMission(?Mission $mission): static
    {
        $this->mission = $mission;

        return $this;
    }

    public function getMembershipStatus(): ?string
    {
        return $this->membershipStatus;
    }

    public function setMembershipStatus(?string $membershipStatus): static
    {
        $this->membershipStatus = $membershipStatus;

        return $this;
    }

    public function getDateOfMembership(): ?\DateTimeInterface
    {
        return $this->dateOfMembership;
    }

    public function setDateOfMembership(?\DateTimeInterface $dateOfMembership): static
    {
        $this->dateOfMembership = $dateOfMembership;

        return $this;
    }
}
