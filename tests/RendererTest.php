<?php

/**
 * ZpteRenderer 真渲染 + 流式 + 容器接线测试
 * - 真渲染/校验：纯 PHP 类直测（无需完整 Symfony 内核）
 * - stream()/outStream()：流式入口直测（普通模板单块首屏）
 * - ContainerBuilder 加载扩展：纯 PHP 注册（无 XmlFileLoader）
 */
require __DIR__ . '/../vendor/autoload.php';

$pass = 0;
$fail = 0;
function t($cond, $msg)
{
    global $pass, $fail;
    echo ($cond ? '✓ ' : '✗ FAIL: ') . $msg . "\n";
    $cond ? $pass++ : $fail++;
}

/** 捕获可抛出异常，使「待实现」阶段的缺失方法/类以失败而非致命错误呈现 */
function tx(callable $body, $msg)
{
    global $pass, $fail;
    try {
        $body();
        echo '✓ ' . $msg . "\n";
        $pass++;
    } catch (\Throwable $e) {
        echo '✗ FAIL: ' . $msg . ' [' . get_class($e) . ': ' . $e->getMessage() . "]\n";
        $fail++;
    }
}

$root = sys_get_temp_dir() . '/zte_sf_' . uniqid() . '/';
$viewDir = $root . 'templates/';
$cacheDir = $root . 'cache/';
mkdir($viewDir, 0777, true);
mkdir($cacheDir, 0777, true);
file_put_contents($viewDir . 'user.htm', '<p>用户 {$name}</p><!--{if $vip}-->[VIP]<!--{/if}-->');

/* 渲染服务：默认转义开启（Symfony 生产建议形态） */
$renderer = new Zpte\Symfony\Services\ZpteRenderer($viewDir, $cacheDir, array('default_escape' => 'html', 'validation' => true));

$html = $renderer->render('user.htm', array('name' => '<b>Tom</b>', 'vip' => true));
t(strpos($html, '&lt;b&gt;Tom&lt;/b&gt;') !== false, '渲染 + 默认转义');
t(strpos($html, '[VIP]') !== false, 'if 指令照常');

t($renderer->validate('<p>ok</p>') === true, 'validate 合法 → true');
$v = $renderer->validate('<!--{if $a}-->x');
t(is_array($v) && isset($v[0]['code']) && $v[0]['code'] === 'ZPTE101', 'validate 未闭合 → ZPTE101 分类（v1.18 规范码）');

/* 关闭校验形态（生产提速配置） */
$renderer2 = new Zpte\Symfony\Services\ZpteRenderer($viewDir, $cacheDir, array('validation' => false));
t($renderer2->render('user.htm', array('name' => 'x', 'vip' => false)) !== '', 'validation=false 通路');

/* 流式入口（v1.22.0）：stream() 返回 Generator，普通模板单块首屏 */
tx(function () use ($renderer) {
    $gen = $renderer->stream('user.htm', array('name' => 'Tom', 'vip' => false));
    if (!($gen instanceof \Generator)) {
        throw new \RuntimeException('stream() 未返回 Generator');
    }
    $chunks = iterator_to_array($gen, false);
    if (count($chunks) !== 1) {
        throw new \RuntimeException('普通模板应单块产出，实得 ' . count($chunks));
    }
    if (strpos($chunks[0], 'Tom') === false) {
        throw new \RuntimeException('首屏块缺数据');
    }
}, 'stream() 返回 Generator 且普通模板单块首屏');

/* outStream() 回调式收集 */
tx(function () use ($renderer) {
    $collected = '';
    $renderer->outStream('user.htm', array('name' => 'Tom', 'vip' => false), function ($chunk) use (&$collected) {
        $collected .= $chunk;
    });
    if (strpos($collected, 'Tom') === false) {
        throw new \RuntimeException('回调未收集到渲染数据');
    }
}, 'outStream() 回调式收集');

/* ContainerBuilder 加载扩展：纯 PHP 注册（无 XmlFileLoader） */
tx(function () {
    $container = new Symfony\Component\DependencyInjection\ContainerBuilder();
    $extension = new Zpte\Symfony\DependencyInjection\ZpteExtension();
    $extension->load(array(), $container);

    if (!$container->hasDefinition('zpte.renderer')) {
        throw new \RuntimeException('缺 zpte.renderer 定义');
    }
    $def = $container->getDefinition('zpte.renderer');
    if ($def->getClass() !== 'Zpte\\Symfony\\Services\\ZpteRenderer') {
        throw new \RuntimeException('renderer 类名错误');
    }
    if ($def->isPublic() !== true) {
        throw new \RuntimeException('renderer 应为 public');
    }
    if ($def->getArgument(0) !== '%zpte.views_path%') {
        throw new \RuntimeException('arg0 应引用 %zpte.views_path%');
    }
    if ($def->getArgument(1) !== '%zpte.cache_path%') {
        throw new \RuntimeException('arg1 应引用 %zpte.cache_path%');
    }
    $engineCfg = $def->getArgument(2);
    foreach (array('default_escape', 'validation', 'sandbox', 'sandbox_policy') as $key) {
        if (!is_array($engineCfg) || !array_key_exists($key, $engineCfg)) {
            throw new \RuntimeException('arg2 引擎配置缺键 ' . $key);
        }
    }

    $customPolicy = array(
        'functions' => array('strtoupper'),
        'methods' => array('getName'),
        'properties' => array('name'),
        'statics' => array('Helper::fmt'),
    );
    $customContainer = new Symfony\Component\DependencyInjection\ContainerBuilder();
    $extension->load(array(array(
        'default_escape' => 'js',
        'validation' => false,
        'sandbox' => true,
        'sandbox_policy' => $customPolicy,
    )), $customContainer);
    $customEngineCfg = $customContainer->getDefinition('zpte.renderer')->getArgument(2);
    $expectedCustomEngineCfg = array(
        'default_escape' => 'js',
        'validation' => false,
        'sandbox' => true,
        'sandbox_policy' => $customPolicy,
    );
    if ($customEngineCfg !== $expectedCustomEngineCfg) {
        throw new \RuntimeException('arg2 未原样透传自定义 default_escape / validation / sandbox / sandbox_policy');
    }

    if (!$container->hasAlias('Zpte\\Symfony\\Services\\ZpteRenderer')) {
        throw new \RuntimeException('缺 FQCN alias');
    }
    $alias = $container->getAlias('Zpte\\Symfony\\Services\\ZpteRenderer');
    if ((string)$alias !== 'zpte.renderer') {
        throw new \RuntimeException('alias 目标错误');
    }
    if ($alias->isPublic() !== false) {
        throw new \RuntimeException('alias 应为 private');
    }
    if ($container->getParameter('zpte.views_path') !== '%kernel.project_dir%/templates') {
        throw new \RuntimeException('zpte.views_path 参数默认值错误');
    }
}, 'ContainerBuilder 加载扩展并原样透传自定义引擎配置');

echo "\n通过: $pass / 失败: $fail\n";
exit($fail === 0 ? 0 : 1);
