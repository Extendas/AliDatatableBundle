<?php

namespace Ali\DatatableBundle\Util\Factory\Fields;

/**
 * The datatable field for entities, to be used in the Datatable->setFields method.
 *
 * Class EntityDatatableField
 * @package Ali\DatatableBundle\Util\Factory\Fields
 */
class EntityDatatableField extends DatatableField
{
    /**
     * @var string[]
     */
    protected $entity_fields;

    /**
     * @param string $field
     * @param string[] $entity_fields
     */
    public function __construct($field, array $entity_fields)
    {
        parent::__construct($field);
        $this->entity_fields = $entity_fields;
    }

    public function __toString()
    {
        return $this->field;
    }

    /**
     * @return string[]
     */
    public function getEntityFields()
    {
        return $this->entity_fields;
    }

    /**
     * @param string[] $entity_fields
     * @return EntityDatatableField
     */
    public function setEntityFields($entity_fields)
    {
        $this->entity_fields = $entity_fields;

        return $this;
    }
}