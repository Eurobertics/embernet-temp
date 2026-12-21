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
    name: 'embernet:auth:user:deactivate',
    description: 'Deactivates a user.'
)]
class UserDeactivateCommand extends Command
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

        if (!$user->isActive()) {
            $io->info("User '{$username}' is already inactive.");
            return Command::SUCCESS;
        }

        try {
            $user->setIsActive(false);
            $this->userRepository->save($user);
            $io->success("User '{$username}' deactivated.");
            return Command::SUCCESS;
        } catch (PersistenceException $e) {
            $io->error('Error: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
