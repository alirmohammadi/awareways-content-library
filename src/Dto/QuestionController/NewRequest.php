<?php
namespace App\Dto\QuestionController;

use App\Entity\Question;
use App\Service\CategoryService;
use App\Service\QuestionService;
use App\Validator\QuestionValidator;

class NewRequest
{
    public string $text;
    public string $type;
    public array $options = [];
    public array $correctAnswer = [];
    public ?string $explanation = null;
    public int $difficulty = 3;
    public ?int $category = null;
    public ?string $tags = null;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        $dto->text = $data['text'] ?? '';
        $dto->type = $data['type'] ?? '';
        $dto->options = $data['options'] ?? [];
        $dto->correctAnswer = $data['correctAnswer'] ?? [];
        $dto->explanation = $data['explanation'] ?? null;
        $dto->difficulty = $data['difficulty'] ?? 3;
        $dto->category = $data['category'] ?? null;
        $dto->tags = $data['tags'] ?? null;
        return $dto;
    }

    public function validate(QuestionValidator $validator): ?string
    {
        return $validator->validate($this);
    }

    public function toEntity(CategoryService $categoryService, QuestionService $questionService): Question
    {
        $question = new Question();
        $question->setText($this->text);
        $question->setType($this->type);
        $question->setOptions($this->options);
        $question->setCorrectAnswer($this->correctAnswer);
        $question->setExplanation($this->explanation);
        $question->setDifficulty($this->difficulty);

        if (!empty($this->category)) {
            $category = $categoryService->getCategoryById($this->category);
            $question->setCategory($category);
        }
        if (!empty($this->tags)) {
            $questionService->processQuestionTags($question, $this->tags);
        }
        return $question;
    }
}
