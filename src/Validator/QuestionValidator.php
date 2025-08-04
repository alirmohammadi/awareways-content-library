<?php
namespace App\Validator;

use App\Dto\QuestionController\NewRequest;

class QuestionValidator
{
    public function validate(NewRequest $dto): ?string
    {
        if (empty($dto->text)) {
            return 'Text is required.';
        }
        if (empty($dto->type)) {
            return 'Type is required.';
        }
        // Add more validation as needed
        return null;
    }
}
