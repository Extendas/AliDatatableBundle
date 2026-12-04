<?php

namespace Ali\DatatableBundle\Tests\Util;

use Ali\DatatableBundle\Tests\BaseTestCase;
use Ali\DatatableBundle\Tests\TestBundle\Entity\Feature;
use Ali\DatatableBundle\Tests\TestBundle\Entity\Product;
use Ali\DatatableBundle\Util\Datatable;
use Ali\DatatableBundle\Util\Factory\Fields\DQLDatatableField;
use Ali\DatatableBundle\Util\Factory\Fields\EntityDatatableField;
use Ali\DatatableBundle\Util\Factory\Filter\DatatableFilter;
use Ali\DatatableBundle\Util\Factory\Filter\DateTimeFilter;
use Ali\DatatableBundle\Util\Factory\Filter\MultiSelectFilter;

class SearchTest extends BaseTestCase
{
    public function testEqualsFilter(): void
    {
        $data = $this->search('SolidState drive', new DatatableFilter([]));

        $this->assertSame(['SolidState drive'], array_column($data['aaData'], 0));
    }

    public function testLikeFilter(): void
    {
        $data = $this->search('card', new DatatableFilter([], DatatableFilter::SEARCH_TYPE_LIKE));

        $this->assertSame(['SLI graphic card'], array_column($data['aaData'], 0));
    }

    public function testMultiSelectEnabledFilter(): void
    {
        $filter = new DatatableFilter([], DatatableFilter::SEARCH_TYPE_EQUALS, null, null, true);

        $data = $this->search('SolidState drive, SLI graphic card', $filter);

        $this->assertEquals(2, $data['iTotalRecords']);
    }

    public function testMultiSelectFilterWithOwnSearchField(): void
    {
        $data = $this->search('1,2', new MultiSelectFilter('f.id', []));

        $this->assertSame(['CPU I7 Generation', 'SolidState drive'], array_column($data['aaData'], 0));
    }

    public function testDateRange(): void
    {
        $datatable = $this->createDatatable(['sSearch_1' => '2026-01-02 - 2026-01-03'])
            ->setEntity(Feature::class, 'f')
            ->setFields(['title' => 'f.name', 'created' => 'f.created_at', '_identifier_' => 'f.id'])
            ->setFilterFields([1 => new DateTimeFilter()])
            ->setSearch(true);

        $this->assertSame(['SolidState drive', 'SLI graphic card'], array_column($this->decode($datatable)['aaData'], 0));
    }

    public function testRequiredDateFilterWithMinutesUsesDefaults(): void
    {
        $filter = new DateTimeFilter(true, true, new \DateTime('2026-01-01 00:00:00'), new \DateTime('2026-01-01 12:00:00'), false, false);
        $datatable = $this->createDatatable()
            ->setEntity(Feature::class, 'f')
            ->setFields(['title' => 'f.name', 'created' => 'f.created_at', '_identifier_' => 'f.id'])
            ->setFilterFields([1 => $filter])
            ->setSearch(true);

        $this->assertSame(['CPU I7 Generation'], array_column($this->decode($datatable)['aaData'], 0));
    }

    public function testEntityFieldSearchesEveryEntityField(): void
    {
        foreach ([['name'], ['name', 'description']] as $entity_fields)
        {
            self::ensureKernelShutdown();
            $this->setUp();
            $datatable = $this->createDatatable(['sSearch_0' => 'Lap'])
                ->setEntity(Feature::class, 'f')
                ->setFields(['product' => new EntityDatatableField('f.product', $entity_fields), '_identifier_' => 'f.id'])
                ->setSearch(true);

            $this->assertEquals(3, $this->decode($datatable)['iTotalRecords']);
        }
    }

    public function testDqlField(): void
    {
        $datatable = $this->createDatatable(['iSortCol_0' => '0', 'sSortDir_0' => 'asc'])
            ->setEntity(Feature::class, 'f')
            ->setFields(['title' => new DQLDatatableField("CONCAT(f.name, '!')", 'shout'), '_identifier_' => 'f.id']);

        $data = $this->decode($datatable);

        $this->assertSame(['CPU I7 Generation!', 1], $data['aaData'][0]);
    }

    public function testHavingSearch(): void
    {
        $datatable = $this->createDatatable(['sSearch_1' => '3'])
            ->setEntity(Feature::class, 'f')
            ->addJoin('f.product', 'p')
            ->setFields(['product' => 'p.name', 'total' => new DQLDatatableField('COUNT(f.id)', 'total', true), '_identifier_' => 'p.id'])
            ->setGroupBy('p.id')
            ->setFilterFields([1 => new DatatableFilter([], DatatableFilter::SEARCH_TYPE_LIKE)])
            ->setSearch(true);

        $data = $this->decode($datatable);

        $this->assertSame(1, $data['iTotalRecords']);
        $this->assertSame([['Laptop', 3, 1]], $data['aaData']);
    }

    public function testMultipleAddsCheckboxColumn(): void
    {
        $datatable = $this->createDatatable()
            ->setEntity(Product::class, 'p')
            ->setFields(['title' => 'p.name', '_identifier_' => 'p.id'])
            ->setMultiple(['delete' => ['title' => 'Delete', 'route' => 'alidatatable_test_delete']]);

        $this->assertSame("<input type='checkbox' name='dataTables[actions][]' value='1' />", $this->decode($datatable)['aaData'][0][0]);
    }

    private function search(string $value, DatatableFilter $filter): array
    {
        $datatable = $this->createDatatable(['sSearch_0' => $value])
            ->setEntity(Feature::class, 'f')
            ->setFields(['title' => 'f.name', '_identifier_' => 'f.id'])
            ->setFilterFields([0 => $filter])
            ->setSearch(true);

        return $this->decode($datatable);
    }
}
