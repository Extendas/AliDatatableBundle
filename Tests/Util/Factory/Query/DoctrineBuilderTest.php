<?php

namespace Ali\DatatableBundle\Tests\Util\Factory\Query;

use Ali\DatatableBundle\Tests\BaseTestCase;
use Ali\DatatableBundle\Tests\TestBundle\Entity\Product;
use Ali\DatatableBundle\Util\Factory\Query\DoctrineBuilder;

class DoctrineBuilderTest extends BaseTestCase
{
    public function testTotalRecordsAndData(): void
    {
        $builder = $this->createBuilder();

        $this->assertEquals(1, $builder->getTotalRecords());
        [$data, $objects] = $builder->getData();
        $this->assertSame([['Laptop', 1]], $data);
        $this->assertInstanceOf(Product::class, $objects[0]);
    }

    public function testJoinsAreRegistered(): void
    {
        $builder = $this->createBuilder()->addJoin('p.category', 'c');

        $this->assertSame([['p.category', 'c', 'INNER', '']], $builder->getJoins());
    }

    public function testQueryContainsRequestedOrder(): void
    {
        $_GET = ['iSortCol_0' => '0', 'sSortDir_0' => 'desc'];

        [$dql] = $this->createBuilder()->getQuery();

        $this->assertStringContainsStringIgnoringCase('ORDER BY p.name desc', $dql);
    }

    private function createBuilder(): DoctrineBuilder
    {
        $builder = new DoctrineBuilder($this->em);
        $builder->setFields(['title' => 'p.name', '_identifier_' => 'p.id']);
        $builder->setEntity(Product::class, 'p');

        return $builder;
    }
}
