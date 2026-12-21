<?php

declare(strict_types=1);

namespace EmberNet\Auth\Command;

use EmberNet\Auth\Exception\PersistenceException;
use EmberNet\Auth\Repository\UserRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'embernet:auth:user:delete',
    description: 'Deletes a user.'
)]
class UserDeleteCommand extends Command
{
    public function __construct(
        private UserRepository $userRepository
    ) {
        parent::__construct();
    }

    public function __invoke(
        InputInterface $input,
        OutputInterface $output,

        #[Argument('Username')]
        string $username
    ): int {
        $io = new SymfonyStyle($input, $output);

        $user = $this->userRepository->findByUsername($username);
        if ($user === null) {
            $io->error("User '{$username}' not found.");
            return Command::FAILURE;
        }

        if (!$io->confirm("Are you sure you want to delete user '{$username}'?", false)) {
            $io->info('Aborted.');
            return Command::SUCCESS;
        }

        try {
            $em = $this->userRepository->getEntityManager();
            $em->remove($user);
            $em->flush();
            $io->success("User '{$username}' deleted.");
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $io->error('Error: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
