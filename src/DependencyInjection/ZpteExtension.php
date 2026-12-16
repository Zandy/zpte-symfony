<?php

namespace Zpte\Symfony\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;
use Zpte\Symfony\Services\ZpteRenderer;

class ZpteExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        // 引擎选项键级透传：default_escape / validation / sandbox / sandbox_policy
        $engineConfig = array_intersect_key(
            $config,
            array_flip(array('default_escape', 'validation', 'sandbox', 'sandbox_policy'))
        );

        $container->setParameter('zpte.views_path', $config['views_path']);
        $container->setParameter('zpte.cache_path', $config['cache_path']);

        // 纯 PHP 注册（不依赖 XmlFileLoader——当前依赖组合下该类不存在）
        $container->register('zpte.renderer', ZpteRenderer::class)
            ->setPublic(true)
            ->setArguments(array('%zpte.views_path%', '%zpte.cache_path%', $engineConfig));

        // FQCN 别名：控制器按类型注入 ZpteRenderer
        $container->setAlias(ZpteRenderer::class, 'zpte.renderer')
            ->setPublic(false);
    }

    public function getAlias(): string
    {
        return 'zpte';
    }
}
