<?php

namespace Ali\DatatableBundle\Tests;

use Ali\DatatableBundle\AliDatatableBundle;
use Ali\DatatableBundle\Tests\TestBundle\Controller\DefaultController;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Kernel;

class TestKernel extends Kernel implements CompilerPassInterface
{
    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new TwigBundle(), new DoctrineBundle(), new AliDatatableBundle()];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container)
        {
            $framework = [
                'secret'                => 'test',
                'test'                  => true,
                'router'                => ['resource' => __DIR__ . '/config/routes.php', 'utf8' => true],
                'form'                  => true,
                'csrf_protection'       => false,
                'session'               => [
                    'storage_factory_id' => 'session.storage.factory.mock_file',
                    'handler_id'         => null,
                    'cookie_secure'      => 'auto',
                    'cookie_samesite'    => 'lax',
                ],
                'translator'            => ['fallbacks' => ['en']],
                'http_method_override'  => false,
                'handle_all_throwables' => true,
                'php_errors'            => ['log' => true],
            ];
            if (Kernel::VERSION_ID >= 70300)
            {
                $framework['property_info'] = ['with_constructor_extractor' => true];
            }
            $container->loadFromExtension('framework', $framework);
            $container->loadFromExtension('doctrine', [
                'dbal' => ['driver' => 'pdo_sqlite', 'memory' => true],
                'orm'  => [
                    'controller_resolver' => ['auto_mapping' => false],
                    'mappings'            => [
                        'AliDatatableTest' => [
                            'is_bundle' => false,
                            'type'      => 'attribute',
                            'dir'       => __DIR__ . '/TestBundle/Entity',
                            'prefix'    => 'Ali\DatatableBundle\Tests\TestBundle\Entity',
                        ],
                    ],
                ],
            ]);
            $container->loadFromExtension('ali_datatable', ['all' => ['action' => true, 'search' => false]]);
            $container->loadFromExtension('twig', ['paths' => [__DIR__ . '/TestBundle/Resources/views' => 'TestBundle']]);
            $container->register(DefaultController::class)
                ->setArguments([new Reference('datatable'), new Reference('twig')])
                ->addTag('controller.service_arguments');
        });
    }

    public function process(ContainerBuilder $container): void
    {
        $container->getDefinition('datatable')->setPublic(true);
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__);
    }

    public function getCacheDir(): string
    {
        return $this->getTmpDir() . '/cache';
    }

    public function getLogDir(): string
    {
        return $this->getTmpDir() . '/log';
    }

    private function getTmpDir(): string
    {
        // one cache per checkout, so a copy of the bundle never runs another copy's container
        return sprintf('%s/ali_datatable_tests/%s/%s', sys_get_temp_dir(), md5(__DIR__), Kernel::VERSION);
    }
}
