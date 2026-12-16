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

    /**
     * 流式渲染：返回惰性 \Generator，先产出首屏骨架，defer 组件随后分块产出（v1.22.0）
     *
     * 普通模板（无 defer 组件）只产出单块完整 HTML；
     * 纯 defer="event" 模板配合 options['emitHead'] => false 走 SSE 端点。
     */
    public function stream(string $template, array $data = array(), array $options = array()): \Generator
    {
        return \Zpte::stream($template, $this->viewsPath . '/', $this->cachePath, $data, $options);
    }

    /**
     * 回调式流式直出（v1.22.0）：$onChunk 为 null 时逐块 echo 并刷新 OB（供 StreamedResponse 直通）
     */
    public function outStream(string $template, array $data = array(), ?callable $onChunk = null, array $options = array()): void
    {
        \Zpte::outStream($template, $this->viewsPath . '/', $this->cachePath, $data, $onChunk, $options);
    }

    /** 结构校验：true / ZTE 分类诊断数组 */
    public function validate(string $template): array|bool
    {
        $errors = \Zpte::validateDetailed($template);
        return empty($errors) ? true : $errors;
    }
}
