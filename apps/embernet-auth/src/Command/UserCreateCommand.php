<?php

declare(strict_types=1);

namespace EmberNet\Auth\Command;

use EmberNet\Auth\Entity\User;
use EmberNet\Auth\Enum\UserRole;
use EmberNet\Auth\Exception\PersistenceException;
use EmberNet\Auth\Repository\UserRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'embernet:auth:user:create',
    description: 'Creates a new user.'
)]
class UserCreateCommand extends Command
{
    public function __construct(
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    public function __invoke(
        InputInterface $input,
        OutputInterface $output,

        #[Argument('Username')]
        string $username,

        #[Argument('Email address')]
        string $email,

        #[Argument('Password (plain text, will be hashed)')]
        string $password,

        #[Option(description: 'Role (ROLE_USER or ROLE_ADMIN)')]
        string $role = 'ROLE_USER'
    ): int {
        $io = new SymfonyStyle($input, $output);

        $userRole = UserRole::tryFrom($role);
        if ($userRole === null) {
            $io->error('Invalid role. Valid values: ' . implode(', ', array_column(UserRole::cases(), 'value')));
            return Command::FAILURE;
        }

        if ($this->userRepository->findByUsername($username) !== null) {
            $io->error("Username '{$username}' already exists.");
            return Command::FAILURE;
        }

        if ($this->userRepository->findByEmail($email) !== null) {
            $io->error("Email '{$email}' already exists.");
            return Command::FAILURE;
        }

        $user = new User();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $user->setRoles([$userRole]);

        try {
            $this->userRepository->save($user);
            $io->success("User '{$username}' created successfully.");
            return Command::SUCCESS;
        } catch (PersistenceException $e) {
            $io->error('Error: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
