<?php

namespace Zpte\Symfony;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use Zpte\Symfony\DependencyInjection\ZpteExtension;

/**
 * Symfony Bundle：注册 zpte.renderer 服务（config/packages/zpte.yaml 接配置）
 *
 * 配置（config/packages/zpte.yaml）：
 *   zpte:
 *     views_path: '%kernel.project_dir%/templates'
 *     cache_path:  '%kernel.cache_dir%/zpte'
 *     default_escape: 'html'
 *     validation: true
 *     sandbox: false
 *
 * 用法（控制器）：$this->renderView → 注入 Zpte\Symfony\Services\ZpteRenderer
 *   $html = $renderer->render('user.htm', ['name' => 'Tom']);
 */
class ZpteBundle extends Bundle
{
    public function getContainerExtension(): ?\Symfony\Component\DependencyInjection\Extension\ExtensionInterface
    {
        return new ZpteExtension();
    }

    public function build(ContainerBuilder $container): void
    {
        // 预留：编译期 pass（模板目录预热指令等）
    }
}
