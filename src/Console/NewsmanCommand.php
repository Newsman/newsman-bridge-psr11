<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11\Console;

use Newsman\Sdk\Cli\EmbeddedTool;
use Newsman\Sdk\ClientProviderInterface;
use Newsman\Sdk\Exception\NewsmanException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * The command line tool of the SDK as a Symfony Console command, with the account of the
 * application:
 *
 *     vendor/bin/laminas newsman -- lists
 *
 * Put "--" before what goes to the tool, so the console does not read its options.
 */
final class NewsmanCommand extends Command
{
    private ClientProviderInterface $newsman;

    public function __construct(ClientProviderInterface $newsman)
    {
        $this->newsman = $newsman;
        parent::__construct('newsman');
    }

    protected function configure(): void
    {
        $this->setDescription('Runs the NewsMAN command line tool with the account of the application');
        $this->setHelp('Put "--" before what goes to the tool: "newsman -- lists", "newsman -- help".');
        $this->addArgument('args', InputArgument::IS_ARRAY | InputArgument::OPTIONAL, 'What to pass to the tool');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $config = $this->newsman->get()->getConfig();
        } catch (NewsmanException $exception) {
            // The tool can still explain itself, or work with --token.
            $config = null;
        }
        $args = $input->getArgument('args');

        return EmbeddedTool::application($config, null, null, null, null, null, $input->isInteractive() ? null : false)
            ->run(array_values(array_map('strval', is_array($args) ? $args : [])));
    }
}
