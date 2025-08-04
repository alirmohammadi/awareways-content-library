<?php
namespace App\Dto\CategoryController;

use App\Entity\Category;
use App\Validator\CategoryValidator;

/**
 * DTO for creating a new category.
 */
class NewRequest
{
    /** @var string Category name */
    public string $name;

    /**
     * Create a new instance from an array of data.
     */
    public static function fromArray(array $data): self
    {
        $dto = new self();
        $dto->name = $data['name'] ?? '';
        return $dto;
    }

    /**
     * Validate the DTO using the given validator.
     */
    public function validate(CategoryValidator $validator): ?string
    {
        return $validator->validate($this);
    }

    /**
     * Convert the DTO to a Category entity.
     */
    public function toEntity(): Category
    {
        $category = new Category();
        $category->setName($this->name);
        return $category;
    }
}
