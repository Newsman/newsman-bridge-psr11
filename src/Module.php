<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

/**
 * The module for laminas-mvc applications: add "Newsman\Bridge\Psr11" to config/modules.config.php.
 */
final class Module
{
    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $config = (new ConfigProvider())();
        $config['service_manager'] = $config['dependencies'];
        unset($config['dependencies']);

        return $config;
    }
}
