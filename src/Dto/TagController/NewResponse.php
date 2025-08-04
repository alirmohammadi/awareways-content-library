<?php
namespace App\Dto\TagController;

use App\Entity\Tag;

class NewResponse
{
    public int $id;
    public string $name;

    public static function fromEntity(Tag $tag): self
    {
        $dto = new self();
        $dto->id = $tag->getId();
        $dto->name = $tag->getName();
        return $dto;
    }
}
