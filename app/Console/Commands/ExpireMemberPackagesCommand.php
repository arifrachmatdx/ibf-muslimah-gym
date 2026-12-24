<?php

namespace App\Console\Commands;

use App\Services\PackageExpiryService;
use Illuminate\Console\Command;

class ExpireMemberPackagesCommand extends Command
{
    protected $signature = 'packages:expire';

    protected $description = 'Nonaktifkan paket member yang masa aktifnya sudah habis dan backfill ends_at paket bulanan';

    public function handle(PackageExpiryService $expiry): int
    {
        $backfilled = $expiry->backfillMissingEndsAt();
        $expired = $expiry->expireDuePackages();

        $this->info("Backfill ends_at paket bulanan: {$backfilled}");
        $this->info("Paket kedaluwarsa: {$expired}");

        return self::SUCCESS;
    }
}
