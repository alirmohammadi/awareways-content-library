<?php
namespace App\Dto\QuestionController;

class IndexRequest
{
    public ?string $search = null;
    public ?int $category = null;
    public ?string $type = null;
    public ?int $difficulty = null;
    public ?string $tag = null;
}
