<?php
namespace App\Dto\QuizController;

use App\Entity\Quiz;

class NewResponse
{
    public int $id;
    public string $title;
    public ?string $description;
    public ?int $timeLimit;
    public ?int $passingScore;
    public string $version;
    public bool $isPublished;

    public static function fromEntity(Quiz $quiz): self
    {
        $dto = new self();
        $dto->id = $quiz->getId();
        $dto->title = $quiz->getTitle();
        $dto->description = $quiz->getDescription();
        $dto->timeLimit = $quiz->getTimeLimit();
        $dto->passingScore = $quiz->getPassingScore();
        $dto->version = $quiz->getVersion();
        $dto->isPublished = $quiz->isPublished();
        return $dto;
    }
}
