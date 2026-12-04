<?php

namespace Ali\DatatableBundle\Tests\Twig;

use Ali\DatatableBundle\Tests\BaseTestCase;
use Ali\DatatableBundle\Twig\Extension\AliDatatableExtension;
use Ali\DatatableBundle\Twig\Extension\TwigGetClassNameExtension;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\IdentityTranslator;

class TwigExtensionsTest extends BaseTestCase
{
    public function testTranslationFallsBackToEnglishFile(): void
    {
        $container = static::getContainer();
        $extension = new AliDatatableExtension($container->get('form.factory'), $container->get('twig'), new RequestStack(), new IdentityTranslator(), self::$kernel);

        $this->assertSame('Actions', $extension->dtatransFilter('ali.common.action'));
    }

    public function testClassNameFilter(): void
    {
        $this->assertSame(\stdClass::class, (new TwigGetClassNameExtension())->getClassNameFilter(new \stdClass()));
    }

    public function testEntityRenderer(): void
    {
        $entity = new class
        {
            public int $id = 4;

            public function __toString(): string
            {
                return 'Four';
            }
        };
        $twig = static::getContainer()->get('twig');

        $this->assertSame('Four', $twig->render('@AliDatatable/Renderers/_entity.html.twig', ['entity' => $entity]));
        $this->assertSame(
            '<a data-id="4" data-title="Four" data-url="/edit/4" href="/edit/4">Four</a>',
            $twig->render('@AliDatatable/Renderers/_entity.html.twig', ['entity' => $entity, 'path_name' => 'alidatatable_test_edit'])
        );
    }
}
