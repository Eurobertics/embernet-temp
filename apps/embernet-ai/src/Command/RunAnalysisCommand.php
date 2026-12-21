<?php

namespace EmberNet\Ai\Command;

use EmberNet\Ai\Service\AnalysisService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'embernet:run-analysis',
    description: 'Starts an analysis run which involes the AI.'
)]
final class RunAnalysisCommand extends Command
{
    public function __construct(private readonly AnalysisService $analysisService)
    {
        parent::__construct();
    }

    public function __invoke(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $progressBar = new ProgressBar($output);
        $progressBar->setFormatDefinition('custom', ' %current%/%max% [%bar%] %message% %percent:3s%% ');
        $progressBar->setFormat('custom');

        $io->info("Starting new analysis...");
        $progressBar->start();

        $callback = function(?string $state = null) use ($progressBar) {
            if($state !== null) {
                $progressBar->setMessage($state);
            }
            $progressBar->advance();
        };

        $this->analysisService->runAnalysis($callback);

        $progressBar->finish();
        $io->writeln("");
        $io->info("Analysis finished.");

        return Command::SUCCESS;
    }
}
