<?php

namespace Ali\DatatableBundle\Tests\Util\Factory\Filter;

use Ali\DatatableBundle\Util\Exceptions\InvalidFilterValueLabelException;
use Ali\DatatableBundle\Util\Factory\Filter\DatatableFilter;
use Ali\DatatableBundle\Util\Factory\Filter\DatatableFilterValue;
use Ali\DatatableBundle\Util\Factory\Filter\MultiSelectFilter;
use PHPUnit\Framework\TestCase;

class DatatableFilterTest extends TestCase
{
    public function testBooleanFilter(): void
    {
        $filter = DatatableFilter::constructBooleanFilter('y', 'n', true);

        $this->assertSame([[1, 'y'], [0, 'n']], $this->pairs($filter));
        $this->assertSame(1, $filter->getDefaultValue());
        $this->assertSame(DatatableFilter::SEARCH_TYPE_EQUALS, $filter->getSearchType());
    }

    public function testEntityFilters(): void
    {
        $entity = new class
        {
            public function getId(): int
            {
                return 7;
            }

            public function __toString(): string
            {
                return 'seven';
            }
        };

        $this->assertSame([['seven', 'seven']], $this->pairs(DatatableFilter::constructEntityFilter([$entity])));
        $filter = DatatableFilter::constructEntityFilterV2('e.id', [$entity]);
        $this->assertSame([[7, 'seven']], $this->pairs($filter));
        $this->assertSame('e.id', $filter->getSearchField());
        $multi = new MultiSelectFilter('e.id', [$entity]);
        $this->assertSame([[7, 'seven']], $this->pairs($multi));
        $this->assertSame('e.id', $multi->getSearchField());
    }

    public function testObjectLabelIsRejected(): void
    {
        $this->expectException(InvalidFilterValueLabelException::class);
        $this->expectExceptionMessage('got type "object" of class "stdClass"');

        new DatatableFilterValue(1, new \stdClass());
    }

    public function testScalarLabelIsRejected(): void
    {
        $this->expectException(InvalidFilterValueLabelException::class);
        $this->expectExceptionMessage('got type "NULL" of class "null"');

        new DatatableFilterValue(1, null);
    }

    private function pairs(DatatableFilter $filter): array
    {
        return array_map(fn (DatatableFilterValue $v): array => [$v->getValue(), $v->getLabel()], $filter->getFilterValues());
    }
}
