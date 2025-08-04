<?php

namespace App\Entity;

use App\Repository\ClientQuizRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * ClientQuiz Entity
 * 
 * Represents a specific instance of a Quiz assigned to a Client.
 * Each ClientQuiz starts at version 1.0.0, but references the original Quiz's version.
 */
#[ORM\Entity(repositoryClass: ClientQuizRepository::class)]
#[ORM\Table(name: 'client_quizzes')]
class ClientQuiz
{
    /**
     * Status constants
     */
    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_STARTED = 'started';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_EXPIRED = 'expired';
    
    /**
     * Available statuses
     */
    public const STATUSES = [
        'Assigned' => self::STATUS_ASSIGNED,
        'Started' => self::STATUS_STARTED,
        'Completed' => self::STATUS_COMPLETED,
        'Expired' => self::STATUS_EXPIRED,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * The client to whom the quiz is assigned.
     */
    #[ORM\ManyToOne(inversedBy: 'clientQuizzes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Client $client = null;

    /**
     * The quiz that is assigned.
     */
    #[ORM\ManyToOne(inversedBy: 'clientQuizzes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Quiz $quiz = null;

    /**
     * The version of the client quiz (starts at 1.0.0).
     */
    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Version cannot be blank')]
    #[Assert\Regex(
        pattern: '/^\d+\.\d+\.\d+$/',
        message: 'Version must be in format X.Y.Z (e.g., 1.0.0)'
    )]
    private ?string $version = '1.0.0';

    /**
     * The version of the original quiz that was assigned.
     */
    #[ORM\Column(length: 20)]
    private ?string $originalQuizVersion = null;

    /**
     * The date when the quiz was assigned.
     */
    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $assignedAt = null;

    /**
     * The deadline for completing the quiz.
     */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $deadline = null;

    /**
     * The date when the client started the quiz.
     */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $startedAt = null;

    /**
     * The date when the client completed the quiz.
     */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    /**
     * The status of the client quiz.
     */
    #[ORM\Column(length: 20)]
    #[Assert\Choice(
        choices: [self::STATUS_ASSIGNED, self::STATUS_STARTED, self::STATUS_COMPLETED, self::STATUS_EXPIRED],
        message: 'Choose a valid status'
    )]
    private ?string $status = self::STATUS_ASSIGNED;

    /**
     * The score achieved by the client (percentage).
     */
    #[ORM\Column(nullable: true)]
    #[Assert\Range(
        min: 0,
        max: 100,
        notInRangeMessage: 'Score must be between {{ min }}% and {{ max }}%'
    )]
    private ?int $score = null;

    /**
     * The client's answers to the quiz questions (JSON format).
     * Format: {"questionId": answer, ...}
     * Where answer depends on question type:
     * - Multiple choice: array of selected option indices
     * - Single choice: index of selected option
     * - True/false: "true" or "false"
     * - Drag & drop: {"term1": "topic1", "term2": "topic2", ...}
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $answers = null;

    /**
     * Additional notes about the client quiz.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->assignedAt = new \DateTimeImmutable();
    }

    /**
     * Get the client quiz ID.
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get the client.
     */
    public function getClient(): ?Client
    {
        return $this->client;
    }

    /**
     * Set the client.
     */
    public function setClient(?Client $client): static
    {
        $this->client = $client;

        return $this;
    }

    /**
     * Get the quiz.
     */
    public function getQuiz(): ?Quiz
    {
        return $this->quiz;
    }

    /**
     * Set the quiz.
     */
    public function setQuiz(?Quiz $quiz): static
    {
        $this->quiz = $quiz;
        
        // Set the original quiz version
        if ($quiz) {
            $this->originalQuizVersion = $quiz->getVersion();
        }

        return $this;
    }

    /**
     * Get the client quiz version.
     */
    public function getVersion(): ?string
    {
        return $this->version;
    }

    /**
     * Set the client quiz version.
     */
    public function setVersion(string $version): static
    {
        $this->version = $version;

        return $this;
    }

    /**
     * Get the original quiz version.
     */
    public function getOriginalQuizVersion(): ?string
    {
        return $this->originalQuizVersion;
    }

    /**
     * Set the original quiz version.
     */
    public function setOriginalQuizVersion(string $originalQuizVersion): static
    {
        $this->originalQuizVersion = $originalQuizVersion;

        return $this;
    }

    /**
     * Get the assignment date.
     */
    public function getAssignedAt(): ?\DateTimeImmutable
    {
        return $this->assignedAt;
    }

    /**
     * Set the assignment date.
     */
    public function setAssignedAt(\DateTimeImmutable $assignedAt): static
    {
        $this->assignedAt = $assignedAt;

        return $this;
    }

    /**
     * Get the deadline.
     */
    public function getDeadline(): ?\DateTimeImmutable
    {
        return $this->deadline;
    }

    /**
     * Set the deadline.
     */
    public function setDeadline(?\DateTimeImmutable $deadline): static
    {
        $this->deadline = $deadline;

        return $this;
    }

    /**
     * Get the start date.
     */
    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    /**
     * Set the start date.
     */
    public function setStartedAt(?\DateTimeImmutable $startedAt): static
    {
        $this->startedAt = $startedAt;
        
        if ($startedAt && $this->status === self::STATUS_ASSIGNED) {
            $this->status = self::STATUS_STARTED;
        }

        return $this;
    }

    /**
     * Get the completion date.
     */
    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    /**
     * Set the completion date.
     */
    public function setCompletedAt(?\DateTimeImmutable $completedAt): static
    {
        $this->completedAt = $completedAt;
        
        if ($completedAt) {
            $this->status = self::STATUS_COMPLETED;
        }

        return $this;
    }

    /**
     * Get the status.
     */
    public function getStatus(): ?string
    {
        return $this->status;
    }

    /**
     * Set the status.
     */
    public function setStatus(string $status): static
    {
        $this->status = $status;
        
        // Update timestamps based on status changes
        $now = new \DateTimeImmutable();
        
        if ($status === self::STATUS_STARTED && !$this->startedAt) {
            $this->startedAt = $now;
        } elseif ($status === self::STATUS_COMPLETED && !$this->completedAt) {
            $this->completedAt = $now;
        }

        return $this;
    }

    /**
     * Get the score.
     */
    public function getScore(): ?int
    {
        return $this->score;
    }

    /**
     * Set the score.
     */
    public function setScore(?int $score): static
    {
        $this->score = $score;

        return $this;
    }

    /**
     * Get the answers.
     */
    public function getAnswers(): ?array
    {
        return $this->answers;
    }

    /**
     * Set the answers.
     */
    public function setAnswers(?array $answers): static
    {
        $this->answers = $answers;

        return $this;
    }

    /**
     * Get the notes.
     */
    public function getNotes(): ?string
    {
        return $this->notes;
    }

    /**
     * Set the notes.
     */
    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    /**
     * Check if the quiz is overdue.
     */
    public function isOverdue(): bool
    {
        if (!$this->deadline) {
            return false;
        }
        
        return $this->deadline < new \DateTimeImmutable() && 
               $this->status !== self::STATUS_COMPLETED && 
               $this->status !== self::STATUS_EXPIRED;
    }

    /**
     * Mark the quiz as expired.
     */
    public function markAsExpired(): static
    {
        $this->status = self::STATUS_EXPIRED;
        
        return $this;
    }

    /**
     * Check if the client passed the quiz.
     */
    public function isPassed(): bool
    {
        if ($this->score === null || $this->quiz === null || $this->quiz->getPassingScore() === null) {
            return false;
        }
        
        return $this->score >= $this->quiz->getPassingScore();
    }

    /**
     * Get the human-readable status.
     */
    public function getStatusLabel(): string
    {
        $statuses = array_flip(self::STATUSES);
        return $statuses[$this->status] ?? 'Unknown';
    }

    /**
     * Get the time remaining until the deadline.
     * 
     * @return string|null Formatted time remaining or null if no deadline
     */
    public function getTimeRemaining(): ?string
    {
        if (!$this->deadline) {
            return null;
        }
        
        $now = new \DateTimeImmutable();
        
        if ($this->deadline < $now) {
            return 'Expired';
        }
        
        $interval = $now->diff($this->deadline);
        
        if ($interval->days > 0) {
            return $interval->format('%a days, %h hours');
        }
        
        return $interval->format('%h hours, %i minutes');
    }

    /**
     * String representation of the client quiz.
     */
    public function __toString(): string
    {
        if ($this->quiz && $this->client) {
            return sprintf('%s - %s (v%s)', 
                $this->quiz->getTitle(), 
                $this->client->getName(),
                $this->version
            );
        }
        
        return 'New Quiz Assignment';
    }
}