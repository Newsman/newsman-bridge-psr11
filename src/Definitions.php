<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

use Newsman\Sdk\Client;
use Newsman\Sdk\ClientProviderInterface;
use Newsman\Sdk\Config;
use Newsman\Sdk\Helper\OrderSync;
use Newsman\Sdk\Helper\SubscriberImporter;
use Newsman\Sdk\Message\TransactionalMailer;
use Psr\Container\ContainerInterface;

/**
 * What this package can put in a container: the id of each service and the class that makes it.
 */
final class Definitions
{
    /**
     * @return array<class-string, class-string> Service id => the invokable factory class
     */
    public static function factories(): array
    {
        return [
            Config::class => ConfigFactory::class,
            Client::class => ClientFactory::class,
            ClientProviderInterface::class => ClientProviderFactory::class,
            TransactionalMailer::class => TransactionalMailerFactory::class,
            OrderSync::class => ClientServiceFactory::class,
            SubscriberImporter::class => ClientServiceFactory::class,
        ];
    }

    /**
     * The same as functions that take the container, for containers defined with closures
     * (PHP-DI, as Slim uses it; Pimple; League Container):
     *
     *     $builder->addDefinitions(\Newsman\Bridge\Psr11\Definitions::closures());
     *
     * @return array<class-string, \Closure(ContainerInterface): object>
     */
    public static function closures(): array
    {
        $closures = [];
        foreach (self::factories() as $id => $factory) {
            $closures[$id] = static function (ContainerInterface $container) use ($id, $factory): object {
                return ClientServiceFactory::class === $factory ? (new ClientServiceFactory($id))($container) : (new $factory())($container);
            };
        }

        return $closures;
    }
}
