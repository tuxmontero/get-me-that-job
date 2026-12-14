<?php

namespace App\Console\Commands;

use App\Services\Exams\ExamTaxonomySynchronizer;
use Illuminate\Console\Command;

class SyncExamTopics extends Command
{
    protected $signature = 'gmtj:exam-topics:sync';

    protected $description = 'Create or update exam topics from the skills taxonomy';

    public function handle(ExamTaxonomySynchronizer $synchronizer): int
    {
        $count = $synchronizer->sync();
        $this->info("Exam topics synchronised: {$count}.");

        return self::SUCCESS;
    }
}
