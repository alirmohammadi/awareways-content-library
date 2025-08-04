<?php
namespace App\Dto\CategoryController;

use App\Entity\Category;

/**
 * DTO for response after creating a category.
 */
class NewResponse
{
    /** @var int Category ID */
    public int $id;

    /** @var string Category name */
    public string $name;

    /**
     * Create a new instance of NewResponse from a Category entity.
     *
     * @param Category $category The Category entity.
     * @return self
     */
    public static function fromEntity(Category $category): self
    {
        $dto = new self();
        $dto->id = $category->getId();
        $dto->name = $category->getName();
        return $dto;
    }
}
