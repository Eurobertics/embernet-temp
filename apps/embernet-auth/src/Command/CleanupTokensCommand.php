<?php

declare(strict_types=1);

namespace EmberNet\Auth\Command;

use EmberNet\Auth\Repository\RefreshTokenRepository;
use EmberNet\Auth\Repository\RevokedTokenRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'embernet:auth:cleanup',
    description: 'Removes expired and revoked tokens from the database.'
)]
class CleanupTokensCommand extends Command
{
    public function __construct(
        private RefreshTokenRepository $refreshTokenRepository,
        private RevokedTokenRepository $revokedTokenRepository
    ) {
        parent::__construct();
    }

    public function __invoke(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        $refreshDeleted = $this->refreshTokenRepository->deleteExpiredOrRevoked();
        $io->success("Deleted {$refreshDeleted} expired/revoked refresh token(s).");

        $revokedDeleted = $this->revokedTokenRepository->deleteExpired();
        $io->success("Deleted {$revokedDeleted} expired revoked token(s).");

        return Command::SUCCESS;
    }
}
