<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\ImageTagger;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:analyze-image', description: 'Analyze an image and output tags')]
final class AnalyzeImageCommand extends Command
{
    public function __construct(private readonly ImageTagger $tagger)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('path', InputArgument::REQUIRED)
            ->addArgument('lang', InputArgument::OPTIONAL, 'Language', 'fr');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $tags = $this->tagger->analyze($input->getArgument('path'), $input->getArgument('lang'));
        $output->writeln(implode(', ', $tags));

        return Command::SUCCESS;
    }
}
