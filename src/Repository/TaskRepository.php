<?php

namespace App\Repository;

use App\Entity\Task;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Task>
 */
class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    /**
     * Filtra las tareas por criterios dinámicos (status, project, employee).
     *
     * @param array $criteria ['status' => 'PENDING', 'project' => 2, 'employee' => 5]
     * @return Task[]
     */
    public function findByCriteria(array $criteria): array
    {
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.project', 'p')->addSelect('p')
            ->leftJoin('t.assignee', 'e')->addSelect('e');

        if (!empty($criteria['status'])) {
            $qb->andWhere('t.status = :status')
               ->setParameter('status', $criteria['status']);
        }

        if (!empty($criteria['project'])) {
            $qb->andWhere('p.id = :projectId')
               ->setParameter('projectId', $criteria['project']);
        }

        if (!empty($criteria['employee'])) {
            $qb->andWhere('e.id = :employeeId')
               ->setParameter('employeeId', $criteria['employee']);
        }

        return $qb->getQuery()->getResult();
    }

    //    /**
    //     * @return Task[] Returns an array of Task objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('t.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Task
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
