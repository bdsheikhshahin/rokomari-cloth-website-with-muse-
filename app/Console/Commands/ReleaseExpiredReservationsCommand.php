<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

/** Release (delete) all expired product reservations. Scheduled every 5 minutes. */
class ReleaseExpiredReservationsCommand extends Command
{
    protected $signature = 'reservations:release-expired';

    protected $description = 'Release expired product reservations';

    public function handle(ReservationService $reservations): int
    {
        $released = $reservations->releaseExpired();

        $this->info("Released {$released} expired reservation(s).");

        return self::SUCCESS;
    }
}
