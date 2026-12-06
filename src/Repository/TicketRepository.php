<?php

namespace App\Repository;

use App\Entity\Ticket;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ticket>
 */
class TicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ticket::class);
    }

    /**
     * Nombre de tickets terminés par un agent depuis une date donnée.
     */
    public function countTraitesDepuis(User $agent, \DateTimeImmutable $depuis): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.agent = :agent')
            ->andWhere('t.dateFin >= :depuis')
            ->setParameter('agent', $agent)
            ->setParameter('depuis', $depuis)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Tickets entièrement traités (appelés puis terminés), pour les statistiques.
     *
     * @return Ticket[]
     */
    public function findTraites(): array
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.dateAppel IS NOT NULL')
            ->andWhere('t.dateFin IS NOT NULL')
            ->getQuery()
            ->getResult();
    }
}