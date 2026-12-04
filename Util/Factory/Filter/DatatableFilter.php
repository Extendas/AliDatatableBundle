<?php

namespace Ali\DatatableBundle\Util\Factory\Filter;

/**
 * Class DatatableFilter
 *
 * @author Maarten Sprakel <maarten@extendas.com>
 */
class DatatableFilter
{
    const SEARCH_TYPE_LIKE = 'like';
    const SEARCH_TYPE_EQUALS = 'equals';

    /** @var string|null defaults to the field of the column this filter is placed on */
    protected $search_field = null;
    /**
     * @var bool
     */
    protected $multi_select_enabled = false;

    /** @var DatatableFilterValue[] */
    protected $filter_values = [];
    /**
     * @var string
     */
    protected $search_type;
    /**
     * @var mixed
     */
    protected $default_value;

    /**
     * DatatableFilter constructor.
     * @param DatatableFilterValue[] $filter_values
     * @param string $search_type
     * @param mixed $default_value
     * @param string|null $search_field
     * @param bool $multi_select_enabled
     */
    public function __construct(array $filter_values, $search_type = self::SEARCH_TYPE_EQUALS, $default_value = null, $search_field = null, $multi_select_enabled = false)
    {
        $this->filter_values = $filter_values;
        $this->search_type = $search_type;
        $this->default_value = $default_value;
        $this->search_field = $search_field;
        $this->multi_select_enabled = $multi_select_enabled;
    }

    /**
     * adds a datatable filter value
     *
     * @param DatatableFilterValue $filter_value
     * @return $this
     */
    public function addFilterValue(DatatableFilterValue $filter_value)
    {
        $this->filter_values[] = $filter_value;
        return $this;
    }
    /**
     * sets the datatable filter values
     *
     * @param DatatableFilterValue[] $filter_values
     * @return $this
     */
    public function setFilterValues(array $filter_values)
    {
        $this->filter_values = $filter_values;
        return $this;
    }

    /**
     * @param string $search_type
     * @return void
     */
    public function setSearchType($search_type)
    {
        $this->search_type = $search_type;
    }

    /**
     * @return string
     */
    public function getSearchType()
    {
        return $this->search_type;
    }

    /**
     * @return DatatableFilterValue[]|array
     */
    public function getFilterValues()
    {
        return $this->filter_values;
    }

    /**
     * @return mixed|null
     */
    public function getDefaultValue()
    {
        return $this->default_value;
    }

    /**
     * @param mixed|null $default_value
     * @return DatatableFilter
     */
    public function setDefaultValue($default_value)
    {
        $this->default_value = $default_value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getSearchField()
    {
        return $this->search_field;
    }

    /**
     * @param string|null $search_field
     * @return void
     */
    public function setSearchField($search_field)
    {
        $this->search_field = $search_field;
    }

    /**
     * @return bool
     */
    public function getMultiSelectEnabled()
    {
        return $this->multi_select_enabled;
    }

    /**
     * @param bool $multi_select_enabled
     * @return void
     */
    public function setMultiSelectEnabled($multi_select_enabled)
    {
        $this->multi_select_enabled = $multi_select_enabled;
    }

    /**
     * Static helper to easily create boolean filter
     *
     * @param string $yes_label
     * @param string $no_label
     * @param bool|null $default_value
     * @return DatatableFilter
     */
    public static function constructBooleanFilter($yes_label = 'yes', $no_label = 'no', $default_value = null)
    {
        return new self([
                new DatatableFilterValue(1, $yes_label),
                new DatatableFilterValue(0, $no_label)
            ],
            self::SEARCH_TYPE_EQUALS,
            ($default_value !== null ? (int)$default_value : null)
        );
    }

    /**
     * Static helper to create filter for array of entities
     *
     * @param array<mixed> $entities
     * @param string $getter
     * @return DatatableFilter
     */
    public static function constructEntityFilter(array $entities, $getter = '__toString')
    {
        $filters = [];
        /** @var object $entity */
        foreach ($entities as $entity)
        {
            $value = $entity->$getter();
            $filters[] = new DatatableFilterValue($value, $value);
        }
        return new self($filters);
    }

    /**
     * Static helper to create filter for array of entities
     *
     * @param array<mixed> $entities
     * @param string $label_getter
     *
     * @return DatatableFilter
     * @param string|null $search_field
     * @param string $value_getter
     * @param bool $multi_select_enabled
     */
    public static function constructEntityFilterV2($search_field, array $entities, $label_getter = '__toString', $value_getter = 'getId', $multi_select_enabled = false)
    {
        $filters = [];
        /** @var object $entity */
        foreach ($entities as $entity)
        {
            $label = $entity->$label_getter();
            $value = $entity->$value_getter();
            $filters[] = new DatatableFilterValue($value, $label);
        }
        return new self($filters, self::SEARCH_TYPE_EQUALS, null, $search_field, $multi_select_enabled);
    }
}
