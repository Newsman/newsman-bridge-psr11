<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Http\Psr18Transport;
use Newsman\Sdk\Http\TransportInterface;
use Psr\Container\ContainerInterface;

/**
 * Makes the NewsMAN API client from a PSR-11 container.
 *
 * - The account comes from the "newsman" settings (see Settings).
 * - When the container has a PSR-18 HTTP client and the PSR-17 request and stream factories,
 *   the calls go through them (so the proxy and the middleware of the application apply);
 *   otherwise through the cURL of the SDK. "http_client" => false always uses cURL.
 * - When the container has a PSR-3 logger, failed calls are written to it ("log_calls" => true
 *   for every call; "logger" => false for none). The API key is never logged.
 *
 * "http_client" and "logger" can also name the container entry to use.
 */
final class ClientFactory
{
    public function __invoke(ContainerInterface $container): Client
    {
        $settings = Settings::from($container);
        $config = $container->has(Config::class) ? $container->get(Config::class) : (new ConfigFactory())($container);

        return new Client($config, self::transport($container, $settings['http_client']), self::logger($container, $settings));
    }

    /**
     * @param mixed $setting
     */
    private static function transport(ContainerInterface $container, $setting): ?TransportInterface
    {
        if (false === $setting || null === $setting) {
            return null;
        }
        if ($container->has(TransportInterface::class)) {
            return $container->get(TransportInterface::class);
        }
        $clientId = is_string($setting) && '' !== $setting ? $setting : 'Psr\Http\Client\ClientInterface';
        foreach ([$clientId, 'Psr\Http\Message\RequestFactoryInterface', 'Psr\Http\Message\StreamFactoryInterface'] as $id) {
            if (!$container->has($id)) {
                return null;
            }
        }

        return new Psr18Transport(
            $container->get($clientId),
            $container->get('Psr\Http\Message\RequestFactoryInterface'),
            $container->get('Psr\Http\Message\StreamFactoryInterface')
        );
    }

    /**
     * @param array<string, mixed> $settings
     */
    private static function logger(ContainerInterface $container, array $settings): ?object
    {
        $setting = $settings['logger'];
        if (false === $setting || null === $setting) {
            return null;
        }
        $id = is_string($setting) && '' !== $setting ? $setting : 'Psr\Log\LoggerInterface';
        if (!$container->has($id)) {
            return null;
        }
        $logger = $container->get($id);
        if (!is_object($logger)) {
            return null;
        }

        return true === $settings['log_calls'] ? $logger : new FailuresOnlyLogger($logger);
    }
}
