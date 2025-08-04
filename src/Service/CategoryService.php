<?php

namespace App\Service;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Service for handling Category-related business logic.
 */
class CategoryService
{
    private EntityManagerInterface $entityManager;
    private CategoryRepository $categoryRepository;

    /**
     * Constructor.
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        CategoryRepository $categoryRepository
    ) {
        $this->entityManager = $entityManager;
        $this->categoryRepository = $categoryRepository;
    }

    /**
     * Get all categories.
     * 
     * @return Category[] Array of categories
     */
    public function getAllCategories(): array
    {
        // Returns all categories ordered by name for consistent UI display
        return $this->categoryRepository->findAllOrderedByName();
    }

    /**
     * Get a category by ID.
     * 
     * @param int $id The category ID
     * @return Category The category
     * @throws NotFoundHttpException If the category is not found
     */
    public function getCategoryById(int $id): Category
    {
        $category = $this->categoryRepository->find($id);
        if (!$category) {
            throw new NotFoundHttpException(sprintf('Category with ID %d not found', $id));
        }
        return $category;
    }

    /**
     * Create a new category.
     * 
     * @param Category $category The category to create
     * @return Category The created category
     */
    public function createCategory(Category $category): Category
    {
        $this->categoryRepository->save($category, true);
        
        return $category;
    }

    /**
     * Update an existing category.
     * 
     * @param Category $category The category to update
     * @return Category The updated category
     */
    public function updateCategory(Category $category): Category
    {
        $this->categoryRepository->save($category, true);
        
        return $category;
    }

    /**
     * Delete a category.
     * 
     * @param Category $category The category to delete
     */
    public function deleteCategory(Category $category): void
    {
        $this->categoryRepository->remove($category, true);
    }

    /**
     * Get categories with their question count.
     * 
     * @return array Array of categories with question count
     */
    public function getCategoriesWithQuestionCount(): array
    {
        return $this->categoryRepository->findWithQuestionCount();
    }

    /**
     * Find a category by name.
     * 
     * @param string $name The category name
     * @return Category|null The category or null if not found
     */
    public function findCategoryByName(string $name): ?Category
    {
        return $this->categoryRepository->findOneBy(['name' => $name]);
    }

    /**
     * Find or create a category by name.
     * 
     * @param string $name The category name
     * @return Category The found or created category
     */
    public function findOrCreateCategoryByName(string $name): Category
    {
        $category = $this->findCategoryByName($name);
        
        if (!$category) {
            $category = new Category();
            $category->setName($name);
            $this->createCategory($category);
        }
        
        return $category;
    }
}