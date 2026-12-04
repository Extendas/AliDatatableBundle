<?php

namespace Ali\DatatableBundle\Util;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormRendererInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\EntityManager;
use Ali\DatatableBundle\Util\Factory\Query\QueryInterface;
use Ali\DatatableBundle\Util\Factory\Query\DoctrineBuilder;
use Ali\DatatableBundle\Util\Formatter\Renderer;
use Ali\DatatableBundle\Util\Factory\Prototype\PrototypeBuilder;
use Twig\Environment;

class Datatable
{

    /**
     * @var array<int, array<int, mixed>>|null
     */
    protected $_fixed_data = NULL;

    /**
     * @var array{all?: array{action: bool, search: bool}, js: array<mixed>}
     */
    protected $_config;

    /** @var boolean */
    protected $_has_action;

    /** @var boolean */
    protected $_has_renderer_action = false;

    /**
     * @var array<mixed>|null
     */
    protected $_multiple;

    /** @var \Ali\DatatableBundle\Util\Factory\Query\QueryInterface */
    protected $_queryBuilder;

    /** @var \Symfony\Component\HttpFoundation\Request */
    protected $_request;

    /**
     * @var \Closure|null
     */
    protected $_renderer = NULL;

    /**
     * @var array<int, array{view: string, params?: array<string, mixed>}>|null
     */
    protected $_renderers = NULL;

    /**
     * @var Renderer|null
     */
    protected $_renderer_obj = null;

    /** @var boolean */
    protected $_search;

    /**
     * @var array<int>
     */
    protected $_search_fields = array();

    /**
     * @var array<int|string, \Ali\DatatableBundle\Util\Factory\Filter\DatatableFilter>
     */
    protected $_filter_fields = array();

    /**
     * @var array<string, Datatable>
     */
    protected static $_instances = array();

    /**
     * @var Datatable|null
     */
    protected static $_current_instance = NULL;

    private FormFactoryInterface $form_factory;
    private Environment $twig;
    private FormRendererInterface $form_renderer;
    private EntityManagerInterface $entity_manager;

    public function __construct(ParameterBagInterface $parameter_bag, FormFactoryInterface $form_factory, FormRendererInterface $form_renderer, Environment $twig, EntityManagerInterface $entity_manager)
    {
        $this->form_factory         = $form_factory;
        $this->form_renderer        = $form_renderer;
        $this->entity_manager       = $entity_manager;
        $this->twig                 = $twig;
        /** @var array{all?: array{action: bool, search: bool}, js: array<mixed>} $config */
        $config                     = $parameter_bag->get('ali_datatable');
        $this->_config              = $config;
        $this->_request             = Request::createFromGlobals();
        self::$_current_instance    = $this;
        $this->_applyDefaults();
    }

    /**
     * apply default value from datatable config
     *
     * @return void
     */
    protected function _applyDefaults()
    {
        if (isset($this->_config['all']))
        {
            $this->_has_action = $this->_config['all']['action'];
            $this->_search     = $this->_config['all']['search'];
        }
    }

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
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function addJoin($join_field, $alias, $type = Join::INNER_JOIN, $cond = '')
    {
        $this->_queryBuilder->addJoin($join_field, $alias, $type, $cond);
        return $this;
    }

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
     * @param string|null $force_index
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     * @param class-string|null $force_index_class
     */
    public function addJoinWithForcedIndex($join_field, $alias, $type = Join::INNER_JOIN, $cond = '', ?string $force_index = null, ?string $force_index_class = null)
    {
        $this->addJoin($join_field, $alias, $type, $cond);
        if ($force_index !== null)
        {
            /** @var class-string $force_index_class */
            $table_name = $this->entity_manager->getClassMetadata($force_index_class)->getTableName();
            $this->getQueryBuilder()->addForcedIndex($table_name, $force_index);
        }
        return $this;
    }

    /**
     * execute
     *
     * @return JsonResponse
     */
    public function execute()
    {
        $request       = $this->_request;
        $total_count = $this->_queryBuilder->getTotalRecords($this->getFilterFields());
        [$data, $objects] = $this->_queryBuilder->getData($this->getFilterFields());

        $id_index      = array_search('_identifier_', array_keys($this->getFields()));
        $ids           = array();
        foreach ($data as $key => $row)
        {
            /** @var int|string $row_id */
            $row_id    = $row[$id_index];
            $ids[$key] = $row_id;
        }
        if (!is_null($this->_fixed_data))
        {
            $this->_fixed_data = array_reverse($this->_fixed_data);
            foreach ($this->_fixed_data as $item)
            {
                array_unshift($data, $item);
            }
        }
        if (!is_null($this->_renderer))
        {
            array_walk($data, $this->_renderer);
        }
        if (!is_null($this->_renderer_obj))
        {
            $this->_renderer_obj->applyTo($data, $objects);
        }
        if (!empty($this->_multiple))
        {
            array_walk($data, function($val, $key) use(&$data, $ids) {
                array_unshift($val, "<input type='checkbox' name='dataTables[actions][]' value='{$ids[$key]}' />");
                $data[$key] = $val;
            });
        }
        $output = array(
            "sEcho"                => intval($request->query->get('sEcho')),
            "iTotalRecords"        => $total_count,
            "iTotalDisplayRecords" => $total_count,
            "aaData"               => $data
        );
        return new JsonResponse($output);
    }

    /**
     * get datatable instance by id
     *  return current instance if null
     *
     * @param string $id
     *
     * @return \Ali\DatatableBundle\Util\Datatable .
     */
    public static function getInstance($id)
    {
        $instance = NULL;
        if (array_key_exists($id, self::$_instances))
        {
            $instance = self::$_instances[$id];
        }
        else
        {
            $instance = self::$_current_instance;
        }

        if (is_null($instance))
        {
            throw new \Exception('No instance found for datatable, you should set a datatable id in your
            action with "setDatatableId" using the id from your view ');
        }

        return $instance;
    }

    /**
     * get entity name
     *
     * @return string
     */
    public function getEntityName()
    {
        return $this->_queryBuilder->getEntityName();
    }

    /**
     * get entity alias
     *
     * @return string
     */
    public function getEntityAlias()
    {
        return $this->_queryBuilder->getEntityAlias();
    }

    /**
     * get fields
     *
     * @return array<int|string, \Ali\DatatableBundle\Util\Factory\Fields\DatatableField|string>
     */
    public function getFields()
    {
        return $this->_queryBuilder->getFields();
    }

    /**
     * @return void
     */
    public static function clearInstances()
    {
        static::$_instances = array();
    }

    /**
     * get has_action
     *
     * @return boolean
     */
    public function getHasAction()
    {
        return $this->_has_action;
    }

    /**
     * retrun true if the actions column is overridden by twig renderer
     *
     * @return boolean
     */
    public function getHasRendererAction()
    {
        return $this->_has_renderer_action;
    }

    /**
     * get order field
     *
     * @return string|null
     */
    public function getOrderField()
    {
        return $this->_queryBuilder->getOrderField();
    }

    /**
     * get order type
     *
     * @return string
     */
    public function getOrderType()
    {
        return $this->_queryBuilder->getOrderType();
    }

    /**
     * create raw prototype
     *
     * @param string $type
     *
     * @return PrototypeBuilder
     */
    public function getPrototype($type)
    {
        return new PrototypeBuilder($this->form_factory, $this->form_renderer, $type);
    }

    /**
     * get query builder
     *
     * @return QueryInterface
     */
    public function getQueryBuilder()
    {
        return $this->_queryBuilder;
    }

    /**
     * get search
     *
     * @return boolean
     */
    public function getSearch()
    {
        return $this->_search;
    }

    /**
     * set entity
     *
     * @param class-string $entity_name
     * @param string $entity_alias
     * @param string|null $forced_index
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setEntity($entity_name, $entity_alias, $forced_index = null)
    {
        $this->_queryBuilder->setEntity($entity_name, $entity_alias);
        if ($forced_index !== null)
        {
            $table_name = $this->entity_manager->getClassMetadata($entity_name)->getTableName();
            $this->getQueryBuilder()->addForcedIndex($table_name, $forced_index);
        }
        return $this;
    }

    public function setEntityManager(EntityManagerInterface $em): Datatable
    {
        $this->_queryBuilder = new DoctrineBuilder($em);
        return $this;
    }

    /**
     * @param array<int|string, \Ali\DatatableBundle\Util\Factory\Fields\DatatableField|string> $fields
     */
    public function setFields(array $fields): Datatable
    {
        $this->_queryBuilder->setFields($fields);
        return $this;
    }

    /**
     * Add a field
     *
     * @param int|string $key
     * @param \Ali\DatatableBundle\Util\Factory\Fields\DatatableField|string $value
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function addField($key, $value)
    {
        $fields       = $this->_queryBuilder->getFields() ? $this->_queryBuilder->getFields() : array();
        $fields[$key] = $value;
        $this->setFields($fields);
        return $this;
    }

    /**
     * Add an array of fields
     *
     * @param array<int|string, \Ali\DatatableBundle\Util\Factory\Fields\DatatableField|string> $fields
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function addFields(array $fields)
    {
        $oldFields = $this->_queryBuilder->getFields() ? $this->_queryBuilder->getFields() : array();
        $newFields = array_merge($oldFields, $fields);
        $this->setFields($newFields);
        return $this;
    }

    /**
     * set has action
     *
     * @param boolean $has_action
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setHasAction($has_action)
    {
        $this->_has_action = $has_action;
        return $this;
    }

    /**
     * set order
     *
     * @param string $order_field
     * @param string $order_type
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setOrder($order_field, $order_type)
    {
        $this->_queryBuilder->setOrder($order_field, $order_type);
        return $this;
    }

    /**
     * set fixed data
     *
     * @param array<int, array<int, mixed>>|null $data
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setFixedData($data)
    {
        $this->_fixed_data = $data;
        return $this;
    }

    /**
     * set query builder
     *
     * @param QueryInterface $queryBuilder
     * @return void
     */
    public function setQueryBuilder(QueryInterface $queryBuilder)
    {
        $this->_queryBuilder = $queryBuilder;
    }

    /**
     * set a php closure as renderer
     *
     * @example:
     *
     *  $controller_instance = $this;
     *  $datatable = $this->get('datatable')
     *       ->setEntity("AliBaseBundle:Entity", "e")
     *       ->setFields($fields)
     *       ->setOrder("e.created", "desc")
     *       ->setRenderer(
     *               function(&$data) use ($controller_instance)
     *               {
     *                   foreach ($data as $key => $value)
     *                   {
     *                       if ($key == 1)
     *                       {
     *                           $data[$key] = $controller_instance
     *                               ->get('templating')
     *                               ->render('AliBaseBundle:Entity:_decorator.html.twig',
     *                                       array(
     *                                           'data' => $value
     *                                       )
     *                               );
     *                       }
     *                   }
     *               }
     *         )
     *       ->setHasAction(true);
     *
     * @param \Closure $renderer
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setRenderer(\Closure $renderer)
    {
        $this->_renderer = $renderer;
        return $this;
    }

    /**
     * set renderers as twig views
     *
     * @example: To override the actions column
     *
     *      ->setFields(
     *          array(
     *             "field label 1" => 'x.field1',
     *             "field label 2" => 'x.field2',
     *             "_identifier_"  => 'x.id'
     *          )
     *      )
     *      ->setRenderers(
     *          array(
     *             2 => array(
     *               'view' => 'AliDatatableBundle:Renderers:_actions.html.twig',
     *               'params' => array(
     *                  'edit_route'    => 'matche_edit',
     *                  'delete_route'  => 'matche_delete',
     *                  'delete_form_prototype'   => $datatable->getPrototype('delete_form')
     *               ),
     *             ),
     *          )
     *       )
     *
     * @param array<int, array{view: string, params?: array<string, mixed>}> $renderers
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setRenderers(array $renderers)
    {
        $this->_renderers = $renderers;
        if (!empty($this->_renderers))
        {
            $this->_renderer_obj = new Renderer($this->twig, $this->_renderers, $this->getFields());
        }
        $actions_index = array_search('_identifier_', array_keys($this->getFields()));
        if ($actions_index != FALSE && isset($renderers[$actions_index]))
        {
            $this->_has_renderer_action = true;
        }
        return $this;
    }

    /**
     * set query where
     *
     * @param string $where
     * @param array<string, mixed> $params
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setWhere($where, array $params = array())
    {
        $this->_queryBuilder->setWhere($where, $params);
        return $this;
    }

    /**
     * set query group
     *
     * @param string $groupby
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setGroupBy($groupby)
    {
        $this->_queryBuilder->setGroupBy($groupby);
        return $this;
    }

    /**
     * set search
     *
     * @param bool $search
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setSearch($search)
    {
        $this->_search = $search;
        $this->_queryBuilder->setSearch($search);
        return $this;
    }

    /**
     * set datatable identifier
     *
     * @param string $id
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setDatatableId($id)
    {
        if (!array_key_exists($id, self::$_instances))
        {
            self::$_instances[$id] = $this;
        }
        else
        {
            throw new \Exception('Identifer already exists');
        }
        return $this;
    }

    /**
     * get multiple
     *
     * @return array<mixed>|null
     */
    public function getMultiple()
    {
        return $this->_multiple;
    }

    /**
     * set multiple
     *
     * @example
     *
     *  ->setMultiple('delete' => array ('title' => "Delete", 'route' => 'route_to_delete' ));
     *
     * @param array<mixed> $multiple
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setMultiple(array $multiple)
    {
        $this->_multiple = $multiple;
        return $this;
    }

    /**
     * get global configuration ( read it from config.yml under ali_datatable)
     *
     * @return array{all?: array{action: bool, search: bool}, js: array<mixed>}
     */
    public function getConfiguration()
    {
        return $this->_config;
    }

    /**
     * get search field
     *
     * @return array<int>
     */
    public function getSearchFields()
    {
        return $this->_search_fields;
    }

    /**
     * set search fields
     *
     * @example
     *
     *      ->setSearchFields(array(0,2,5))
     *
     * @param array<int> $search_fields
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setSearchFields(array $search_fields)
    {
        $this->_search_fields = $search_fields;
        return $this;
    }

    /**
     * add query where
     *
     * @param string $where
     *
     * @return Datatable
     */
    public function andWhere($where)
    {
        $this->_queryBuilder->andWhere($where);
        return $this;
    }

    /**
     * add query parameter
     *
     * @param string $key
     * @param mixed $value
     *
     * @return Datatable
     */
    public function setParameter($key, $value)
    {
        $this->_queryBuilder->setParameter($key, $value);
        return $this;
    }

    /**
     * get filter field
     *
     * @return array<int|string, \Ali\DatatableBundle\Util\Factory\Filter\DatatableFilter>
     */
    public function getFilterFields()
    {
        return $this->_filter_fields;
    }

    /**
     * set filter fields
     *
     * @example
     *
     *      ->setFilterFields(array(
     *                3 => new DatatableFilter(array(
     *                    new DatatableFilterValue(0, $translator->trans('option.no')),
     *                   new DatatableFilterValue(1, $translator->trans('option.yes'))
     *                ))
     *                4 => new DatatableFilter(array(
     *                    new DatatableFilterValue(0, $translator->trans('option.no')),
     *                    new DatatableFilterValue(1, $translator->trans('option.yes'))
     *                ))
     *
     * @param array<int|string, \Ali\DatatableBundle\Util\Factory\Filter\DatatableFilter> $filter_fields
     *
     * @return \Ali\DatatableBundle\Util\Datatable
     */
    public function setFilterFields(array $filter_fields)
    {
        $this->_filter_fields = $filter_fields;
        return $this;
    }

    /**
     * @param string $hint
     * @param mixed $value
     * @return Datatable
     */
    public function AddQueryHint($hint, $value)
    {
        $this->_queryBuilder->addQueryHint($hint, $value);
        return $this;
    }

    /**
     * @param string $lowest_entity_field_id
     * @return void
     */
    public function setExperimentQuerying($lowest_entity_field_id)
    {
        $this->_queryBuilder->setExperimentalQuerying($lowest_entity_field_id);
    }
}
