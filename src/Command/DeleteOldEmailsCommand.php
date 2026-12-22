<?php

namespace App\Command;

use App\Service\Handler\ReceivedEmail\DeleteOldReceivedEmailsHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:delete-old-emails',
    description: 'Deletes received emails older than the configured hours. Email addresses themselves never expire.',
)]
class DeleteOldEmailsCommand extends Command
{
    public function __construct(
        private DeleteOldReceivedEmailsHandler $deleteOldReceivedEmailsHandler,
        #[Autowire(env: 'DELETE_EMAILS_AND_INBOXES_OLDER_THAN_HOURS')]
        private string $retentionHours = '48',
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $olderThanHours = $this->retentionHours;

        $deleteOlderThan = new \DateTimeImmutable('-' . $olderThanHours . ' hours');

        $deletedEmailCount = $this->deleteOldReceivedEmailsHandler->deleteOlderThan($deleteOlderThan);

        $io->success(sprintf(
            'Deleted %s old emails (older than %s hours, before %s). Email addresses are kept forever.',
            $deletedEmailCount, $olderThanHours, $deleteOlderThan->format('Y-m-d H:i:s')
        ));

        return Command::SUCCESS;
    }
}
