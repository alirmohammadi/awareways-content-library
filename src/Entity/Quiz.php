<?php

namespace App\Entity;

use App\Repository\QuizRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * Quiz Entity
 * 
 * Represents a collection of questions that can be assigned to clients.
 * Includes versioning capabilities.
 */
#[ORM\Entity(repositoryClass: QuizRepository::class)]
#[ORM\Table(name: 'quizzes')]
#[ORM\HasLifecycleCallbacks]
class Quiz
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['quiz:read', 'clientQuiz:read'])]
    private ?int $id = null;

    /**
     * The title of the quiz.
     */
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Quiz title cannot be blank')]
    #[Assert\Length(
        min: 3,
        max: 255,
        minMessage: 'Quiz title must be at least {{ limit }} characters long',
        maxMessage: 'Quiz title cannot be longer than {{ limit }} characters'
    )]
    #[Groups(['quiz:read', 'clientQuiz:read'])]
    private ?string $title = null;

    /**
     * The description of the quiz.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['quiz:read', 'clientQuiz:read'])]
    private ?string $description = null;

    /**
     * The version number of the quiz (e.g., 1.0.0).
     */
    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Version cannot be blank')]
    #[Assert\Regex(
        pattern: '/^\d+\.\d+\.\d+$/',
        message: 'Version must be in format X.Y.Z (e.g., 1.0.0)'
    )]
    #[Groups(['quiz:read', 'clientQuiz:read'])]
    private ?string $version = '1.0.0';

    /**
     * The date when the quiz was created.
     */
    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['quiz:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * The date when the quiz was last updated.
     */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['quiz:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * Whether the quiz is published and available for assignment.
     */
    #[ORM\Column(type: 'boolean')]
    #[Groups(['quiz:read'])]
    private bool $isPublished = false;

    /**
     * The parent quiz if this is a new version of an existing quiz.
     */
    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'childVersions')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['quiz:read'])]
    private ?self $parentVersion = null;

    /**
     * Child versions of this quiz.
     */
    #[ORM\OneToMany(mappedBy: 'parentVersion', targetEntity: self::class)]
    private Collection $childVersions;

    /**
     * Questions included in this quiz.
     */
    #[ORM\ManyToMany(targetEntity: Question::class, inversedBy: 'quizzes')]
    #[ORM\JoinTable(name: 'quiz_questions')]
    #[ORM\OrderBy(['position' => 'ASC'])]
    #[Groups(['quiz:read'])]
    private Collection $questions;

    /**
     * Client quiz assignments.
     */
    #[ORM\OneToMany(mappedBy: 'quiz', targetEntity: ClientQuiz::class, orphanRemoval: true)]
    private Collection $clientQuizzes;

    /**
     * Optional time limit for completing the quiz (in minutes).
     */
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: 'Time limit must be a positive number or zero')]
    #[Groups(['quiz:read'])]
    private ?int $timeLimit = null;

    /**
     * Optional passing score for the quiz (percentage).
     */
    #[ORM\Column(nullable: true)]
    #[Assert\Range(
        min: 0,
        max: 100,
        notInRangeMessage: 'Passing score must be between {{ min }}% and {{ max }}%'
    )]
    #[Groups(['quiz:read'])]
    private ?int $passingScore = null;

    /**
     * Change log for tracking version changes.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['quiz:read'])]
    private ?string $changeLog = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->childVersions = new ArrayCollection();
        $this->questions = new ArrayCollection();
        $this->clientQuizzes = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * Lifecycle callback to set updatedAt before update.
     */
    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Get the quiz ID.
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get the quiz title.
     */
    public function getTitle(): ?string
    {
        return $this->title;
    }

    /**
     * Set the quiz title.
     */
    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    /**
     * Get the quiz description.
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * Set the quiz description.
     */
    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * Get the quiz version.
     */
    public function getVersion(): ?string
    {
        return $this->version;
    }

    /**
     * Set the quiz version.
     */
    public function setVersion(string $version): static
    {
        $this->version = $version;

        return $this;
    }

    /**
     * Increment the quiz version.
     * 
     * @param string $type The type of version increment: 'major', 'minor', or 'patch'
     * @return string The new version
     */
    public function incrementVersion(string $type = 'patch'): string
    {
        $versionParts = explode('.', $this->version);
        
        switch ($type) {
            case 'major':
                $versionParts[0] = (int)$versionParts[0] + 1;
                $versionParts[1] = 0;
                $versionParts[2] = 0;
                break;
            case 'minor':
                $versionParts[1] = (int)$versionParts[1] + 1;
                $versionParts[2] = 0;
                break;
            case 'patch':
            default:
                $versionParts[2] = (int)$versionParts[2] + 1;
                break;
        }
        
        $this->version = implode('.', $versionParts);
        return $this->version;
    }

    /**
     * Get the quiz creation date.
     */
    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Set the quiz creation date.
     */
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * Get the quiz last update date.
     */
    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * Set the quiz last update date.
     */
    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /**
     * Check if the quiz is published.
     */
    public function isPublished(): bool
    {
        return $this->isPublished;
    }

    /**
     * Set the published status of the quiz.
     */
    public function setIsPublished(bool $isPublished): static
    {
        $this->isPublished = $isPublished;

        return $this;
    }

    /**
     * Get the parent version of this quiz.
     */
    public function getParentVersion(): ?self
    {
        return $this->parentVersion;
    }

    /**
     * Set the parent version of this quiz.
     */
    public function setParentVersion(?self $parentVersion): static
    {
        $this->parentVersion = $parentVersion;

        return $this;
    }

    /**
     * Get child versions of this quiz.
     * 
     * @return Collection<int, Quiz>
     */
    public function getChildVersions(): Collection
    {
        return $this->childVersions;
    }

    /**
     * Add a child version to this quiz.
     */
    public function addChildVersion(self $childVersion): static
    {
        if (!$this->childVersions->contains($childVersion)) {
            $this->childVersions->add($childVersion);
            $childVersion->setParentVersion($this);
        }

        return $this;
    }

    /**
     * Remove a child version from this quiz.
     */
    public function removeChildVersion(self $childVersion): static
    {
        if ($this->childVersions->removeElement($childVersion)) {
            // set the owning side to null (unless already changed)
            if ($childVersion->getParentVersion() === $this) {
                $childVersion->setParentVersion(null);
            }
        }

        return $this;
    }

    /**
     * Get questions in this quiz.
     * 
     * @return Collection<int, Question>
     */
    public function getQuestions(): Collection
    {
        return $this->questions;
    }

    /**
     * Add a question to this quiz.
     */
    public function addQuestion(Question $question): static
    {
        if (!$this->questions->contains($question)) {
            $this->questions->add($question);
        }

        return $this;
    }

    /**
     * Remove a question from this quiz.
     */
    public function removeQuestion(Question $question): static
    {
        $this->questions->removeElement($question);

        return $this;
    }

    /**
     * Get client quiz assignments.
     * 
     * @return Collection<int, ClientQuiz>
     */
    public function getClientQuizzes(): Collection
    {
        return $this->clientQuizzes;
    }

    /**
     * Add a client quiz assignment.
     */
    public function addClientQuiz(ClientQuiz $clientQuiz): static
    {
        if (!$this->clientQuizzes->contains($clientQuiz)) {
            $this->clientQuizzes->add($clientQuiz);
            $clientQuiz->setQuiz($this);
        }

        return $this;
    }

    /**
     * Remove a client quiz assignment.
     */
    public function removeClientQuiz(ClientQuiz $clientQuiz): static
    {
        if ($this->clientQuizzes->removeElement($clientQuiz)) {
            // set the owning side to null (unless already changed)
            if ($clientQuiz->getQuiz() === $this) {
                $clientQuiz->setQuiz(null);
            }
        }

        return $this;
    }

    /**
     * Get the time limit for the quiz.
     */
    public function getTimeLimit(): ?int
    {
        return $this->timeLimit;
    }

    /**
     * Set the time limit for the quiz.
     */
    public function setTimeLimit(?int $timeLimit): static
    {
        $this->timeLimit = $timeLimit;

        return $this;
    }

    /**
     * Get the passing score for the quiz.
     */
    public function getPassingScore(): ?int
    {
        return $this->passingScore;
    }

    /**
     * Set the passing score for the quiz.
     */
    public function setPassingScore(?int $passingScore): static
    {
        $this->passingScore = $passingScore;

        return $this;
    }

    /**
     * Get the change log for the quiz.
     */
    public function getChangeLog(): ?string
    {
        return $this->changeLog;
    }

    /**
     * Set the change log for the quiz.
     */
    public function setChangeLog(?string $changeLog): static
    {
        $this->changeLog = $changeLog;

        return $this;
    }

    /**
     * Add an entry to the change log.
     */
    public function addChangeLogEntry(string $entry): static
    {
        $timestamp = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
        $newEntry = "[{$timestamp}] {$entry}";
        
        if ($this->changeLog) {
            $this->changeLog = $newEntry . "\n" . $this->changeLog;
        } else {
            $this->changeLog = $newEntry;
        }
        
        return $this;
    }

    /**
     * Create a new version of this quiz.
     * 
     * @param string $type The type of version increment: 'major', 'minor', or 'patch'
     * @param string $changeDescription Description of the changes
     * @return Quiz The new quiz version
     */
    public function createNewVersion(string $type = 'patch', string $changeDescription = ''): self
    {
        $newQuiz = new self();
        $newQuiz->setTitle($this->title);
        $newQuiz->setDescription($this->description);
        $newQuiz->setTimeLimit($this->timeLimit);
        $newQuiz->setPassingScore($this->passingScore);
        $newQuiz->setParentVersion($this);
        
        // Copy the version and increment it
        $versionParts = explode('.', $this->version);
        
        switch ($type) {
            case 'major':
                $versionParts[0] = (int)$versionParts[0] + 1;
                $versionParts[1] = 0;
                $versionParts[2] = 0;
                break;
            case 'minor':
                $versionParts[1] = (int)$versionParts[1] + 1;
                $versionParts[2] = 0;
                break;
            case 'patch':
            default:
                $versionParts[2] = (int)$versionParts[2] + 1;
                break;
        }
        
        $newQuiz->setVersion(implode('.', $versionParts));
        
        // Add questions
        foreach ($this->questions as $question) {
            $newQuiz->addQuestion($question);
        }
        
        // Add change log entry
        if ($changeDescription) {
            $newQuiz->addChangeLogEntry("Created from version {$this->version}: {$changeDescription}");
        } else {
            $newQuiz->addChangeLogEntry("Created from version {$this->version}");
        }
        
        return $newQuiz;
    }

    /**
     * Get the number of questions in the quiz.
     */
    public function getQuestionCount(): int
    {
        return $this->questions->count();
    }

    /**
     * String representation of the quiz.
     */
    public function __toString(): string
    {
        return $this->title ? sprintf('%s (v%s)', $this->title, $this->version) : 'New Quiz';
    }
}