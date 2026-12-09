<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

use Psr\Container\ContainerInterface;

final class ClientProviderFactory
{
    public function __invoke(ContainerInterface $container): ClientProvider
    {
        return new ClientProvider($container);
    }
}
