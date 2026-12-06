<?php

/**
 * ZpteRenderer 真渲染测试（纯 PHP 类，无需完整 Symfony 容器；
 * Bundle/Extension 接线由 symfony/framework-bundle 安装后 php -l 守护）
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

echo "\n通过: $pass / 失败: $fail\n";
exit($fail === 0 ? 0 : 1);
