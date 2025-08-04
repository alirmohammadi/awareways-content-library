<?php
namespace App\Dto\TagController;

use App\Entity\Tag;
use App\Validator\TagValidator;

class NewRequest
{
    public string $name;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        $dto->name = $data['name'] ?? '';
        return $dto;
    }

    public function validate(TagValidator $validator): ?string
    {
        return $validator->validate($this);
    }

    public function toEntity(): Tag
    {
        $tag = new Tag();
        $tag->setName($this->name);
        return $tag;
    }
}
