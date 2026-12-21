<?php

namespace App\Console\Commands;

use App\Domain\Publishing\Actions\PurgeRemovedMedia;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('media:purge')]
#[Description('Delete library images removed more than 30 seconds ago (the Undo window has closed)')]
class PurgeMedia extends Command
{
    public function handle(PurgeRemovedMedia $purge): int
    {
        $this->info('Purged '.$purge->handle().' image(s).');

        return self::SUCCESS;
    }
}
