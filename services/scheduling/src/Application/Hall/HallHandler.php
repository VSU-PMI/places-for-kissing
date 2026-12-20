<?php

declare(strict_types=1);

namespace App\Application\Hall;

use App\Domain\Hall\Hall;
use App\Domain\Hall\HallNotFound;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class HallHandler
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** @return list<Hall> */
    public function list(): array
    {
        return $this->em->getRepository(Hall::class)->findBy([], ['name' => 'ASC']);
    }

    public function get(string $id): Hall
    {
        return $this->em->find(Hall::class, Uuid::fromString($id)) ?? throw new HallNotFound('Hall not found');
    }

    /** @param list<int> $rows */
    public function create(string $name, array $rows): Hall
    {
        $hall = new Hall(Uuid::v7(), $name, $rows);
        $this->em->persist($hall);
        $this->em->flush();

        return $hall;
    }

    public function retire(string $id): Hall
    {
        $hall = $this->get($id);
        $hall->retire();
        $this->em->flush();

        return $hall;
    }
}
