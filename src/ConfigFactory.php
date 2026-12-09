<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Psr\Container\ContainerInterface;

/**
 * Makes the SDK's Config from the "newsman" settings of the application.
 */
final class ConfigFactory
{
    /**
     * @throws InvalidArgumentException When the credentials are missing or malformed. It is a
     *                                  NewsmanException, so one catch covers it and the API errors.
     */
    public function __invoke(ContainerInterface $container): Config
    {
        $settings = Settings::from($container);
        if (!Settings::isConfigured($settings)) {
            throw new InvalidArgumentException('NewsMAN is not configured: set "user_id" and "api_key" (or "token") under "newsman" in the configuration of the application.');
        }
        $token = Settings::text($settings['token']);
        $config = '' !== $token
            ? Config::fromToken($token)
            : Config::fromCredentials(Settings::text($settings['user_id']), Settings::text($settings['api_key']));
        $suffix = Settings::text($settings['user_agent_suffix']);
        if ('' !== $suffix) {
            $config = $config->withUserAgentSuffix($suffix);
        }
        if (is_numeric($settings['timeout']) && (float) $settings['timeout'] > 0) {
            $config = $config->withTimeout((float) $settings['timeout']);
        }

        return $config;
    }
}
