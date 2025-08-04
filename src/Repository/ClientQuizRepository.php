<?php

namespace App\Repository;

use App\Entity\Client;
use App\Entity\ClientQuiz;
use App\Entity\Quiz;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * ClientQuizRepository
 * 
 * This repository handles database operations for the ClientQuiz entity.
 * 
 * @extends ServiceEntityRepository<ClientQuiz>
 *
 * @method ClientQuiz|null find($id, $lockMode = null, $lockVersion = null)
 * @method ClientQuiz|null findOneBy(array $criteria, array $orderBy = null)
 * @method ClientQuiz[]    findAll()
 * @method ClientQuiz[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ClientQuizRepository extends ServiceEntityRepository
{
    /**
     * Constructor
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ClientQuiz::class);
    }

    /**
     * Save a client quiz entity to the database.
     */
    public function save(ClientQuiz $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a client quiz entity from the database.
     */
    public function remove(ClientQuiz $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find client quizzes ordered by assignment date (newest first).
     * 
     * @return ClientQuiz[]
     */
    public function findAllOrderedByNewest(): array
    {
        return $this->createQueryBuilder('cq')
            ->orderBy('cq.assignedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find client quizzes by client.
     * 
     * @param Client $client The client to filter by
     * @return ClientQuiz[] Client quizzes for the specified client
     */
    public function findByClient(Client $client): array
    {
        return $this->createQueryBuilder('cq')
            ->where('cq.client = :client')
            ->setParameter('client', $client)
            ->orderBy('cq.assignedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find client quizzes by quiz.
     * 
     * @param Quiz $quiz The quiz to filter by
     * @return ClientQuiz[] Client quizzes for the specified quiz
     */
    public function findByQuiz(Quiz $quiz): array
    {
        return $this->createQueryBuilder('cq')
            ->where('cq.quiz = :quiz')
            ->setParameter('quiz', $quiz)
            ->orderBy('cq.assignedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find client quizzes by status.
     * 
     * @param string $status The status to filter by
     * @return ClientQuiz[] Client quizzes with the specified status
     */
    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('cq')
            ->where('cq.status = :status')
            ->setParameter('status', $status)
            ->orderBy('cq.assignedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find overdue client quizzes.
     * 
     * @return ClientQuiz[] Overdue client quizzes
     */
    public function findOverdue(): array
    {
        $now = new \DateTimeImmutable();
        
        return $this->createQueryBuilder('cq')
            ->where('cq.deadline < :now')
            ->andWhere('cq.status != :completed')
            ->andWhere('cq.status != :expired')
            ->setParameter('now', $now)
            ->setParameter('completed', ClientQuiz::STATUS_COMPLETED)
            ->setParameter('expired', ClientQuiz::STATUS_EXPIRED)
            ->orderBy('cq.deadline', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find client quizzes with upcoming deadlines.
     * 
     * @param int $days Number of days to look ahead
     * @return ClientQuiz[] Client quizzes with upcoming deadlines
     */
    public function findUpcomingDeadlines(int $days = 7): array
    {
        $now = new \DateTimeImmutable();
        $future = $now->modify("+{$days} days");
        
        return $this->createQueryBuilder('cq')
            ->where('cq.deadline >= :now')
            ->andWhere('cq.deadline <= :future')
            ->andWhere('cq.status != :completed')
            ->andWhere('cq.status != :expired')
            ->setParameter('now', $now)
            ->setParameter('future', $future)
            ->setParameter('completed', ClientQuiz::STATUS_COMPLETED)
            ->setParameter('expired', ClientQuiz::STATUS_EXPIRED)
            ->orderBy('cq.deadline', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find client quizzes assigned within a date range.
     * 
     * @param \DateTimeInterface $startDate Start date
     * @param \DateTimeInterface $endDate End date
     * @return ClientQuiz[] Client quizzes assigned within the date range
     */
    public function findByAssignmentDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('cq')
            ->where('cq.assignedAt >= :startDate')
            ->andWhere('cq.assignedAt <= :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('cq.assignedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find client quizzes completed within a date range.
     * 
     * @param \DateTimeInterface $startDate Start date
     * @param \DateTimeInterface $endDate End date
     * @return ClientQuiz[] Client quizzes completed within the date range
     */
    public function findByCompletionDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('cq')
            ->where('cq.completedAt >= :startDate')
            ->andWhere('cq.completedAt <= :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('cq.completedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get completion statistics.
     * 
     * @return array Statistics about quiz completion
     */
    public function getCompletionStats(): array
    {
        $stats = [];
        
        foreach (ClientQuiz::STATUSES as $label => $status) {
            $count = $this->createQueryBuilder('cq')
                ->select('COUNT(cq.id)')
                ->where('cq.status = :status')
                ->setParameter('status', $status)
                ->getQuery()
                ->getSingleScalarResult();
            
            $stats[$label] = (int)$count;
        }
        
        return $stats;
    }

    /**
     * Find client quizzes with advanced filtering.
     * 
     * @param array $criteria Filtering criteria
     * @return ClientQuiz[] Filtered client quizzes
     */
    public function findByFilters(array $criteria): array
    {
        $qb = $this->createQueryBuilder('cq');
        
        if (isset($criteria['client']) && $criteria['client']) {
            $qb->andWhere('cq.client = :client')
               ->setParameter('client', $criteria['client']);
        }
        
        if (isset($criteria['quiz']) && $criteria['quiz']) {
            $qb->andWhere('cq.quiz = :quiz')
               ->setParameter('quiz', $criteria['quiz']);
        }
        
        if (isset($criteria['status']) && $criteria['status']) {
            $qb->andWhere('cq.status = :status')
               ->setParameter('status', $criteria['status']);
        }
        
        if (isset($criteria['startDate']) && $criteria['startDate']) {
            $qb->andWhere('cq.assignedAt >= :startDate')
               ->setParameter('startDate', $criteria['startDate']);
        }
        
        if (isset($criteria['endDate']) && $criteria['endDate']) {
            $qb->andWhere('cq.assignedAt <= :endDate')
               ->setParameter('endDate', $criteria['endDate']);
        }
        
        $qb->orderBy('cq.assignedAt', 'DESC');
        
        return $qb->getQuery()->getResult();
    }
}