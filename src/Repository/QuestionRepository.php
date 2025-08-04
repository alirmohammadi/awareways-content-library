<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Question;
use App\Entity\Tag;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * QuestionRepository
 * 
 * This repository handles database operations for the Question entity.
 * 
 * @extends ServiceEntityRepository<Question>
 *
 * @method Question|null find($id, $lockMode = null, $lockVersion = null)
 * @method Question|null findOneBy(array $criteria, array $orderBy = null)
 * @method Question[]    findAll()
 * @method Question[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class QuestionRepository extends ServiceEntityRepository
{
    /**
     * Constructor
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Question::class);
    }

    /**
     * Save a question entity to the database.
     *
     * @param Question $entity
     * @param bool $flush
     */
    public function save(Question $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a question entity from the database.
     */
    public function remove(Question $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find questions ordered by creation date (newest first).
     * 
     * @return Question[]
     */
    public function findAllOrderedByNewest(): array
    {
        return $this->createQueryBuilder('q')
            ->orderBy('q.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find questions by category.
     * 
     * @param Category $category The category to filter by
     * @return Question[] Questions in the specified category
     */
    public function findByCategory(Category $category): array
    {
        return $this->createQueryBuilder('q')
            ->where('q.category = :category')
            ->setParameter('category', $category)
            ->orderBy('q.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find questions by tag.
     * 
     * @param Tag $tag The tag to filter by
     * @return Question[] Questions with the specified tag
     */
    public function findByTag(Tag $tag): array
    {
        return $this->createQueryBuilder('q')
            ->join('q.tags', 't')
            ->where('t = :tag')
            ->setParameter('tag', $tag)
            ->orderBy('q.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find questions by type.
     * 
     * @param string $type The question type to filter by
     * @return Question[] Questions of the specified type
     */
    public function findByType(string $type): array
    {
        return $this->createQueryBuilder('q')
            ->where('q.type = :type')
            ->setParameter('type', $type)
            ->orderBy('q.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find questions by difficulty level.
     * 
     * @param int $difficulty The difficulty level to filter by
     * @return Question[] Questions with the specified difficulty
     */
    public function findByDifficulty(int $difficulty): array
    {
        return $this->createQueryBuilder('q')
            ->where('q.difficulty = :difficulty')
            ->setParameter('difficulty', $difficulty)
            ->orderBy('q.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Search questions by text.
     * 
     * @param string $term The search term
     * @return Question[] Matching questions
     */
    public function searchByTerm(string $term): array
    {
        return $this->createQueryBuilder('q')
            ->where('q.text LIKE :term')
            ->orWhere('q.explanation LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->orderBy('q.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find questions that are not in a specific quiz.
     * 
     * @param int $quizId The quiz ID
     * @return Question[] Questions not in the specified quiz
     */
    public function findQuestionsNotInQuiz(int $quizId): array
    {
        return $this->createQueryBuilder('q')
            ->leftJoin('q.quizzes', 'qz')
            ->where('qz.id != :quizId OR qz.id IS NULL')
            ->setParameter('quizId', $quizId)
            ->orderBy('q.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find questions with advanced filtering.
     * 
     * @param array $criteria Filtering criteria
     * @return Question[] Filtered questions
     */
    public function findByFilters(array $criteria): array
    {
        $qb = $this->createQueryBuilder('q');
        
        if (isset($criteria['category']) && $criteria['category']) {
            $qb->andWhere('q.category = :category')
               ->setParameter('category', $criteria['category']);
        }
        
        if (isset($criteria['type']) && $criteria['type']) {
            $qb->andWhere('q.type = :type')
               ->setParameter('type', $criteria['type']);
        }
        
        if (isset($criteria['difficulty']) && $criteria['difficulty']) {
            $qb->andWhere('q.difficulty = :difficulty')
               ->setParameter('difficulty', $criteria['difficulty']);
        }
        
        if (isset($criteria['tag']) && $criteria['tag']) {
            $qb->join('q.tags', 't')
               ->andWhere('t = :tag')
               ->setParameter('tag', $criteria['tag']);
        }
        
        if (isset($criteria['search']) && $criteria['search']) {
            $qb->andWhere('q.text LIKE :search OR q.explanation LIKE :search')
               ->setParameter('search', '%' . $criteria['search'] . '%');
        }
        
        $qb->orderBy('q.createdAt', 'DESC');
        
        return $qb->getQuery()->getResult();
    }

    /**
     * Get question statistics by type.
     * 
     * @return array Statistics about question types
     */
    public function getQuestionTypeStats(): array
    {
        $stats = [];
        
        foreach (Question::TYPES as $label => $type) {
            $count = $this->createQueryBuilder('q')
                ->select('COUNT(q.id)')
                ->where('q.type = :type')
                ->setParameter('type', $type)
                ->getQuery()
                ->getSingleScalarResult();
            
            $stats[$label] = (int)$count;
        }
        
        return $stats;
    }
}