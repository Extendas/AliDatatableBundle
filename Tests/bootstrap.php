<?php

$loader = require __DIR__ . '/../vendor/autoload.php';
// The package root is the Ali\DatatableBundle namespace itself
$loader->addPsr4('Ali\\DatatableBundle\\', dirname(__DIR__));
