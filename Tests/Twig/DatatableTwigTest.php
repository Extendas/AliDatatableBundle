<?php

namespace Ali\DatatableBundle\Tests\Twig;

use Ali\DatatableBundle\Tests\BaseTestCase;
use Ali\DatatableBundle\Tests\TestBundle\Entity\Product;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

class DatatableTwigTest extends BaseTestCase
{
    public function testDatatableFunctionRendersTable(): void
    {
        $this->createDatatable()
            ->setEntity(Product::class, 'p')
            ->setFields(['title' => 'p.name', '_identifier_' => 'p.id'])
            ->setDatatableId('products');
        $request = Request::create('/grid');
        $request->attributes->add(['_route' => 'alidatatable_test_grid', '_route_params' => []]);
        $request->setSession(new Session(new MockArraySessionStorage()));
        static::getContainer()->get('request_stack')->push($request);

        $html = static::getContainer()->get('twig')->createTemplate('{{ datatable({id: "products", js: {}, edit_route: "alidatatable_test_edit", delete_route: "alidatatable_test_delete"}) }}')->render();

        $this->assertStringContainsString('id="products"', $html);
        $this->assertStringContainsString('<th>title</th>', $html);
        $this->assertStringContainsString('<th>Actions</th>', $html);
        $this->assertArrayHasKey('products', $request->getSession()->get('datatable'));
    }
}
