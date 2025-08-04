<?php

namespace App\Dto\QuestionController;

class QuestionItem
{

    public int $id;
    public string $text;
    public string $type;
    public array $options;
    public array $correctAnswer;
    public ?string $explanation;
    public int $difficulty;
    public ?int $position;
    public ?int $category;
    public array $tags;
}