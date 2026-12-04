<?php

namespace Ali\DatatableBundle\Tests;

use Ali\DatatableBundle\Tests\TestBundle\Entity\Category;
use Ali\DatatableBundle\Tests\TestBundle\Entity\Feature;
use Ali\DatatableBundle\Tests\TestBundle\Entity\Product;
use Ali\DatatableBundle\Util\Datatable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class BaseTestCase extends KernelTestCase
{
    protected EntityManagerInterface $em;

    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    protected function setUp(): void
    {
        $_GET = [];
        Datatable::clearInstances();
        self::bootKernel();
        $this->em = static::getContainer()->get('doctrine.orm.entity_manager');
        $this->createFixtures();
    }

    protected function tearDown(): void
    {
        $_GET = [];
        parent::tearDown();
    }

    /**
     * The datatable reads $_GET when it is built, so the query is set before fetching the service.
     */
    protected function createDatatable(array $query = []): Datatable
    {
        $_GET = $query;

        return static::getContainer()->get('datatable');
    }

    protected function decode(Datatable $datatable): array
    {
        return json_decode($datatable->execute()->getContent(), true);
    }

    private function createFixtures(): void
    {
        $schema_tool = new SchemaTool($this->em);
        $schema_tool->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $category = (new Category())->setName('CatA');
        $product = (new Product())->setName('Laptop')->setPrice('1000.00')->setDescription('New laptop')->setCategory($category);
        $this->em->persist($category);
        $this->em->persist($product);
        foreach (['CPU I7 Generation' => 1, 'SolidState drive' => 2, 'SLI graphic card' => 3] as $name => $day)
        {
            $this->em->persist((new Feature())->setName($name)->setProduct($product)->setCreatedAt(new \DateTime("2026-01-0{$day} 12:00:00")));
        }
        $this->em->flush();
        $this->em->clear();
    }
}
