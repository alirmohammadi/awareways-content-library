<?php

namespace App\Repository;

use App\Entity\Quiz;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * QuizRepository
 * 
 * This repository handles database operations for the Quiz entity.
 * 
 * @extends ServiceEntityRepository<Quiz>
 */
class QuizRepository extends ServiceEntityRepository
{
    /**
     * Constructor
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Quiz::class);
    }

    /**
     * Save a quiz entity to the database.
     */
    public function save(Quiz $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a quiz entity from the database.
     */
    public function remove(Quiz $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find quizzes ordered by title.
     * 
     * @return Quiz[]
     */
    public function findAllOrderedByTitle(): array
    {
        return $this->createQueryBuilder('q')
            ->orderBy('q.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find published quizzes.
     * 
     * @return Quiz[]
     */
    public function findPublished(): array
    {
        return $this->createQueryBuilder('q')
            ->where('q.isPublished = :published')
            ->setParameter('published', true)
            ->orderBy('q.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find quizzes with their question count.
     * 
     * @return array Array of quizzes with question count
     */
    public function findWithQuestionCount(): array
    {
        return $this->createQueryBuilder('q')
            ->select('q', 'COUNT(DISTINCT qu.id) as questionCount')
            ->leftJoin('q.questions', 'qu')
            ->groupBy('q.id')
            ->orderBy('q.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find quizzes with their client assignment count.
     * 
     * @return array Array of quizzes with client count
     */
    public function findWithClientCount(): array
    {
        return $this->createQueryBuilder('q')
            ->select('q', 'COUNT(DISTINCT cq.id) as clientCount')
            ->leftJoin('q.clientQuizzes', 'cq')
            ->groupBy('q.id')
            ->orderBy('q.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Search quizzes by title or description.
     * 
     * @param string $term The search term
     * @return Quiz[] Matching quizzes
     */
    public function searchByTerm(string $term): array
    {
        return $this->createQueryBuilder('q')
            ->where('q.title LIKE :term')
            ->orWhere('q.description LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->orderBy('q.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find quizzes created within a date range.
     * 
     * @param \DateTimeInterface $startDate Start date
     * @param \DateTimeInterface $endDate End date
     * @return Quiz[] Quizzes created within the date range
     */
    public function findByDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('q')
            ->where('q.createdAt >= :startDate')
            ->andWhere('q.createdAt <= :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('q.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all versions of a quiz.
     * 
     * @param Quiz $quiz The quiz to find versions for
     * @return Quiz[] All versions of the quiz (including the quiz itself)
     */
    public function findAllVersions(Quiz $quiz): array
    {
        // Find the root version
        $rootVersion = $quiz;
        while ($rootVersion->getParentVersion() !== null) {
            $rootVersion = $rootVersion->getParentVersion();
        }
        
        // Get all versions recursively
        $versions = [$rootVersion];
        $this->collectChildVersions($rootVersion, $versions);
        
        // Sort by version number
        usort($versions, function(Quiz $a, Quiz $b) {
            return version_compare($a->getVersion(), $b->getVersion());
        });
        
        return $versions;
    }
    
    /**
     * Helper method to recursively collect child versions.
     * 
     * @param Quiz $quiz The quiz to collect children for
     * @param Quiz[] &$versions Array to store collected versions
     */
    private function collectChildVersions(Quiz $quiz, array &$versions): void
    {
        foreach ($quiz->getChildVersions() as $childVersion) {
            $versions[] = $childVersion;
            $this->collectChildVersions($childVersion, $versions);
        }
    }

    /**
     * Find quizzes with no questions.
     * 
     * @return Quiz[] Quizzes with no questions
     */
    public function findWithNoQuestions(): array
    {
        return $this->createQueryBuilder('q')
            ->leftJoin('q.questions', 'qu')
            ->groupBy('q.id')
            ->having('COUNT(qu.id) = 0')
            ->orderBy('q.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find a quiz by parent (or itself) and version.
     *
     * @param int $parentId
     * @param string $version
     * @return Quiz|null
     */
    public function findByParentAndVersion(int $parentId, string $version): ?Quiz
    {
        return $this->createQueryBuilder('q')
            ->where('q.parentVersion = :parent OR q.id = :parent')
            ->andWhere('q.version = :version')
            ->setParameter('parent', $parentId)
            ->setParameter('version', $version)
            ->getQuery()
            ->getOneOrNullResult();
    }
}