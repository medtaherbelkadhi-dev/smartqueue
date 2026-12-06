<?php

namespace App\Repository;

use App\Entity\Service;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Service>
 */
class ServiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Service::class);
    }

    /**
     * Recherche des services par mot-clé (nom ou description) et par catégorie.
     * Les valeurs saisies passent par des paramètres : pas de risque d'injection SQL.
     *
     * @return Service[]
     */
    public function search(string $motCle = '', ?int $categorieId = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.categorie', 'c')
            ->addSelect('c')
            ->orderBy('s.nom', 'ASC');

        if ($motCle !== '') {
            $qb->andWhere('s.nom LIKE :motCle OR s.description LIKE :motCle')
               ->setParameter('motCle', '%' . $motCle . '%');
        }

        if ($categorieId !== null) {
            $qb->andWhere('c.id = :categorieId')
               ->setParameter('categorieId', $categorieId);
        }

        return $qb->getQuery()->getResult();
    }
}