<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SmsSmartAddonSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $keyName = 'sms_smart';
        $settingsType = 'sms_config';

        $default = [
            'status' => 0,
            'username' => '',
            'password' => '',
            'sendername' => 'X Ride',
            'otp_template' => 'مرحبا بكم في X Ride برجاء استخدام #OTP# لتسجيل الدخول',
            'url' => 'https://smssmartegypt.com/sms/api/',
        ];

        // إذا مش production، خلي القيم التجريبية
        if (!app()->environment('production')) {
            $default['status'] = 1;
            $default['username'] = 'Wefh2EFB';
            $default['password'] = 'Wasset2025$$';
            $default['url'] = 'https://smssmartegypt.com/sms/api/';
        }

        // تحقق إذا موجود السطر بالفعل
        $existing = DB::table('addon_settings')
            ->where('key_name', $keyName)
            ->where('settings_type', $settingsType)
            ->first();

        if ($existing) {
            // لو موجود، عمل update
            DB::table('addon_settings')->where('id', $existing->id)->update([
                'test_values' => json_encode($default),
                'live_values' => json_encode($default),
                'updated_at' => now(),
            ]);
        } else {
            // لو مش موجود، عمل insert مع توليد UUID تلقائي
            DB::table('addon_settings')->insert([
                'id' => Str::uuid(), // توليد UUID تلقائي
                'key_name' => $keyName,
                'settings_type' => $settingsType,
                'test_values' => json_encode($default),
                'live_values' => json_encode($default),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
