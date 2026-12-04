<?php

namespace Ali\DatatableBundle\Util\Factory\Query;

use Doctrine\ORM\Query\Expr\Join;

/**
 * @method mixed setGroupBy(string $group)
 * @method mixed andWhere(string $where)
 * @method mixed setParameter(string $key, mixed $value)
 * @method mixed setExperimentalQuerying(string $lowest_entity_field_id)
 */
interface QueryInterface
{

    /**
     * get total records
     * 
     * @return mixed
     * @param array<int|string, \Ali\DatatableBundle\Util\Factory\Filter\DatatableFilter> $filter_fields
     */
    function getTotalRecords(array $filter_fields=[]);

    /**
     * Add the sorting and ordering to the query
     *
     * @return mixed
     */
    function addSorting();

    /**
     * get sql query
     *
     * @return array{string|null, mixed}
     * @param array<int|string, \Ali\DatatableBundle\Util\Factory\Filter\DatatableFilter> $filter_fields
     */
    function getQuery(array $filter_fields=[]);

    /**
     * get data
     * 
     * @return array{array<int, array<int, mixed>>, array<int, mixed>}
     * @param array<int|string, \Ali\DatatableBundle\Util\Factory\Filter\DatatableFilter> $filter_fields
     */
    function getData(array $filter_fields=[]);

    /**
     * set entity
     * 
     * @param string $entity_name
     * @param string $entity_alias
     * 
     * @return $this
     */
    function setEntity($entity_name, $entity_alias);

    /**
     * set fields
     * 
     * @param array<int|string, \Ali\DatatableBundle\Util\Factory\Fields\DatatableField|string> $fields
     * 
     * @return $this
     */
    function setFields(array $fields);

    /**
     * get entity name
     * 
     * @return string
     */
    function getEntityName();

    /**
     * get entity alias
     * 
     * @return string
     */
    function getEntityAlias();

    /**
     * Get query parameters
     *
     * @return \Doctrine\Common\Collections\ArrayCollection<int, \Doctrine\ORM\Query\Parameter>
     */
    function getParameters();

    /**
     * Get joins
     *
     * @return array<int, array<int, string>>
     */
    function getJoins();

    /**
     * get fields
     * 
     * @return array<int|string, \Ali\DatatableBundle\Util\Factory\Fields\DatatableField|string>
     */
    function getFields();

    /**
     * get order field
     *
     * @return string|null
     */
    function getOrderField();

    /**
     * get order type
     * 
     * @return string
     */
    function getOrderType();

    /**
     * set order
     * 
     * @param string $order_field
     * @param string $order_type
     * 
     * @return $this
     */
    function setOrder($order_field, $order_type);

    /**
     * set fixed data
     * 
     * @param array<mixed>|null $data
     * 
     * @return $this
     */
    function setFixedData($data);

    /**
     * set query where
     * 
     * @param string $where
     * @param array<string, mixed> $params
     * 
     * @return $this
     */
    function setWhere($where, array $params = array());

    /**
     * set search
     *
     * @param bool $search
     *
     * @return $this
     */
    function setSearch($search);

    /**
     * add join
     * 
     * @example:
     *      ->setJoin( 
     *              'r.event', 
     *              'e', 
     *              \Doctrine\ORM\Query\Expr\Join::INNER_JOIN, 
     *              'e.name like %test%') 
     * 
     * @param string $join_field
     * @param string $alias
     * @param string $type
     * @param string $cond
     * 
     * @return $this
     */
    function addJoin($join_field, $alias, $type = Join::INNER_JOIN, $cond = '');

    /**
     * @param string $hint
     * @param mixed $value
     *
     * @return $this
     */
    function AddQueryHint($hint, $value);

    /**
     * @return void
     */
    function addForcedIndex(string $table_name, string $index_name);
}
