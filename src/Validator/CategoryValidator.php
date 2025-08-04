<?php
namespace App\Validator;

use App\Dto\CategoryController\NewRequest;

class CategoryValidator
{
    public function validate(NewRequest $dto): ?string
    {
        if (empty($dto->name)) {
            return 'Name is required.';
        }
        return null;
    }
}
