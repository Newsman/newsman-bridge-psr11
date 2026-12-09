<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Message\TransactionalMailer;
use Psr\Container\ContainerInterface;

/**
 * Makes the SDK's TransactionalMailer for the list (and SMTP account) of the "mail" settings.
 */
final class TransactionalMailerFactory
{
    public function __invoke(ContainerInterface $container): TransactionalMailer
    {
        $mail = Settings::from($container)['mail'];
        $listId = Settings::text($mail['list_id'] ?? '');
        if ('' === $listId) {
            throw new InvalidArgumentException('No list is set for NewsMAN mail: set "mail" => ["list_id" => ...] under "newsman" in the configuration of the application.');
        }
        $accountId = Settings::text($mail['account_id'] ?? '');

        return new TransactionalMailer($container->get(Client::class), $listId, '' === $accountId ? null : $accountId);
    }
}
