<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

use Newsman\Sdk\Client;
use Psr\Container\ContainerInterface;

/**
 * Makes any class of the SDK whose constructor takes the client alone, such as
 * Newsman\Sdk\Helper\OrderSync. Containers that hand the factory the name that was asked for
 * (laminas-servicemanager) can use it for several classes.
 */
final class ClientServiceFactory
{
    private ?string $class;

    public function __construct(?string $class = null)
    {
        $this->class = $class;
    }

    public function __invoke(ContainerInterface $container, ?string $requestedName = null): object
    {
        $class = $this->class ?? $requestedName;
        if (null === $class || !class_exists($class)) {
            throw new \InvalidArgumentException('The factory was not told which class to make.');
        }

        return new $class($container->get(Client::class));
    }
}
