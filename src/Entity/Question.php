<?php

namespace App\Entity;

use App\Repository\QuestionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * Question Entity
 * 
 * Represents a question that can be included in quizzes.
 * Supports different question types, including multiple choice and drag & drop.
 */
#[ORM\Entity(repositoryClass: QuestionRepository::class)]
#[ORM\Table(name: 'questions')]
class Question
{
    /**
     * Question types
     */
    public const TYPE_MULTIPLE_CHOICE = 'multiple_choice';
    public const TYPE_SINGLE_CHOICE = 'single_choice';
    public const TYPE_TRUE_FALSE = 'true_false';
    public const TYPE_DRAG_DROP = 'drag_drop';
    
    /**
     * Available question types
     */
    public const TYPES = [
        'Multiple Choice' => self::TYPE_MULTIPLE_CHOICE,
        'Single Choice' => self::TYPE_SINGLE_CHOICE,
        'True/False' => self::TYPE_TRUE_FALSE,
        'Drag & Drop' => self::TYPE_DRAG_DROP,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['question:read'])]
    private ?int $id = null;

    /**
     * The text of the question.
     */
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Question text cannot be blank')]
    #[Groups(['question:read'])]
    private ?string $text = null;

    /**
     * The type of the question.
     */
    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Question type cannot be blank')]
    #[Assert\Choice(
        choices: [self::TYPE_MULTIPLE_CHOICE, self::TYPE_SINGLE_CHOICE, self::TYPE_TRUE_FALSE, self::TYPE_DRAG_DROP],
        message: 'Choose a valid question type'
    )]
    #[Groups(['question:read'])]
    private ?string $type = null;

    /**
     * The options for the question (JSON format).
     */
    #[ORM\Column(type: Types::JSON)]
    #[Assert\NotBlank(message: 'Question options cannot be blank')]
    #[Groups(['question:read'])]
    private array $options = [];

    /**
     * The correct answer(s) for the question (JSON format).
     */
    #[ORM\Column(type: Types::JSON)]
    #[Assert\NotBlank(message: 'Correct answer cannot be blank')]
    #[Groups(['question:read'])]
    private array $correctAnswer = [];

    /**
     * Optional explanation for the answer.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['question:read'])]
    private ?string $explanation = null;

    /**
     * The difficulty level of the question (1-5).
     */
    #[ORM\Column]
    #[Assert\NotBlank(message: 'Difficulty level cannot be blank')]
    #[Assert\Range(
        min: 1,
        max: 5,
        notInRangeMessage: 'Difficulty must be between {{ min }} and {{ max }}'
    )]
    #[Groups(['question:read'])]
    private ?int $difficulty = 3;

    /**
     * The category of the question.
     */
    #[ORM\ManyToOne(inversedBy: 'questions')]
    #[Groups(['question:read'])]
    private ?Category $category = null;

    /**
     * Tags associated with the question.
     */
    #[ORM\ManyToMany(targetEntity: Tag::class, inversedBy: 'questions')]
    #[ORM\JoinTable(name: 'question_tags')]
    #[Groups(['question:read'])]
    private Collection $tags;

    /**
     * Quizzes that include this question.
     */
    #[ORM\ManyToMany(targetEntity: Quiz::class, mappedBy: 'questions')]
    private Collection $quizzes;

    /**
     * The position of the question within a quiz.
     */
    #[ORM\Column(nullable: true)]
    #[Groups(['question:read'])]
    private ?int $position = null;

    /**
     * The date when the question was created.
     */
    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['question:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * The date when the question was last updated.
     */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['question:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->tags = new ArrayCollection();
        $this->quizzes = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * Get the question ID.
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get the question text.
     */
    public function getText(): ?string
    {
        return $this->text;
    }

    /**
     * Set the question text.
     */
    public function setText(string $text): static
    {
        $this->text = $text;

        return $this;
    }

    /**
     * Get the question type.
     */
    public function getType(): ?string
    {
        return $this->type;
    }

    /**
     * Set the question type.
     */
    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Get the question options.
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * Set the question options.
     */
    public function setOptions(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    /**
     * Get the correct answer.
     */
    public function getCorrectAnswer(): array
    {
        return $this->correctAnswer;
    }

    /**
     * Set the correct answer.
     */
    public function setCorrectAnswer(array $correctAnswer): static
    {
        $this->correctAnswer = $correctAnswer;

        return $this;
    }

    /**
     * Get the explanation for the answer.
     */
    public function getExplanation(): ?string
    {
        return $this->explanation;
    }

    /**
     * Set the explanation for the answer.
     */
    public function setExplanation(?string $explanation): static
    {
        $this->explanation = $explanation;

        return $this;
    }

    /**
     * Get the difficulty level.
     */
    public function getDifficulty(): ?int
    {
        return $this->difficulty;
    }

    /**
     * Set the difficulty level.
     */
    public function setDifficulty(int $difficulty): static
    {
        $this->difficulty = $difficulty;

        return $this;
    }

    /**
     * Get the category of the question.
     */
    public function getCategory(): ?Category
    {
        return $this->category;
    }

    /**
     * Set the category of the question.
     */
    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    /**
     * Get tags associated with the question.
     * 
     * @return Collection<int, Tag>
     */
    public function getTags(): Collection
    {
        return $this->tags;
    }

    /**
     * Add a tag to the question.
     */
    public function addTag(Tag $tag): static
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }
        return $this;
    }

    /**
     * Remove a tag from the question.
     */
    public function removeTag(Tag $tag): static
    {
        $this->tags->removeElement($tag);
        return $this;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): void
    {
        $this->position = $position;
    }

    /**
     * String representation of the question.
     */
    public function __toString(): string
    {
        $text = $this->text ?? 'New Question';
        // Truncate long questions for display
        if (strlen($text) > 50) {
            $text = substr($text, 0, 47) . '...';
        }
        return $text;
    }
}