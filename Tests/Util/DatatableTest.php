<?php

namespace Ali\DatatableBundle\Tests\Util;

use Ali\DatatableBundle\Tests\BaseTestCase;
use Ali\DatatableBundle\Tests\TestBundle\Entity\Feature;
use Ali\DatatableBundle\Tests\TestBundle\Entity\Product;
use Ali\DatatableBundle\Util\Datatable;

class DatatableTest extends BaseTestCase
{
    public function testExecute(): void
    {
        $data = $this->decode($this->products($this->createDatatable(['sEcho' => '3'])));

        $this->assertSame(3, $data['sEcho']);
        $this->assertEquals(1, $data['iTotalRecords']);
        $this->assertEquals(1, $data['iTotalDisplayRecords']);
        $this->assertSame([['Laptop', 1]], $data['aaData']);
    }

    public function testJoins(): void
    {
        $datatable = $this->createDatatable()
            ->setEntity(Feature::class, 'f')
            ->setFields(['Category' => 'c.name', 'Product' => 'p.name', 'Feature' => 'f.name', '_identifier_' => 'f.id'])
            ->addJoin('f.product', 'p')
            ->addJoin('p.category', 'c');

        $data = $this->decode($datatable);

        $this->assertEquals(3, $data['iTotalRecords']);
        $this->assertContains(['CatA', 'Laptop', 'CPU I7 Generation', 1], $data['aaData']);
    }

    public function testSortFromQuery(): void
    {
        $data = $this->decode($this->features($this->createDatatable(['iSortCol_0' => '0', 'sSortDir_0' => 'desc'])));

        $this->assertSame(['SolidState drive', 'SLI graphic card', 'CPU I7 Generation'], array_column($data['aaData'], 0));
    }

    public function testSearchFromQuery(): void
    {
        $data = $this->decode($this->features($this->createDatatable(['sSearch_0' => 'drive']))->setSearch(true));

        $this->assertEquals(1, $data['iTotalRecords']);
        $this->assertSame(['SolidState drive'], array_column($data['aaData'], 0));
    }

    public function testPaginationFromQuery(): void
    {
        $query = ['iSortCol_0' => '0', 'sSortDir_0' => 'asc', 'iDisplayStart' => '1', 'iDisplayLength' => '1'];

        $data = $this->decode($this->features($this->createDatatable($query)));

        $this->assertEquals(3, $data['iTotalRecords']);
        $this->assertSame(['SLI graphic card'], array_column($data['aaData'], 0));
    }

    public function testFixedData(): void
    {
        $data = $this->decode($this->products($this->createDatatable())->setFixedData([['HTC m8', 2]]));

        $this->assertSame([['HTC m8', 2], ['Laptop', 1]], $data['aaData']);
    }

    public function testWhereAndGroupBy(): void
    {
        $data = $this->decode($this->products($this->createDatatable())->setWhere('p.id < 2')->setGroupBy('p.id'));

        $this->assertSame([['Laptop', 1]], $data['aaData']);
    }

    public function testRendererClosure(): void
    {
        $datatable = $this->products($this->createDatatable())->setRenderer(function (array &$row): void
        {
            $row[0] = '<b>' . $row[0] . '</b>';
        });

        $this->assertSame('<b>Laptop</b>', $this->decode($datatable)['aaData'][0][0]);
    }

    public function testTwigRenderers(): void
    {
        $datatable = $this->products($this->createDatatable());
        $datatable->setRenderers([
            1 => [
                'view'   => '@AliDatatable/Renderers/_actions.html.twig',
                'params' => [
                    'edit_route'            => 'alidatatable_test_edit',
                    'delete_route'          => 'alidatatable_test_delete',
                    'delete_form_prototype' => $datatable->getPrototype('delete_form'),
                ],
            ],
        ]);

        $cell = $this->decode($datatable)['aaData'][0][1];

        $this->assertStringContainsString('action="/delete/1"', $cell);
        $this->assertStringContainsString('href="/edit/1"', $cell);
        $this->assertStringContainsString('value="1"', $cell);
        $this->assertTrue($datatable->getHasRendererAction());
    }

    public function testAccessors(): void
    {
        $datatable = $this->products($this->createDatatable())->setOrder('p.id', 'asc')->setSearchFields([0]);
        $datatable->addField('description', 'p.description');

        $this->assertSame(Product::class, $datatable->getEntityName());
        $this->assertSame('p', $datatable->getEntityAlias());
        $this->assertSame('p.id', $datatable->getOrderField());
        $this->assertSame('asc', $datatable->getOrderType());
        $this->assertSame([0], $datatable->getSearchFields());
        $this->assertArrayHasKey('description', $datatable->getFields());
        $this->assertNull($datatable->getMultiple());
        $this->assertTrue($datatable->getHasAction());
    }

    public function testDeleteFormPrototype(): void
    {
        $prototype = (string)$this->createDatatable()->getPrototype('delete_form');

        $this->assertStringContainsString('type="hidden"', $prototype);
        $this->assertStringContainsString('value="@id"', $prototype);
    }

    public function testInstanceRegistry(): void
    {
        $datatable = $this->products($this->createDatatable())->setDatatableId('products');

        $this->assertSame($datatable, Datatable::getInstance('products'));
        $this->expectException(\Exception::class);
        $datatable->setDatatableId('products');
    }

    private function products(Datatable $datatable): Datatable
    {
        return $datatable->setEntity(Product::class, 'p')->setFields(['title' => 'p.name', '_identifier_' => 'p.id']);
    }

    private function features(Datatable $datatable): Datatable
    {
        return $datatable->setEntity(Feature::class, 'f')->setFields(['title' => 'f.name', '_identifier_' => 'f.id']);
    }
}
