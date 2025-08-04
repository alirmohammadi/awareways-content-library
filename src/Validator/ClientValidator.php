<?php
namespace App\Validator;

use App\Dto\ClientController\NewRequest;

class ClientValidator
{
    public function validate(NewRequest $dto): ?string
    {
        if (empty($dto->name)) {
            return 'Name is required.';
        }
        if (empty($dto->email)) {
            return 'Email is required.';
        }
        return null;
    }
}
