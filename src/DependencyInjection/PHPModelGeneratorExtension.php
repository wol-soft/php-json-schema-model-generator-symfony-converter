<?php

declare(strict_types=1);

namespace PHPModelGenerator\Bundle\DependencyInjection;

use PHPModelGenerator\Bundle\ValueResolver\JSONModelValueResolver;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

class PHPModelGeneratorExtension extends Extension
{
    /**
     * Must be lower than the priority of the request attributes (100), otherwise a model passed to
     * AbstractController::forward() would be replaced, and higher than the priority of the services (-50), otherwise a
     * model which is registered as a service (each class below src/ in a default application) would be injected empty.
     */
    private const int RESOLVER_PRIORITY = 0;

    public function load(array $configs, ContainerBuilder $container): void
    {
        $container
            ->register(JSONModelValueResolver::class, JSONModelValueResolver::class)
            ->addTag('controller.argument_value_resolver', ['priority' => self::RESOLVER_PRIORITY]);
    }
}
