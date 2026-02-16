<?php

namespace App\Entity;

use App\Repository\DistrictRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DistrictRepository::class)]
class District
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $leader = null;

    #[ORM\ManyToOne(targetEntity: Mission::class, inversedBy: 'districts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Mission $mission = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $contactInformation = null;

    /** @var Collection<int, Church> */
    #[ORM\OneToMany(targetEntity: Church::class, mappedBy: 'district', orphanRemoval: true)]
    private Collection $churches;

    public function __construct()
    {
        $this->churches = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getLeader(): ?string
    {
        return $this->leader;
    }

    public function setLeader(string $leader): static
    {
        $this->leader = $leader;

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

    public function getContactInformation(): ?string
    {
        return $this->contactInformation;
    }

    public function setContactInformation(?string $contactInformation): static
    {
        $this->contactInformation = $contactInformation;

        return $this;
    }

    /** @return Collection<int, Church> */
    public function getChurches(): Collection
    {
        return $this->churches;
    }

    public function addChurch(Church $church): static
    {
        if (!$this->churches->contains($church)) {
            $this->churches->add($church);
            $church->setDistrict($this);
        }

        return $this;
    }

    public function removeChurch(Church $church): static
    {
        if ($this->churches->removeElement($church)) {
            if ($church->getDistrict() === $this) {
                $church->setDistrict(null);
            }
        }

        return $this;
    }

    /**
     * Total number of churches in this district.
     */
    public function getTotalChurches(): int
    {
        return $this->churches->count();
    }

    public function __toString(): string
    {
        return $this->name ?? '';
    }
}
