<?php

namespace Ali\DatatableBundle\Util\Exceptions;


class InvalidFilterValueLabelException extends \Exception
{

    /**
     * InvalidFilterValueLabelException constructor.
     * @param mixed $label
     */
    public function __construct($label)
    {
        $message = sprintf('Invalid label for filter value, string expected but got type "%s" of class "%s"', gettype($label), get_debug_type($label));
        parent::__construct($message);
    }
}