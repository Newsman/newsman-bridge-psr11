<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

use Newsman\Sdk\Client;
use Newsman\Sdk\ClientProviderInterface;
use Psr\Container\ContainerInterface;

/**
 * The client of the application behind the interface the bridges of the shop platforms share,
 * for code that has to cope with an application that is not configured yet:
 *
 *     if ($provider->isConfigured()) {
 *         $provider->get()->subscriber()->saveSubscribe(...);
 *     }
 *
 * An application has one account: the argument of get() and isConfigured() is not used.
 */
final class ClientProvider implements ClientProviderInterface
{
    private ContainerInterface $container;

    private ?Client $client = null;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }

    /**
     * @param mixed $scope Not used
     */
    public function isConfigured($scope = null): bool
    {
        return Settings::isConfigured(Settings::from($this->container));
    }

    /**
     * @param mixed $scope Not used
     */
    public function get($scope = null): Client
    {
        if (null === $this->client) {
            $this->client = $this->container->has(Client::class)
                ? $this->container->get(Client::class)
                : (new ClientFactory())($this->container);
        }

        return $this->client;
    }
}
