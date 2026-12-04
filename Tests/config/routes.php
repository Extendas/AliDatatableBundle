<?php

namespace Symfony\Component\Routing\Loader\Configurator;

return static function (RoutingConfigurator $routes): void
{
    $routes->add('alidatatable_test_grid', '/grid');
    $routes->add('alidatatable_test_edit', '/edit/{id}');
    $routes->add('alidatatable_test_delete', '/delete/{id}');
};
