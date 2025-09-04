<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\TagRepository;
use App\Message\TranslateTagMessage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand('app:translate-missing-tags')]
final class TranslateMissingTagsCommand extends Command
{
    /**
     * @param string[] $supportedLocales
     */
    public function __construct(
        private readonly TagRepository $tags,
        private readonly MessageBusInterface $bus,
        private readonly array $supportedLocales,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach ($this->tags->findAll() as $tag) {
            $existing = array_map(fn($t) => $t->getLocale(), $tag->getTranslations()->toArray());
            $missing = array_diff($this->supportedLocales, $existing, [$tag->getSourceLocale()]);
            if ($missing) {
                $this->bus->dispatch(new TranslateTagMessage($tag->getId(), array_values($missing)));
            }
        }
        return Command::SUCCESS;
    }
}
