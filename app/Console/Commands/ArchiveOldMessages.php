<?php

namespace App\Console\Commands;

use App\Services\MessageService;
use Illuminate\Console\Command;

class ArchiveOldMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'messages:archive {--days=365 : Number of days old messages to archive}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Archive old messages to improve performance';

    /**
     * Execute the console command.
     */
    public function handle(MessageService $messageService)
    {
        $days = (int) $this->option('days');
        
        $this->info("Archiving messages older than {$days} days...");
        
        $archivedCount = $messageService->archiveOldMessages($days);
        
        $this->info("Successfully archived {$archivedCount} messages.");
        
        return Command::SUCCESS;
    }
}
