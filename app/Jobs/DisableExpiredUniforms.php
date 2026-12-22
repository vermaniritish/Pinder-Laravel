<?php

namespace App\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DisableExpiredUniforms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Timezone used to decide what "today" is. Kept in step with the scheduler.
     */
    const TIMEZONE = 'Europe/London';

    /**
     * Set status = 0 on every uniform whose disable_date is today.
     *
     * @return void
     */
    public function handle()
    {
        $today = Carbon::now(self::TIMEZONE)->toDateString();

        $affected = DB::table('products')
            ->where('is_uniform', 1)
            ->where('status', 1)
            ->whereDate('disable_date', $today)
            ->update([
                'status' => 0,
                'modified' => date('Y-m-d H:i:s'),
            ]);

        Log::info("DisableExpiredUniforms: disabled {$affected} uniform(s) with disable_date {$today}.");
    }
}
