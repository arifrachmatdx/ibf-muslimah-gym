<?php

namespace App\Console\Commands;

use App\Services\TrainerFeedbackService;
use Illuminate\Console\Command;

class SyncWorkoutLifecycleCommand extends Command
{
    protected $signature = 'workouts:sync-lifecycle';

    protected $description = 'Mulai/akhiri sesi latihan otomatis dan tandai tidak hadir 15 menit setelah jam selesai jika tanpa feedback/progress';

    public function handle(TrainerFeedbackService $service): int
    {
        $count = $service->syncDueSessions();

        $this->info("Disinkronkan {$count} sesi.");

        return self::SUCCESS;
    }
}
