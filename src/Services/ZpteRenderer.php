<?php

namespace Zpte\Symfony\Services;

/**
 * ZPTE 渲染服务（容器注入）：render / validate 直通引擎
 *
 * 注入方式（autowire）：
 *   public function __construct(private ZpteRenderer $zpte) {}
 *   $html = $this->zpte->render('user.htm', ['name' => 'Tom']);
 */
class ZpteRenderer
{
    private string $viewsPath;
    private string $cachePath;
    private array $engineConfig;

    public function __construct(string $viewsPath, string $cachePath, array $engineConfig = array())
    {
        $this->viewsPath = rtrim($viewsPath, '/');
        $this->cachePath = rtrim($cachePath, '/') . '/';
        $this->engineConfig = $engineConfig;
        if (!is_dir($this->cachePath)) {
            @mkdir($this->cachePath, 0755, true);
        }
        // 引擎路径边界三键：键级合并（不整表覆盖——保留宿主已设的其他键）
        \Zpte::setSiteConf(array(
            'tplDir' => $this->viewsPath . '/',
            'tplBaseDir' => dirname($this->viewsPath) . '/',
            'tplCacheBaseDir' => $this->cachePath,
        ));
        if (isset($this->engineConfig['default_escape'])) {
            \Zpte::setDefaultEscape($this->engineConfig['default_escape']);
        }
        if (array_key_exists('validation', $this->engineConfig)) {
            \Zpte::setValidationEnabled((bool)$this->engineConfig['validation']);
        }
        if (!empty($this->engineConfig['sandbox'])) {
            \Zpte::setSiteConfValue('tpl_sandbox', true);
            if (!empty($this->engineConfig['sandbox_policy']) && is_array($this->engineConfig['sandbox_policy'])) {
                \Zpte::setSiteConfValue('tpl_sandbox_policy', $this->engineConfig['sandbox_policy']);
            }
        }
    }

    /** 渲染模板（相对 views_path；编译缓存生效） */
    public function render(string $template, array $data = array()): string
    {
        return \Zpte::outString($template, $this->viewsPath . '/', $this->cachePath, false, $data);
    }

    /** 结构校验：true / ZTE 分类诊断数组 */
    public function validate(string $template): array|bool
    {
        $errors = \Zpte::validateDetailed($template);
        return empty($errors) ? true : $errors;
    }
}
