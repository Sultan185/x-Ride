<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\CentralLogics\Helpers;

class DebugPush extends Command
{
    protected $signature = 'app:debug-push';
    protected $description = 'Debug Firebase Push Notification Credentials';

    public function handle()
    {
        $data = Helpers::get_business_settings('push_notification_service_file_content');
        dd($data); // dump and die
    }
}
