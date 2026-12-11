<?php

namespace Ali\DatatableBundle\Tests\TestBundle\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'categories')]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    protected ?int $id = null;

    #[ORM\Column(length: 100)]
    protected string $name = '';

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }
}
