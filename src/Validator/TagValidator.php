<?php
namespace App\Validator;

use App\Dto\TagController\NewRequest;

class TagValidator
{
    public function validate(NewRequest $dto): ?string
    {
        if (empty($dto->name)) {
            return 'Name is required.';
        }
        return null;
    }
}
