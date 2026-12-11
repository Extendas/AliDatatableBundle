<?php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Ali\DatatableBundle\EventListener\DatatableListener;
use Ali\DatatableBundle\Twig\Extension\AliDatatableExtension;
use Ali\DatatableBundle\Twig\Extension\TwigGetClassNameExtension;
use Ali\DatatableBundle\Util\Datatable;

return static function (ContainerConfigurator $container): void
{
    $container->parameters()->set('datatable.class', Datatable::class);

    $services = $container->services();

    $services->set('datatable', '%datatable.class%')
        ->args([
            service('parameter_bag'),
            service('form.factory'),
            service('twig.form.renderer'),
            service('twig'),
            service('doctrine.orm.entity_manager'),
        ])
        ->call('setEntityManager', [service('doctrine.orm.entity_manager')]);

    $services->set('datatable.twig.extension', AliDatatableExtension::class)
        ->args([
            service('form.factory'),
            service('twig'),
            service('request_stack'),
            service('translator.default'),
            service('kernel'),
        ])
        ->tag('twig.extension');

    $services->set('datatable.twig.get_class.extension', TwigGetClassNameExtension::class)
        ->tag('twig.extension');

    $services->set('datatable.listener', DatatableListener::class)
        ->args([service('twig')])
        ->tag('kernel.event_listener', ['event' => 'kernel.response', 'method' => 'onKernelResponse', 'priority' => 255]);
};
