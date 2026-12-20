<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel implements CompilerPassInterface
{
    use MicroKernelTrait;

    public function process(ContainerBuilder $container): void
    {
        // Наблюдатели пишут исход операции без URL, аргументов CLI и текстов исключений.
        foreach (['exception_listener' => 1, 'console.error_listener' => 0] as $listener => $argument) {
            if ($container->hasDefinition($listener)) {
                $container->getDefinition($listener)->setArgument($argument, null);
            }
        }
    }
}
