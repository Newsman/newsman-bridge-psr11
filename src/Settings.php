<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

use Psr\Container\ContainerInterface;

/**
 * Reads the "newsman" settings of an application from its container: the key "newsman" of the
 * entry "config" (Laminas, Mezzio) or "settings" (an array or an object with array access), or
 * an entry named Newsman\Bridge\Psr11\Settings that holds the settings themselves.
 *
 *     'newsman' => [
 *         'user_id' => '1234',             // or 'token' => '1234-your-api-key'
 *         'api_key' => '...',
 *         'user_agent_suffix' => 'my-app/1.0',
 *         'timeout' => 30,                 // seconds, for the cURL of the SDK
 *         'http_client' => true,           // use the PSR-18 client of the container when it has one
 *         'logger' => true,                // use the PSR-3 logger of the container when it has one
 *         'log_calls' => false,            // true: every call; false: failed calls only
 *         'mail' => ['list_id' => 123, 'account_id' => null],
 *     ],
 */
final class Settings
{
    public const KEY = 'newsman';

    private const DEFAULTS = [
        'token' => '',
        'user_id' => '',
        'api_key' => '',
        'user_agent_suffix' => '',
        'timeout' => null,
        'http_client' => true,
        'logger' => true,
        'log_calls' => false,
        'mail' => ['list_id' => null, 'account_id' => null],
    ];

    /**
     * @return array<string, mixed> The settings, with the defaults for what is not set
     */
    public static function from(ContainerInterface $container): array
    {
        $found = [];
        // An entry named after this class holds the settings themselves, for containers without
        // a "config" or "settings" array.
        $own = $container->has(self::class) ? $container->get(self::class) : null;
        // A container that builds classes by itself answers with an object of this class: not settings.
        if (is_array($own) || $own instanceof \Traversable) {
            $found = $own;
        }
        foreach ([] === $found ? ['config', 'settings'] : [] as $entry) {
            if (!$container->has($entry)) {
                continue;
            }
            $all = $container->get($entry);
            if ((is_array($all) || $all instanceof \ArrayAccess) && isset($all[self::KEY])) {
                $found = $all[self::KEY];

                break;
            }
        }
        if ($found instanceof \Traversable) {
            $found = iterator_to_array($found);
        }
        $found = is_array($found) ? $found : [];
        $mail = $found['mail'] ?? [];
        if ($mail instanceof \Traversable) {
            $mail = iterator_to_array($mail);
        }
        $found['mail'] = (is_array($mail) ? $mail : []) + self::DEFAULTS['mail'];

        return $found + self::DEFAULTS;
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function isConfigured(array $settings): bool
    {
        return '' !== self::text($settings['token'] ?? '')
            || ('' !== self::text($settings['user_id'] ?? '') && '' !== self::text($settings['api_key'] ?? ''));
    }

    /**
     * @param mixed $value
     */
    public static function text($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
