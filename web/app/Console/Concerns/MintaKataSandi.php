<?php

namespace App\Console\Concerns;

use Illuminate\Console\Command;
use Symfony\Component\Console\Question\Question;

trait MintaKataSandi
{
    private function rahasia(Command $command, string $label): string
    {
        $pertanyaan = (new Question($label))->setHidden(true)->setHiddenFallback(false)->setTrimmable(false);

        return rtrim((string) $command->getOutput()->askQuestion($pertanyaan), "\r\n");
    }
}
