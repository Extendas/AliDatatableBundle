<?php

namespace Ali\DatatableBundle\Tests\DependencyInjection;

use Ali\DatatableBundle\DependencyInjection\AliDatatableExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class AliDatatableExtensionTest extends TestCase
{
    public function testLoadRegistersServicesAndConfig(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', true);

        (new AliDatatableExtension())->load([['all' => ['search' => true]]], $container);

        foreach (['datatable', 'datatable.twig.extension', 'datatable.twig.get_class.extension', 'datatable.listener'] as $id)
        {
            $this->assertTrue($container->hasDefinition($id), $id);
        }
        $this->assertSame(255, $container->getDefinition('datatable.listener')->getTag('kernel.event_listener')[0]['priority']);
        $this->assertSame(['search' => true, 'action' => true], $container->getParameter('ali_datatable')['all']);
    }
}
