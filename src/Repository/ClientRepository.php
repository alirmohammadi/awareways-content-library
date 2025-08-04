<?php

namespace App\Repository;

use App\Entity\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * ClientRepository
 * 
 * This repository handles database operations for the Client entity.
 * 
 * @extends ServiceEntityRepository<Client>
 *
 * @method Client|null find($id, $lockMode = null, $lockVersion = null)
 * @method Client|null findOneBy(array $criteria, array $orderBy = null)
 * @method Client[]    findAll()
 * @method Client[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ClientRepository extends ServiceEntityRepository
{
    /**
     * Constructor
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    /**
     * Save a client entity to the database.
     *
     * @param Client $entity
     * @param bool $flush
     */
    public function save(Client $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a client entity from the database.
     */
    public function remove(Client $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find clients ordered by name.
     * 
     * @return Client[]
     */
    public function findAllOrderedByName(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find clients with their assigned quizzes count.
     * 
     * @return array Array of clients with quiz count
     */
    public function findWithQuizCount(): array
    {
        return $this->createQueryBuilder('c')
            ->select('c', 'COUNT(cq.id) as quizCount')
            ->leftJoin('c.clientQuizzes', 'cq')
            ->groupBy('c.id')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Search clients by name, email, or company.
     * 
     * @param string $term The search term
     * @return Client[] Matching clients
     */
    public function searchByTerm(string $term): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.name LIKE :term')
            ->orWhere('c.email LIKE :term')
            ->orWhere('c.company LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find clients created within a date range.
     * 
     * @param \DateTimeInterface $startDate Start date
     * @param \DateTimeInterface $endDate End date
     * @return Client[] Clients created within the date range
     */
    public function findByDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.createdAt >= :startDate')
            ->andWhere('c.createdAt <= :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find clients with no assigned quizzes.
     * 
     * @return Client[] Clients with no quizzes
     */
    public function findWithNoQuizzes(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.clientQuizzes', 'cq')
            ->groupBy('c.id')
            ->having('COUNT(cq.id) = 0')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}