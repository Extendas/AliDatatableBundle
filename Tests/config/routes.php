<?php

namespace Symfony\Component\Routing\Loader\Configurator;

use Ali\DatatableBundle\Tests\TestBundle\Controller\DefaultController;

return static function (RoutingConfigurator $routes): void
{
    $routes->add('alidatatable_test_homepage', '/')->controller([DefaultController::class, 'indexAction']);
    $routes->add('alidatatable_test_grid', '/grid')->controller([DefaultController::class, 'gridAction']);
    $routes->add('alidatatable_test_edit', '/edit/{id}')->controller([DefaultController::class, 'editAction']);
    $routes->add('alidatatable_test_delete', '/delete/{id}')->controller([DefaultController::class, 'deleteAction']);
};
