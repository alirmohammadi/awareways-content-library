<?php

namespace App\Entity;

use App\Repository\TagRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * Tag Entity
 * 
 * Represents a tag that can be associated with questions.
 */
#[ORM\Entity(repositoryClass: TagRepository::class)]
#[ORM\Table(name: 'tags')]
#[UniqueEntity(fields: ['name'], message: 'This tag already exists')]
class Tag
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['tag:read', 'question:read'])]
    private ?int $id = null;

    /**
     * The name of the tag.
     */
    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank(message: 'Tag name cannot be blank')]
    #[Assert\Length(
        min: 2,
        max: 50,
        minMessage: 'Tag name must be at least {{ limit }} characters long',
        maxMessage: 'Tag name cannot be longer than {{ limit }} characters'
    )]
    #[Assert\Regex(
        pattern: '/^[a-zA-Z0-9_-]+$/',
        message: 'Tag name can only contain letters, numbers, underscores, and hyphens'
    )]
    #[Groups(['tag:read', 'question:read'])]
    private ?string $name = null;

    /**
     * Questions associated with this tag.
     */
    #[ORM\ManyToMany(targetEntity: Question::class, mappedBy: 'tags')]
    #[Groups(['tag:read_full'])]
    private Collection $questions;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->questions = new ArrayCollection();
    }

    /**
     * Get the tag ID.
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get the tag name.
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * Set the tag name.
     */
    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * Get questions associated with this tag.
     * 
     * @return Collection<int, Question>
     */
    public function getQuestions(): Collection
    {
        return $this->questions;
    }

    /**
     * Add a question to this tag.
     */
    public function addQuestion(Question $question): static
    {
        if (!$this->questions->contains($question)) {
            $this->questions->add($question);
            $question->addTag($this);
        }

        return $this;
    }

    /**
     * Remove a question from this tag.
     */
    public function removeQuestion(Question $question): static
    {
        if ($this->questions->removeElement($question)) {
            $question->removeTag($this);
        }

        return $this;
    }

    /**
     * String representation of the tag.
     */
    public function __toString(): string
    {
        return $this->name ?? 'New Tag';
    }
}