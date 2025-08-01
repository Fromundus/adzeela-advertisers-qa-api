<?php

namespace App\Console\Commands;

use App\Models\TvScreen;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckInactiveTvScreens extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-inactive-tv-screens';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $threeMinutesAgo = Carbon::now()->subMinutes(3);

        TvScreen::where('status', "1")
            ->where('last_active_datetime', '<', $threeMinutesAgo)
            ->update(['status' => "0"]);

        $this->info('Inactive tv screen checked and updated.');

        return 0;
    }
}
