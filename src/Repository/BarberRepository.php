<?php

namespace App\Repository;

use App\Entity\Barber;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Barber>
 */
class BarberRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Barber::class);
    }

//    /**
//     * @return Barber[] Returns an array of Barber objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('b.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

    /**
     * @return Barber[]
     */
    public function search(string $query = null, string $location = null, \DateTimeInterface $dateTime = null): array
    {
        $qb = $this->createQueryBuilder('b');

        if ($query) {
            $qb->andWhere('b.name LIKE :query')
               ->setParameter('query', '%' . $query . '%');
        }

        if ($location) {
            $qb->andWhere('b.location LIKE :location')
               ->setParameter('location', '%' . $location . '%');
        }

        if ($dateTime) {
            // On cherche les barbiers qui n'ont pas de réservation ACCEPTED à cette heure précise
            // Pour simplifier, on considère qu'une prestation dure 1 heure
            $startTime = clone $dateTime;
            $endTime = (clone $dateTime)->modify('+1 hour');

            $subQuery = $this->getEntityManager()->createQueryBuilder()
                ->select('IDENTITY(r.barber)')
                ->from('App\Entity\Reservation', 'r')
                ->where('r.status = :status')
                ->andWhere('r.requestedTime < :endTime')
                ->andWhere('r.requestedTime >= :startTime');

            $qb->andWhere($qb->expr()->notIn('b.id', $subQuery->getDQL()))
               ->setParameter('status', \App\Enum\ReservationStatus::ACCEPTED)
               ->setParameter('startTime', $startTime)
               ->setParameter('endTime', $endTime);
        }

        return $qb->getQuery()->getResult();
    }
}
