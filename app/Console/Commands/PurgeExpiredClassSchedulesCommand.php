<?php

namespace App\Console\Commands;

use App\Services\ClassScheduleLifecycleService;
use Illuminate\Console\Command;

class PurgeExpiredClassSchedulesCommand extends Command
{
    protected $signature = 'schedules:purge-expired';

    protected $description = 'Hapus jadwal kelas yang periodenya sudah lewat dan beri tahu admin';

    public function handle(ClassScheduleLifecycleService $lifecycle): int
    {
        $result = $lifecycle->purgeExpiredAndNotify();

        $this->info("Jadwal kedaluwarsa dihapus: {$result['purged']}");
        $this->info("Duplikat aktif dihapus: {$result['duplicates_removed']}");

        if ($result['types'] !== []) {
            $this->comment('Program yang perlu jadwal baru: '.implode(', ', $result['types']));
        }

        return self::SUCCESS;
    }
}
