<?php
namespace App\Command;

use App\Message\GenerateTagsForDirectory;
use App\Message\GenerateTagsForImage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'app:images:tag',
    description: 'Dispatch image tagging jobs for a file or a directory'
)]
class GenerateImageTagsCommand extends Command
{
    public function __construct(private readonly MessageBusInterface $bus)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('path', InputArgument::REQUIRED, 'Image file or directory')
            ->addOption('no-recursive', null, InputOption::VALUE_NONE, 'Do not recurse when path is a directory');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io    = new SymfonyStyle($input, $output);
        $path  = (string)$input->getArgument('path');
        $recur = !$input->getOption('no-recursive');

        if (!file_exists($path)) {
            $io->error("Path not found: {$path}");
            return Command::FAILURE;
        }

        if (is_dir($path)) {
            $this->bus->dispatch(new GenerateTagsForDirectory($path, $recur));
            $io->success("Dispatched directory: {$path}".($recur ? ' (recursive)' : ''));
        } else {
            $this->bus->dispatch(new GenerateTagsForImage($path));
            $io->success("Dispatched file: {$path}");
        }

        return Command::SUCCESS;
    }
}
