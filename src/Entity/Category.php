<?php

namespace App\Entity;

use App\Repository\CategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Category Entity
 * 
 * Represents a category for grouping questions.
 */
#[ORM\Entity(repositoryClass: CategoryRepository::class)]
#[ORM\Table(name: 'categories')]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * The name of the category.
     */
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Category name cannot be blank')]
    #[Assert\Length(
        min: 2,
        max: 255,
        minMessage: 'Category name must be at least {{ limit }} characters long',
        maxMessage: 'Category name cannot be longer than {{ limit }} characters'
    )]
    private ?string $name = null;

    /**
     * Optional description of the category.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    /**
     * Questions associated with this category.
     */
    #[ORM\OneToMany(mappedBy: 'category', targetEntity: Question::class)]
    private Collection $questions;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->questions = new ArrayCollection();
    }

    /**
     * Get the category ID.
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get the category name.
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * Set the category name.
     */
    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * Get the category description.
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * Set the category description.
     */
    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * Get questions associated with this category.
     * 
     * @return Collection<int, Question>
     */
    public function getQuestions(): Collection
    {
        return $this->questions;
    }

    /**
     * Add a question to this category.
     */
    public function addQuestion(Question $question): static
    {
        if (!$this->questions->contains($question)) {
            $this->questions->add($question);
            $question->setCategory($this);
        }
        return $this;
    }

    /**
     * Remove a question from this category.
     */
    public function removeQuestion(Question $question): static
    {
        if ($this->questions->removeElement($question)) {
            // set the owning side to null (unless already changed)
            if ($question->getCategory() === $this) {
                $question->setCategory(null);
            }
        }
        return $this;
    }

    /**
     * String representation of the category.
     */
    public function __toString(): string
    {
        return $this->name ?? 'New Category';
    }
}