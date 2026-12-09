<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11\Console;

use Newsman\Bridge\Psr11\ClientProvider;
use Newsman\Sdk\ClientProviderInterface;
use Psr\Container\ContainerInterface;

final class NewsmanCommandFactory
{
    public function __invoke(ContainerInterface $container): NewsmanCommand
    {
        return new NewsmanCommand(
            $container->has(ClientProviderInterface::class) ? $container->get(ClientProviderInterface::class) : new ClientProvider($container)
        );
    }
}
