<?php

namespace App\Console\Commands;

use App\Services\Skills\TaxonomySynchronizer;
use Illuminate\Console\Command;

class SyncTaxonomy extends Command
{
    protected $signature = 'gmtj:taxonomy:sync';

    protected $description = 'Create or update skills from the shipped role templates';

    public function handle(TaxonomySynchronizer $synchronizer): int
    {
        $count = $synchronizer->sync();
        $this->info("Taxonomy synchronised: {$count} skills.");

        return self::SUCCESS;
    }
}
