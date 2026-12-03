<?php

namespace Zpte\Symfony\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('zpte');
        $root = $treeBuilder->getRootNode();
        $root->children()
            ->scalarNode('views_path')->defaultValue('%kernel.project_dir%/templates')->end()
            ->scalarNode('cache_path')->defaultValue('%kernel.cache_dir%/zpte')->end()
            ->enumNode('default_escape')->values(array(null, 'html', 'js', 'url', 'css'))->defaultNull()->end()
            ->booleanNode('validation')->defaultTrue()->end()
            ->booleanNode('sandbox')->defaultFalse()->end()
            ->variableNode('sandbox_policy')->defaultNull()->end()
        ->end();
        return $treeBuilder;
    }
}
