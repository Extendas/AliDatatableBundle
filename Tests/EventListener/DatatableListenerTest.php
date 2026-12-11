<?php

namespace Ali\DatatableBundle\Tests\EventListener;

use Ali\DatatableBundle\EventListener\DatatableListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class DatatableListenerTest extends TestCase
{
    public function testInjectsCollectedScripts(): void
    {
        $request = Request::create('/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $request->getSession()->set('datatable', ['a' => "first();    \n\n  more();", 'b' => 'second();']);
        $response = new Response('<html><body><p>x</p></body></html>');

        (new DatatableListener())->onKernelResponse(
            new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response)
        );

        $this->assertMatchesRegularExpression('#<script id="alidatatable-scripts"[^>]*>first\(\); more\(\);\nsecond\(\);</script></body>#', $response->getContent());
        $this->assertSame([], $request->getSession()->get('datatable'));
    }
}
