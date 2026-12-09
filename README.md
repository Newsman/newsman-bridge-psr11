# NewsMAN for PSR-11 containers (Laminas, Mezzio, Slim)

Factories that put the [NewsMAN PHP SDK](https://github.com/Newsman/newsman-sdk-php)
in any PSR-11 container: the API client built from the configuration of the application, with
the HTTP client and the logger the container already has.

- a config provider for Mezzio and a module for laminas-mvc;
- definitions for PHP-DI (as Slim uses it) and other containers defined with closures;
- a console command (`vendor/bin/laminas newsman -- lists`).

It holds no API logic of its own: everything NewsMAN can do is in the SDK. PHP 7.4 and above.

## Install

```bash
composer require newsman/newsman-bridge-psr11
```

## Settings

Under the key `newsman` of the configuration of the application:

```php
'newsman' => [
    'user_id' => '1234',             // or 'token' => '1234-your-api-key'
    'api_key' => getenv('NEWSMAN_API_KEY'),
    'user_agent_suffix' => 'my-app/1.0',
    'timeout' => 30,                 // seconds, for the cURL of the SDK
    'http_client' => true,           // use the PSR-18 client of the container when it has one
    'logger' => true,                // use the PSR-3 logger of the container when it has one
    'log_calls' => false,            // true: every call; false: failed calls only
    'mail' => ['list_id' => 123, 'account_id' => null],
],
```

Only the account is needed. The settings are read from the container entry `config` (Laminas,
Mezzio) or `settings` (an array, or an object with array access), or from an entry named
`Newsman\Bridge\Psr11\Settings` that holds the settings themselves.

## Mezzio

`laminas-component-installer` offers to add the config provider when the package is
installed. By hand, in `config/config.php`:

```php
\Newsman\Bridge\Psr11\ConfigProvider::class,
```

Put the settings in `config/autoload/newsman.local.php`, then ask for the services:

```php
use Newsman\Sdk\Client;

final class SubscribeHandlerFactory
{
    public function __invoke(ContainerInterface $container): SubscribeHandler
    {
        return new SubscribeHandler($container->get(Client::class));
    }
}
```

## laminas-mvc

Add `'Newsman\Bridge\Psr11'` to `config/modules.config.php`. The services are the same.

## Slim with PHP-DI

```php
// app/dependencies.php
$containerBuilder->addDefinitions(\Newsman\Bridge\Psr11\Definitions::closures());
$containerBuilder->addDefinitions([
    \Newsman\Bridge\Psr11\Settings::class => [
        'user_id' => '1234',
        'api_key' => getenv('NEWSMAN_API_KEY'),
    ],
]);
```

Then type-hint `Newsman\Sdk\Client` in an action or a service, as for any other dependency.

## Other containers

Each service has an invokable factory that takes the container; `Definitions::factories()`
lists them (service id => factory class), `Definitions::closures()` gives them as functions.

## The services

| Id | What |
|----|------|
| `Newsman\Sdk\Client` | The API client |
| `Newsman\Sdk\Config` | Its configuration |
| `Newsman\Sdk\ClientProviderInterface` | `isConfigured()` and `get()`, for code that has to cope with an application that is not configured yet |
| `Newsman\Sdk\Message\TransactionalMailer` | Sends email through the transactional API, with the list of the `mail` settings |
| `Newsman\Sdk\Helper\OrderSync` | Saves orders |
| `Newsman\Sdk\Helper\SubscriberImporter` | Imports subscribers in bulk |

A class of your own that takes the client alone can use `ClientServiceFactory` as its factory
(`new ClientServiceFactory(MyService::class)`; in laminas-servicemanager the class name is
enough: `MyService::class => ClientServiceFactory::class`).

Asking for the client of an application without credentials throws
`Newsman\Sdk\Exception\InvalidArgumentException`; laminas-servicemanager wraps it in its own
exception.

## HTTP client and log

- When the container has `Psr\Http\Client\ClientInterface`,
  `Psr\Http\Message\RequestFactoryInterface` and `Psr\Http\Message\StreamFactoryInterface`,
  the calls go through them, so the proxy and the middleware of the application apply.
  Otherwise, or with `'http_client' => false`, the SDK uses its own cURL. An entry
  `Newsman\Sdk\Http\TransportInterface` is used as it is.
- When the container has `Psr\Log\LoggerInterface`, failed calls are written to it;
  `'log_calls' => true` adds the calls that worked, `'logger' => false` writes nothing.
  The API key is never logged.
- `http_client` and `logger` can also name another container entry to use.

## The command line tool

`Console\NewsmanCommand` is a Symfony Console command that runs the `newsman` tool of the SDK
(see `docs/guide/cli.md` there) with the account of the application. With laminas-cli it is
registered by the config provider:

```bash
vendor/bin/laminas newsman -- lists
vendor/bin/laminas newsman -- help
```

Put `--` before what goes to the tool. In a console application of your own:
`$application->add($container->get(\Newsman\Bridge\Psr11\Console\NewsmanCommand::class))`
(with `Definitions::closures()`, make it with `new NewsmanCommand($provider)`).

## Tested with

- Mezzio 3.29 (laminas-servicemanager 3.25, laminas-cli, Guzzle as the PSR-18 client, PHP
  8.4): the config provider added by the installer, the client and the helpers from the
  container, the PSR-3 logger and `vendor/bin/laminas newsman`.
- Slim 4.16 with PHP-DI 6.4: the definitions and the settings entry.
- laminas-mvc (skeleton 2.4, PHP 8.3): Composer adds the module to
  `config/modules.config.php` by itself; the services come from the service manager;
  `vendor/bin/laminas newsman`.

## Working on this package

```bash
composer install
composer check        # coding standard, then the tests
```
