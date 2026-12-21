<?php

declare(strict_types=1);

namespace EmberNet\Auth\Command;

use EmberNet\Auth\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'embernet:auth:user:list',
    description: 'Lists all users.'
)]
class UserListCommand extends Command
{
    public function __construct(
        private UserRepository $userRepository
    ) {
        parent::__construct();
    }

    public function __invoke(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        $users = $this->userRepository->findAll();

        if (empty($users)) {
            $io->info('No users found.');
            return Command::SUCCESS;
        }

        $io->table(
            ['ID', 'Username', 'Email', 'Roles', 'Active', 'Created At'],
            array_map(fn($user) => [
                $user->getId(),
                $user->getUsername(),
                $user->getEmail(),
                implode(', ', $user->getRoles()),
                $user->isActive() ? 'yes' : 'no',
                $user->getCreatedAt()->format('Y-m-d H:i:s'),
            ], $users)
        );

        return Command::SUCCESS;
    }
}
