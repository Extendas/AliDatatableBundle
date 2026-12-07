<?php

namespace Ali\DatatableBundle\Tests\TestBundle\Controller;

use Ali\DatatableBundle\Tests\TestBundle\Entity\Product;
use Ali\DatatableBundle\Util\Datatable;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

class DefaultController
{
    public function __construct(private Datatable $datatable, private Environment $twig)
    {
    }

    public function indexAction(): Response
    {
        $this->configureDatatable();

        return new Response($this->twig->render('@TestBundle/Default/index.html.twig'));
    }

    public function gridAction(): Response
    {
        return $this->configureDatatable()->execute();
    }

    public function editAction(int $id): Response
    {
        return new Response('test');
    }

    public function deleteAction(int $id): Response
    {
        return new Response('test');
    }

    private function configureDatatable(): Datatable
    {
        return $this->datatable
            ->setEntity(Product::class, 'p')
            ->setFields(['title' => 'p.name', 'description' => 'p.description', '_identifier_' => 'p.id'])
            ->setWhere('p.id > :id', ['id' => 0])
            ->setOrder('p.id', 'desc')
            ->setHasAction(true);
    }
}
