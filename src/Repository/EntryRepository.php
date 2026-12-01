<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Entry;
use App\Entity\Feed;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository for managing Entry entities.
 *
 * @method Entry|null find($id, $lockMode = null, $lockVersion = null)
 * @method Entry|null findOneBy(array $criteria, array $orderBy = null)
 * @method Entry[]    findAll()
 * @method Entry[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class EntryRepository extends ServiceEntityRepository
{
    /**
     * Repository constructor.
     *
     * @param ManagerRegistry $registry The Doctrine registry
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Entry::class);
    }

    /**
     * Adds an entry to the database.
     *
     * @param Entry $entity The entry to add
     * @param bool  $flush  Whether to flush the changes immediately
     *
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Entry $entity, bool $flush = true): void
    {
        $this->_em->persist($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * Removes an entry from the database.
     *
     * @param Entry $entity The entry to remove
     * @param bool  $flush  Whether to flush the changes immediately
     *
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function remove(Entry $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * Checks if an entry with the given hash exists for a specific feed.
     *
     * @param Feed  $feed The feed to check
     * @param mixed $hash The hash to check
     *
     * @return bool True if the entry exists, false otherwise
     */
    public function exists(Feed $feed, $hash): bool
    {
        return $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.feed = :feedId AND e.hash = :hash')
            ->setParameter('feedId', $feed->getId())
            ->setParameter('hash', $hash)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    /**
     * Counts the unread entries of a specific feed.
     *
     * @param Feed $feed The feed to count the unread entries of
     *
     * @return int The number of unread entries
     */
    public function countUnreads(Feed $feed): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.feed = :feed AND e.readed = :readed')
            ->setParameter('feed', $feed->getId(), 'uuid')
            ->setParameter('readed', false)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Counts the unread entries of all the feeds of a specific category.
     *
     * @param Category $category The category to count the unread entries of
     *
     * @return int The number of unread entries
     */
    public function countUnreadsByCategory(Category $category): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->innerJoin('e.feed', 'f')
            ->where('f.category = :category AND e.readed = :readed')
            ->setParameter('category', $category->getId(), 'uuid')
            ->setParameter('readed', false)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Updates the read status of several entries at once.
     *
     * @param string[] $ids    The unique identifiers of the entries to update
     * @param bool     $readed The read status to apply
     *
     * @return int The number of updated entries
     */
    public function updateReaded(array $ids, bool $readed = true): int
    {
        if ([] === $ids) {
            return 0;
        }

        return (int) $this->createQueryBuilder('e')
            ->update()
            ->set('e.readed', ':readed')
            ->where('e.id IN (:ids)')
            ->setParameter('readed', $readed)
            ->setParameter('ids', $ids, ArrayParameterType::STRING)
            ->getQuery()
            ->execute();
    }

    /**
     * Updates the read status of all the entries of several feeds.
     *
     * @param string[] $feedIds The unique identifiers of the feeds
     * @param bool     $readed  The read status to apply
     *
     * @return int The number of updated entries
     */
    public function updateReadedByFeeds(array $feedIds, bool $readed = true): int
    {
        if ([] === $feedIds) {
            return 0;
        }

        return (int) $this->createQueryBuilder('e')
            ->update()
            ->set('e.readed', ':readed')
            ->where('e.feed IN (:feedIds)')
            ->setParameter('readed', $readed)
            ->setParameter('feedIds', $feedIds, ArrayParameterType::STRING)
            ->getQuery()
            ->execute();
    }

    /**
     * Updates the read status of all the entries of the feeds of several categories.
     *
     * @param string[] $categoryIds The unique identifiers of the categories
     * @param bool     $readed      The read status to apply
     *
     * @return int The number of updated entries
     */
    public function updateReadedByCategories(array $categoryIds, bool $readed = true): int
    {
        if ([] === $categoryIds) {
            return 0;
        }

        $feeds = $this->getEntityManager()->createQueryBuilder()
            ->select('f.id')
            ->from(Feed::class, 'f')
            ->where('f.category IN (:categoryIds)');

        return (int) $this->createQueryBuilder('e')
            ->update()
            ->set('e.readed', ':readed')
            ->where(sprintf('e.feed IN (%s)', $feeds->getDQL()))
            ->setParameter('readed', $readed)
            ->setParameter('categoryIds', $categoryIds, ArrayParameterType::STRING)
            ->getQuery()
            ->execute();
    }

    /**
     * Purges old entries from a feed based on its purge date.
     *
     * @param Feed $feed The feed to purge entries from
     *
     * @return bool True if the purge was successful
     */
    public function purge(Feed $feed): bool
    {
        return $this->createQueryBuilder('e')
            ->delete()
            ->where('e.date < :date')
            ->setParameter('date', $feed->getPurgeAfterDaysDate())
            ->getQuery()
            ->getResult()
        ;
    }
}
