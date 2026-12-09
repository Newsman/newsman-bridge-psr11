<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

use Newsman\Bridge\Psr11\Console\NewsmanCommand;
use Newsman\Bridge\Psr11\Console\NewsmanCommandFactory;

/**
 * The config provider for Mezzio and other Laminas applications. laminas-component-installer
 * offers to add it to config/config.php when the package is installed.
 */
final class ConfigProvider
{
    /**
     * @return array<string, mixed>
     */
    public function __invoke(): array
    {
        return [
            'dependencies' => $this->getDependencies(),
            'laminas-cli' => [
                'commands' => [
                    'newsman' => NewsmanCommand::class,
                ],
            ],
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function getDependencies(): array
    {
        return [
            'factories' => Definitions::factories() + [NewsmanCommand::class => NewsmanCommandFactory::class],
        ];
    }
}
