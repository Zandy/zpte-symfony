<?php

namespace Zpte\Symfony\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\XmlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

class ZpteExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new XmlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.xml');

        $container->setParameter('zpte.views_path', $config['views_path']);
        $container->setParameter('zpte.cache_path', $config['cache_path']);
        $container->getDefinition('zpte.renderer')
            ->setArgument(0, $config['views_path'])
            ->setArgument(1, $config['cache_path'])
            ->setArgument(2, array_intersect_key($config, array_flip(array('default_escape', 'validation', 'sandbox', 'sandbox_policy'))));
    }

    public function getAlias(): string
    {
        return 'zpte';
    }
}
