<?php

namespace Ali\DatatableBundle\Tests\TestBundle\Tests\Controller;

use Ali\DatatableBundle\Tests\BaseTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class DefaultControllerTest extends BaseTestCase
{
    public function testIndex(): void
    {
        $response = $this->request('/');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('ali-dta_', $response->getContent());
        $this->assertStringContainsString('<script id="alidatatable-scripts"', $response->getContent());
        $this->assertStringContainsString('sAjaxSource', $response->getContent());
    }

    public function testGrid(): void
    {
        $response = $this->request('/grid', ['sEcho' => '1']);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([['Laptop', 'New laptop', 1]], json_decode($response->getContent(), true)['aaData']);
    }

    private function request(string $uri, array $query = []): Response
    {
        // the datatable reads the query from $_GET
        $_GET = $query;

        return self::$kernel->handle(Request::create($uri, 'GET', $query));
    }
}
