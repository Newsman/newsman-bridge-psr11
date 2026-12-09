<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11\Tests;

use DI\ContainerBuilder;
use Laminas\ServiceManager\ServiceManager;
use Newsman\Bridge\Psr11\ClientFactory;
use Newsman\Bridge\Psr11\ConfigProvider;
use Newsman\Bridge\Psr11\Console\NewsmanCommand;
use Newsman\Bridge\Psr11\Definitions;
use Newsman\Bridge\Psr11\Module;
use Newsman\Sdk\Client;
use Newsman\Sdk\ClientProviderInterface;
use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\NewsmanException;
use Newsman\Sdk\Helper\OrderSync;
use Newsman\Sdk\Http\TransportInterface;
use Newsman\Sdk\Message\TransactionalMailer;
use Newsman\Sdk\Testing\MockTransport;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;

final class Psr11Test extends TestCase
{
    /**
     * A Laminas service manager set up the way Mezzio does it: the merged configuration under
     * "config", the dependencies of the config provider.
     *
     * @param array<string, mixed> $newsman
     * @param array<string, mixed> $services
     */
    private static function laminas(array $newsman, array $services = []): ServiceManager
    {
        $config = (new ConfigProvider())() + ['newsman' => $newsman];
        $container = new ServiceManager($config['dependencies']);
        $container->setService('config', $config);
        foreach ($services as $id => $service) {
            $container->setService($id, $service);
        }

        return $container;
    }

    private static function logger(): AbstractLogger
    {
        return new class extends AbstractLogger {
            /** @var array<int, string> */
            public array $levels = [];

            /**
             * @param mixed                $level
             * @param mixed                $message
             * @param array<string, mixed> $context
             */
            public function log($level, $message, array $context = []): void
            {
                $this->levels[] = (string) $level;
            }
        };
    }

    public function testALaminasContainerGivesTheClientAndTheHelpers(): void
    {
        $transport = new MockTransport();
        $transport->queueResult([]);
        $container = self::laminas(
            ['user_id' => ' 10001 ', 'api_key' => 'abc', 'user_agent_suffix' => 'my-app/1.0', 'timeout' => 12, 'mail' => ['list_id' => 1234]],
            [TransportInterface::class => $transport]
        );

        $client = $container->get(Client::class);
        self::assertSame('10001', $client->getConfig()->getUserId());
        self::assertStringEndsWith(' my-app/1.0', $client->getConfig()->getUserAgent());
        self::assertSame(12.0, $client->getConfig()->getTimeout());
        self::assertSame($client->getConfig(), $container->get(Config::class));
        self::assertSame($client, $container->get(ClientProviderInterface::class)->get());
        self::assertTrue($container->get(ClientProviderInterface::class)->isConfigured());
        self::assertInstanceOf(OrderSync::class, $container->get(OrderSync::class));
        self::assertInstanceOf(\Newsman\Sdk\Helper\SubscriberImporter::class, $container->get(\Newsman\Sdk\Helper\SubscriberImporter::class));
        self::assertInstanceOf(TransactionalMailer::class, $container->get(TransactionalMailer::class));
        self::assertInstanceOf(NewsmanCommand::class, $container->get(NewsmanCommand::class));

        $client->list()->all();
        $request = $transport->getLastRequest();
        self::assertNotNull($request);
        self::assertStringContainsString('/list/all', $request->getUrl());
    }

    public function testATokenInTheSettingsAndTheSettingsOfSlim(): void
    {
        $builder = new ContainerBuilder();
        $builder->addDefinitions(Definitions::closures());
        $builder->addDefinitions(['settings' => ['newsman' => ['token' => '7-xyz', 'http_client' => false]]]);
        $container = $builder->build();

        self::assertSame('7', $container->get(Client::class)->getConfig()->getUserId());
        self::assertSame($container->get(Client::class), $container->get(ClientProviderInterface::class)->get());
        self::assertInstanceOf(OrderSync::class, $container->get(OrderSync::class));

        // A container without a settings array: an entry named after the Settings class.
        $builder = new ContainerBuilder();
        $builder->addDefinitions(Definitions::closures());
        $builder->addDefinitions([\Newsman\Bridge\Psr11\Settings::class => ['user_id' => '8', 'api_key' => 'k']]);
        self::assertSame('8', $builder->build()->get(Client::class)->getConfig()->getUserId());
    }

    public function testAnApplicationWithoutCredentialsSaysWhatToSet(): void
    {
        $container = self::laminas(['user_id' => '10001']);

        self::assertFalse($container->get(ClientProviderInterface::class)->isConfigured());
        try {
            $container->get(ClientProviderInterface::class)->get();
            self::fail('No exception.');
        } catch (\Throwable $exception) {
            // laminas-servicemanager wraps what a factory throws.
            $cause = $exception->getPrevious() ?? $exception;
            self::assertInstanceOf(InvalidArgumentException::class, $cause);
            self::assertStringContainsString('"user_id" and "api_key"', $cause->getMessage());
        }
    }

    public function testMailWithoutAListIsRefused(): void
    {
        $container = self::laminas(['user_id' => '1', 'api_key' => 'a'], [TransportInterface::class => new MockTransport()]);

        try {
            $container->get(TransactionalMailer::class);
            self::fail('No exception.');
        } catch (\Throwable $exception) {
            self::assertStringContainsString('list_id', ($exception->getPrevious() ?? $exception)->getMessage());
        }
    }

    public function testTheLoggerOfTheContainerGetsFailedCallsAndEveryCallOnlyWhenAsked(): void
    {
        foreach ([[['log_calls' => false], 1], [['log_calls' => true], 2], [['logger' => false], 0], [['logger' => 'app.log', 'log_calls' => true], 0]] as [$extra, $expected]) {
            $transport = new MockTransport();
            $transport->queueResult([]);
            $transport->queueError(101, 'Not allowed');
            $logger = self::logger();
            $client = (new ClientFactory())(self::laminas(['user_id' => '1', 'api_key' => 'a'] + $extra, [TransportInterface::class => $transport, LoggerInterface::class => $logger]));

            $client->list()->all();
            try {
                $client->list()->all();
            } catch (NewsmanException $exception) {
            }

            self::assertCount($expected, $logger->levels, json_encode($extra) ?: '');
        }
    }

    public function testAnIncompletePsr18SetupFallsBackToTheCurlOfTheSdk(): void
    {
        $http = new class {};
        $transportOf = static function (ContainerInterface $container): string {
            $client = (new ClientFactory())($container);
            $property = new \ReflectionProperty(Client::class, 'transport');
            $property->setAccessible(true);
            $transport = $property->getValue($client);

            return is_object($transport) ? get_class($transport) : 'none';
        };
        $settings = ['user_id' => '1', 'api_key' => 'a'];
        // Only a client, without the request and stream factories: the cURL of the SDK.
        $partial = $transportOf(self::laminas($settings, ['Psr\Http\Client\ClientInterface' => $http]));

        self::assertStringNotContainsString('Psr18', $partial);
        self::assertStringNotContainsString('Psr18', $transportOf(self::laminas($settings)));
    }

    public function testTheModuleForLaminasMvcMovesTheDependencies(): void
    {
        $config = (new Module())->getConfig();

        self::assertArrayNotHasKey('dependencies', $config);
        self::assertSame(ClientFactory::class, $config['service_manager']['factories'][Client::class]);
        self::assertSame(NewsmanCommand::class, $config['laminas-cli']['commands']['newsman']);
    }
}
