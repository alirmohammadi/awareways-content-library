<?php

namespace App\Controller;

use App\Entity\Category;
use App\Service\CategoryService;
use App\Service\QuestionService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Dto\CategoryController\NewRequest;
use App\Dto\CategoryController\NewResponse;
use App\Validator\CategoryValidator;

/**
 * API Controller for managing categories.
 */
#[Route('/api/categories')]
class CategoryController extends AbstractController
{
    private CategoryService $categoryService;
    private QuestionService $questionService;

    public function __construct(CategoryService $categoryService, QuestionService $questionService)
    {
        $this->categoryService = $categoryService;
        $this->questionService = $questionService;
    }

    #[Route('', name: 'api_category_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $categories = $this->categoryService->getCategoriesWithQuestionCount();
        $result = [];
        foreach ($categories as $category) {
            if (is_array($category) && isset($category[0]) && isset($category['questionCount'])) {
                $catEntity = $category[0];
                $result[] = [
                    'id' => $catEntity->getId(),
                    'name' => $catEntity->getName(),
                    'questionCount' => $category['questionCount'],
                ];
            } elseif (is_object($category) && method_exists($category, 'getId')) {
                $result[] = [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                    'questionCount' => 0,
                ];
            }
        }
        return $this->json($result);
    }

    #[Route('', name: 'api_category_new', methods: ['POST'])]
    public function new(Request $request, CategoryValidator $validator): JsonResponse
    {
        $req = NewRequest::fromArray(json_decode($request->getContent(), true));
        $errors = $req->validate($validator);
        if ($errors) {
            return $this->json(['error' => $errors], 400);
        }

        $category = $req->toEntity();
        $this->categoryService->createCategory($category);

        $resp = NewResponse::fromEntity($category);
        return $this->json($resp, 201);
    }

    #[Route('/{id}', name: 'api_category_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $category = $this->categoryService->getCategoryById($id);
        if (!$category) {
            return $this->json(['error' => 'Category not found'], 404);
        }
        $questions = $this->questionService->getQuestionsByCategory($category);

        $questionsArr = [];
        foreach ($questions as $question) {
            $questionsArr[] = [
                'id' => $question->getId(),
                'text' => $question->getText(),
            ];
        }

        return $this->json([
            'id' => $category->getId(),
            'name' => $category->getName(),
            'questions' => $questionsArr,
        ]);
    }

    #[Route('/{id}', name: 'api_category_edit', methods: ['PUT', 'PATCH'])]
    public function edit(Request $request, int $id): JsonResponse
    {
        $category = $this->categoryService->getCategoryById($id);
        if (!$category) {
            return $this->json(['error' => 'Category not found'], 404);
        }
        $data = json_decode($request->getContent(), true);
        if (!$data || empty($data['name'])) {
            return $this->json(['error' => 'Invalid or missing name'], 400);
        }
        $category->setName($data['name']);
        $this->categoryService->updateCategory($category);
        return $this->json([
            'id' => $category->getId(),
            'name' => $category->getName(),
        ]);
    }

    #[Route('/{id}', name: 'api_category_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $category = $this->categoryService->getCategoryById($id);
        if (!$category) {
            return $this->json(['error' => 'Category not found'], 404);
        }
        $questions = $this->questionService->getQuestionsByCategory($category);
        if (count($questions) > 0) {
            return $this->json(['error' => 'Cannot delete category because it has questions assigned to it.'], 400);
        }
        $this->categoryService->deleteCategory($category);
        return $this->json(['success' => true]);
    }
}