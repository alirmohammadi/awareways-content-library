<?php
namespace App\Dto\QuestionController;

use App\Entity\Question;

class NewResponse
{
    public int $id;
    public string $text;
    public string $type;
    public array $options;
    public array $correctAnswer;
    public ?string $explanation;
    public int $difficulty;
    public ?int $category;
    public array $tags;

    public static function fromEntity(Question $question): self
    {
        $dto = new self();
        $dto->id = $question->getId();
        $dto->text = $question->getText();
        $dto->type = $question->getType();
        $dto->options = $question->getOptions();
        $dto->correctAnswer = $question->getCorrectAnswer();
        $dto->explanation = $question->getExplanation();
        $dto->difficulty = $question->getDifficulty();
        $dto->category = $question->getCategory()?->getId();
        $dto->tags = [];
        foreach ($question->getTags() as $tag) {
            $dto->tags[] = $tag->getName();
        }
        return $dto;
    }
}
