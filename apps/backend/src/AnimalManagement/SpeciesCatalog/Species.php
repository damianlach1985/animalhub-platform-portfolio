<?php

declare(strict_types=1);

namespace App\AnimalManagement\SpeciesCatalog;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'species')]
final class Species
{
    #[ORM\Id]
    #[ORM\Column(type: 'guid')]
    private string $id;

    #[ORM\Column(length: 255)]
    private string $polishName;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $scientificName;
}
