<?php
namespace App\Dto\QuizController;

use App\Entity\Quiz;
use App\Validator\QuizValidator;

class NewRequest
{
    public string $title;
    public ?string $description = null;
    public ?int $timeLimit = null;
    public ?int $passingScore = null;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        $dto->title = $data['title'] ?? '';
        $dto->description = $data['description'] ?? null;
        $dto->timeLimit = $data['timeLimit'] ?? null;
        $dto->passingScore = $data['passingScore'] ?? null;
        return $dto;
    }

    public function validate(QuizValidator $validator): ?string
    {
        return $validator->validate($this);
    }

    public function toEntity(): Quiz
    {
        $quiz = new Quiz();
        $quiz->setTitle($this->title);
        $quiz->setDescription($this->description);
        $quiz->setTimeLimit($this->timeLimit);
        $quiz->setPassingScore($this->passingScore);
        return $quiz;
    }
}
