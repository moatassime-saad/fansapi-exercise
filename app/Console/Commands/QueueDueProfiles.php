<?php

namespace App\Console\Commands;

use App\Jobs\RefreshProfileJob;
use App\Models\Profile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('profiles:queue-due')]
#[Description('Queue one refresh job for each profile that is due')]
class QueueDueProfiles extends Command
{
    // The most profiles one run can queue. The rest waits for the next minute.
    public const BATCH = 500;

    /**
     * The scheduler runs this every minute.
     */
    public function handle(): void
    {
        // Due, with no pending job, the oldest first. Only the ids are loaded, to keep the memory low.
        $profiles = Profile::due()->unclaimed()->orderBy('next_refresh_at')->limit(self::BATCH)->get(['id']);

        $queued = 0;

        foreach ($profiles as $profile) {
            // The claim fails when a job was queued for this profile a moment ago.
            if ($profile->claim()) {
                RefreshProfileJob::dispatch($profile->id);
                $queued++;
            }
        }

        Log::channel('refresh')->info("scheduler queued {$queued} due profiles");

        $this->info("Queued {$queued} due profiles.");
    }
}
