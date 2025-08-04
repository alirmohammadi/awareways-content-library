<?php

namespace App\Repository;

use App\Entity\Tag;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * TagRepository
 * 
 * This repository handles database operations for the Tag entity.
 * 
 * @extends ServiceEntityRepository<Tag>
 *
 * @method Tag|null find($id, $lockMode = null, $lockVersion = null)
 * @method Tag|null findOneBy(array $criteria, array $orderBy = null)
 * @method Tag[]    findAll()
 * @method Tag[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TagRepository extends ServiceEntityRepository
{
    /**
     * Constructor
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tag::class);
    }

    /**
     * Save a tag entity to the database.
     *
     * @param Tag $entity
     * @param bool $flush
     */
    public function save(Tag $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a tag entity from the database.
     */
    public function remove(Tag $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find tags ordered by name.
     * 
     * @return Tag[]
     */
    public function findAllOrderedByName(): array
    {
        return $this->createQueryBuilder('t')
            ->orderBy('t.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find tags with their associated questions count.
     * 
     * @return array Array of tags with question count
     */
    public function findWithQuestionCount(): array
    {
        $results = $this->createQueryBuilder('t')
            ->select('t', 'COUNT(q.id) AS questionCount')
            ->leftJoin('t.questions', 'q')
            ->groupBy('t.id')
            ->orderBy('t.name', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(static function ($row) {
            /** @var \App\Entity\Tag $tag */
            $tag = $row[0];
            $count = $row['questionCount'] ?? $row[1] ?? 0;

            return [
                'id' => $tag->getId(),
                'name' => $tag->getName(),
                'questionCount' => (int) $count,
            ];
        }, $results);
    }

    /**
     * Find or create a tag by name.
     * 
     * @param string $name The tag name
     * @return Tag The found or created tag
     */
    public function findOrCreateByName(string $name): Tag
    {
        $tag = $this->findOneBy(['name' => $name]);
        
        if (!$tag) {
            $tag = new Tag();
            $tag->setName($name);
            $this->save($tag, true);
        }
        
        return $tag;
    }

    /**
     * Find tags by a partial name match.
     * 
     * @param string $term The search term
     * @return Tag[] Matching tags
     */
    public function findBySearchTerm(string $term): array
    {
        return $this->createQueryBuilder('t')
            ->where('t.name LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->orderBy('t.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}