<?php

namespace App\Service;

use App\Entity\Question;
use App\Entity\Category;
use App\Entity\Tag;
use App\Repository\QuestionRepository;
use App\Repository\CategoryRepository;
use App\Repository\TagRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Service for handling Question-related business logic.
 */
class QuestionService
{
    private EntityManagerInterface $entityManager;
    private QuestionRepository $questionRepository;
    private CategoryRepository $categoryRepository;
    private TagRepository $tagRepository;

    /**
     * Constructor.
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        QuestionRepository $questionRepository,
        CategoryRepository $categoryRepository,
        TagRepository $tagRepository
    ) {
        $this->entityManager = $entityManager;
        $this->questionRepository = $questionRepository;
        $this->categoryRepository = $categoryRepository;
        $this->tagRepository = $tagRepository;
    }

    /**
     * Get all questions.
     * 
     * @return Question[] Array of questions
     */
    public function getAllQuestions(): array
    {
        // Returns all questions ordered by newest for easy review
        return $this->questionRepository->findAllOrderedByNewest();
    }

    /**
     * Get a question by ID.
     * 
     * @param int $id The question ID
     * @return Question The question
     * @throws NotFoundHttpException If the question is not found
     */
    public function getQuestionById(int $id): Question
    {
        $question = $this->questionRepository->find($id);
        if (!$question) {
            throw new NotFoundHttpException(sprintf('Question with ID %d not found', $id));
        }
        return $question;
    }

    /**
     * Create a new question.
     * 
     * @param Question $question The question to create
     * @return Question The created question
     */
    public function createQuestion(Question $question): Question
    {
        $this->questionRepository->save($question, true);
        
        return $question;
    }

    /**
     * Update an existing question.
     * 
     * @param Question $question The question to update
     * @return Question The updated question
     */
    public function updateQuestion(Question $question): Question
    {
        $this->questionRepository->save($question, true);
        
        return $question;
    }

    /**
     * Delete a question.
     * 
     * @param Question $question The question to delete
     */
    public function deleteQuestion(Question $question): void
    {
        $this->questionRepository->remove($question, true);
    }

    /**
     * Get questions by category.
     * 
     * @param Category $category The category
     * @return Question[] Questions in the specified category
     */
    public function getQuestionsByCategory(Category $category): array
    {
        return $this->questionRepository->findByCategory($category);
    }

    /**
     * Get questions by tag.
     * 
     * @param Tag $tag The tag
     * @return Question[] Questions with the specified tag
     */
    public function getQuestionsByTag(Tag $tag): array
    {
        return $this->questionRepository->findByTag($tag);
    }

    /**
     * Get questions by type.
     * 
     * @param string $type The question type
     * @return Question[] Questions of the specified type
     */
    public function getQuestionsByType(string $type): array
    {
        return $this->questionRepository->findByType($type);
    }

    /**
     * Get questions by difficulty level.
     * 
     * @param int $difficulty The difficulty level
     * @return Question[] Questions with the specified difficulty
     */
    public function getQuestionsByDifficulty(int $difficulty): array
    {
        return $this->questionRepository->findByDifficulty($difficulty);
    }

    /**
     * Search questions by text.
     * 
     * @param string $term The search term
     * @return Question[] Matching questions
     */
    public function searchQuestions(string $term): array
    {
        return $this->questionRepository->searchByTerm($term);
    }

    /**
     * Get questions with advanced filtering.
     * 
     * @param array $criteria Filtering criteria
     * @return Question[] Filtered questions
     */
    public function getQuestionsByFilters(array $criteria): array
    {
        return $this->questionRepository->findByFilters($criteria);
    }

    /**
     * Add a tag to a question.
     * 
     * @param Question $question The question
     * @param Tag $tag The tag to add
     * @return Question The updated question
     */
    public function addTagToQuestion(Question $question, Tag $tag): Question
    {
        if (!$question->getTags()->contains($tag)) {
            $question->addTag($tag);
            $this->questionRepository->save($question, true);
        }
        
        return $question;
    }

    /**
     * Remove a tag from a question.
     * 
     * @param Question $question The question
     * @param Tag $tag The tag to remove
     * @return Question The updated question
     */
    public function removeTagFromQuestion(Question $question, Tag $tag): Question
    {
        if ($question->getTags()->contains($tag)) {
            $question->removeTag($tag);
            $this->questionRepository->save($question, true);
        }
        
        return $question;
    }

    /**
     * Set the category of a question.
     * 
     * @param Question $question The question
     * @param Category|null $category The category to set
     * @return Question The updated question
     */
    public function setQuestionCategory(Question $question, ?Category $category): Question
    {
        $question->setCategory($category);
        $this->questionRepository->save($question, true);
        
        return $question;
    }

    /**
     * Get question statistics by type.
     * 
     * @return array Statistics about question types
     */
    public function getQuestionTypeStats(): array
    {
        return $this->questionRepository->getQuestionTypeStats();
    }

    /**
     * Find or create tags by names.
     * 
     * @param array $tagNames Array of tag names
     * @return Tag[] Array of tags
     */
    public function findOrCreateTagsByNames(array $tagNames): array
    {
        $tags = [];
        
        foreach ($tagNames as $name) {
            $name = trim($name);
            
            if (!empty($name)) {
                $tags[] = $this->tagRepository->findOrCreateByName($name);
            }
        }
        
        return $tags;
    }

    /**
     * Process tags for a question from a comma-separated string.
     * 
     * @param Question $question The question
     * @param string $tagsString Comma-separated tag names
     * @return Question The updated question
     */
    public function processQuestionTags(Question $question, string $tagsString): Question
    {
        // Clear existing tags
        foreach ($question->getTags() as $tag) {
            $question->removeTag($tag);
        }
        
        // Add new tags
        $tagNames = explode(',', $tagsString);
        $tags = $this->findOrCreateTagsByNames($tagNames);
        
        foreach ($tags as $tag) {
            $question->addTag($tag);
        }
        
        $this->questionRepository->save($question, true);
        
        return $question;
    }
}