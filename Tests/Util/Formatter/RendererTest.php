<?php

namespace Ali\DatatableBundle\Tests\Util\Formatter;

use Ali\DatatableBundle\Tests\BaseTestCase;
use Ali\DatatableBundle\Util\Formatter\Renderer;

class RendererTest extends BaseTestCase
{
    public function testApplyToEscapesDefaultCells(): void
    {
        $renderer = new Renderer(static::getContainer()->get('twig'), [], ['title' => 'p.name', '_identifier_' => 'p.id']);
        $data = [['Laptop', 1]];

        $renderer->applyTo($data, [new \stdClass()]);

        $this->assertSame('Laptop', trim($data[0][0]));
        $this->assertSame('1', trim($data[0][1]));
    }
}
