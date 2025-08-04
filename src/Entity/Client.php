<?php

namespace App\Entity;

use App\Repository\ClientRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

/**
 * Client Entity
 * 
 * Represents a client to whom quizzes can be assigned.
 */
#[ORM\Entity(repositoryClass: ClientRepository::class)]
#[ORM\Table(name: 'clients')]
#[UniqueEntity(fields: ['email'], message: 'This email is already in use')]
class Client
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * The name of the client.
     */
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Client name cannot be blank')]
    #[Assert\Length(
        min: 2,
        max: 255,
        minMessage: 'Client name must be at least {{ limit }} characters long',
        maxMessage: 'Client name cannot be longer than {{ limit }} characters'
    )]
    private ?string $name = null;

    /**
     * The email address of the client.
     */
    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'Email cannot be blank')]
    #[Assert\Email(message: 'The email {{ value }} is not a valid email')]
    private ?string $email = null;

    /**
     * The company or organization of the client.
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $company = null;

    /**
     * The phone number of the client.
     */
    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Regex(
        pattern: '/^[0-9+\-\s()]*$/',
        message: 'Phone number can only contain digits, spaces, and the following characters: + - ( )'
    )]
    private ?string $phone = null;

    /**
     * Additional notes about the client.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    /**
     * The date when the client was created.
     */
    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * Quizzes assigned to this client.
     */
    #[ORM\OneToMany(mappedBy: 'client', targetEntity: ClientQuiz::class, orphanRemoval: true)]
    private Collection $clientQuizzes;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->clientQuizzes = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * Get the client ID.
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get the client name.
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * Set the client name.
     */
    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * Get the client email.
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }

    /**
     * Set the client email.
     */
    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * Get the client company.
     */
    public function getCompany(): ?string
    {
        return $this->company;
    }

    /**
     * Set the client company.
     */
    public function setCompany(?string $company): static
    {
        $this->company = $company;

        return $this;
    }

    /**
     * Get the client phone number.
     */
    public function getPhone(): ?string
    {
        return $this->phone;
    }

    /**
     * Set the client phone number.
     */
    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    /**
     * Get notes about the client.
     */
    public function getNotes(): ?string
    {
        return $this->notes;
    }

    /**
     * Set notes about the client.
     */
    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    /**
     * Get the creation date of the client.
     */
    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Set the creation date of the client.
     */
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * Get quizzes assigned to this client.
     * 
     * @return Collection<int, ClientQuiz>
     */
    public function getClientQuizzes(): Collection
    {
        return $this->clientQuizzes;
    }

    /**
     * Add a quiz assignment to this client.
     */
    public function addClientQuiz(ClientQuiz $clientQuiz): static
    {
        if (!$this->clientQuizzes->contains($clientQuiz)) {
            $this->clientQuizzes->add($clientQuiz);
            $clientQuiz->setClient($this);
        }
        return $this;
    }

    /**
     * Remove a quiz assignment from this client.
     */
    public function removeClientQuiz(ClientQuiz $clientQuiz): static
    {
        if ($this->clientQuizzes->removeElement($clientQuiz)) {
            // set the owning side to null (unless already changed)
            if ($clientQuiz->getClient() === $this) {
                $clientQuiz->setClient(null);
            }
        }
        return $this;
    }

    /**
     * String representation of the client.
     */
    public function __toString(): string
    {
        return $this->name ?? 'New Client';
    }
}