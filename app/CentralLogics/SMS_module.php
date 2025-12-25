<?php

namespace App\CentralLogics;

use Illuminate\Support\Facades\DB;
use Twilio\Rest\Client;
use Illuminate\Support\Facades\Http;

class SMS_module
{
    public static function send($receiver, $otp, $message = null)
    {
        $config = self::get_settings('sms_smart');
        if (isset($config) && ($config['status'] ?? 0) == 1) {
            return self::sms_smart($receiver, $otp);
        }
        $config = self::get_settings('twilio');
        if (isset($config) && $config['status'] == 1) {
            return self::twilio($receiver, $otp, $message);
        }

        $config = self::get_settings('nexmo');
        if (isset($config) && $config['status'] == 1) {
            return self::nexmo($receiver, $otp, $message);
        }

        $config = self::get_settings('2factor');
        if (isset($config) && $config['status'] == 1) {
            return self::two_factor($receiver, $otp, $message);
        }

        $config = self::get_settings('msg91');
        if (isset($config) && $config['status'] == 1) {
            return self::msg_91($receiver, $otp, $message);
        }
        $config = self::get_settings('alphanet_sms');
        if (isset($config) && $config['status'] == 1) {
            return self::alphanet_sms($receiver, $otp, $message);
        }

        return 'not_found';
    }

    public static function sms_smart($phone, $otp): string
    {

// dd('adfds');
        try {
            // Get the SMS configuration from database
            $row = \App\Models\Setting::where('key_name', 'sms_smart')
                ->where('settings_type', 'sms_config')
                ->first();
// dd($row);
            if (! $row) {
                \Log::warning('SMS Smart: Configuration not found in database.');

                return 'error';
            }

            if (! $row->is_active) {
                \Log::warning('SMS Smart: Gateway is not active.');

                return 'error';
            }

            // Determine which values to use based on mode
            $mode = $row->mode ?? 'live';
            $configData = ($mode === 'live') ? $row->live_values : $row->test_values;

            // Handle both array and JSON string cases
            if (is_string($configData)) {
                $config = json_decode($configData, true);
            } else {
                $config = $configData;
            }

            if (! $config || ! is_array($config)) {
                \Log::warning('SMS Smart: Invalid configuration data.');

                return 'error';
            }

            // Check if the gateway is enabled in config
            if (($config['status'] ?? 0) != 1) {
                \Log::warning('SMS Smart: Gateway status is disabled.');

                return 'error';
            }

            // Extract configuration values
            $username = $config['username'] ?? '';
            $password = $config['password'] ?? '';
            $sendername = $config['sendername'] ?? 'X Ride';
            $template = $config['otp_template'] ?? 'مرحبا بكم في X Ride برجاء استخدام #OTP# لتسجيل الدخول';
            $url = $config['url'] ?? 'https://smssmartegypt.com/sms/api/';
            // Validate required fields
            if (empty($username) || empty($password)) {
                \Log::warning('SMS Smart: Missing username or password.');

                return 'error';
            }

            // Prepare phone number and message
            $cleanPhone = ltrim((string) $phone, '+');
            $message = str_replace('#OTP#', (string) $otp, $template);

            // Send SMS via API
            $res = Http::get((string) $url, [
                'username' => $username,
                'password' => $password,
                'sendername' => $sendername,
                'message' => $message,
                'mobiles' => $cleanPhone,
            ]);

            $body = $res->json();

            // Check for success response
            if (is_array($body) && isset($body[0]['type']) && $body[0]['type'] === 'success') {
                \Log::info('SMS Smart: Message sent successfully', ['phone' => $cleanPhone]);

                return 'success';
            }

            \Log::warning('SMS Smart: API response indicates failure', [
                'http_status' => $res->status(),
                'body' => $res->body(),
                'phone' => $cleanPhone,
            ]);

            return 'error';

        } catch (\Throwable $e) {
            \Log::error('SMS Smart: Exception occurred', [
                'error' => $e->getMessage(),
            ]);

            return 'error';
        }
    }

    public static function twilio($receiver, $otp, $message = null): string
    {
        $config = self::get_settings('twilio');
        $response = 'error';
        if (isset($config) && $config['status'] == 1) {
            if ($message == null) {
                $message = str_replace('#OTP#', $otp, $config['otp_template']);
            }
            $sid = $config['sid'];
            $token = $config['token'];
            try {
                $twilio = new Client($sid, $token);
                $twilio->messages
                    ->create($receiver, // to
                        [
                            'messagingServiceSid' => $config['messaging_service_sid'],
                            'body' => $message,
                        ]
                    );
                $response = 'success';
            } catch (\Exception $exception) {
                $response = 'error';
            }
        }

        return $response;
    }

    public static function nexmo($receiver, $otp, $message = null): string
    {
        $config = self::get_settings('nexmo');
        $response = 'error';
        if (isset($config) && $config['status'] == 1) {
            if ($message == null) {
                $message = str_replace('#OTP#', $otp, $config['otp_template']);
            }
            try {
                $ch = curl_init();

                curl_setopt($ch, CURLOPT_URL, 'https://rest.nexmo.com/sms/json');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, 'from='.$config['from'].'&text='.$message.'&to='.$receiver.'&api_key='.$config['api_key'].'&api_secret='.$config['api_secret']);

                $headers = [];
                $headers[] = 'Content-Type: application/x-www-form-urlencoded';
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

                $result = curl_exec($ch);
                if (curl_errno($ch)) {
                    echo 'Error:'.curl_error($ch);
                }
                curl_close($ch);
                $response = 'success';
            } catch (\Exception $exception) {
                $response = 'error';
            }
        }

        return $response;
    }

    public static function two_factor($receiver, $otp, $message = null): string
    {
        $config = self::get_settings('2factor');
        $response = 'error';
        if (isset($config) && $config['status'] == 1) {
            $api_key = $config['api_key'];
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => 'https://2factor.in/API/V1/'.$api_key.'/SMS/'.$receiver.'/'.$otp.'/OTP1'.'',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
            ]);
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);

            if (! $err) {
                $response = 'success';
            } else {
                $response = 'error';
            }
        }

        return $response;
    }

    public static function msg_91($receiver, $otp, $message = null): string
    {
        $config = self::get_settings('msg91');
        $response = 'error';
        if (isset($config) && $config['status'] == 1) {
            $receiver = str_replace('+', '', $receiver);
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => 'https://api.msg91.com/api/v5/otp?template_id='.$config['template_id'].'&mobile='.$receiver.'&authkey='.$config['auth_key'].'',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_POSTFIELDS => "{\"OTP\":\"$otp\"}",
                CURLOPT_HTTPHEADER => [
                    'content-type: application/json',
                ],
            ]);
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);
            if (! $err) {
                $response = 'success';
            } else {
                $response = 'error';
            }
        }

        return $response;
    }

    public static function alphanet_sms($receiver, $otp, $message = null): string
    {
        $config = self::get_settings('alphanet_sms');
        $response = 'error';
        if (isset($config) && $config['status'] == 1) {
            if ($message == null) {
                $message = str_replace('#OTP#', $otp, $config['otp_template']);
            }

            $receiver = str_replace('+', '', $receiver);
            $api_key = $config['api_key'];
            $sender_id = $config['sender_id'] ?? null;

            $postfields = [
                'api_key' => $api_key,
                'msg' => $message,
                'to' => $receiver,
            ];

            if ($sender_id) {
                $postfields['sender_id'] = $sender_id;
            }

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => 'https://api.sms.net.bd/sendsms',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $postfields,
            ]);

            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);

            if ((int) data_get(json_decode($response, true), 'error') === 0) {
                $response = 'success';
            } else {
                $response = 'error';
            }
        }

        return $response;
    }

    public static function get_settings($name)
    {
        $config = DB::table('addon_settings')->where('key_name', $name)
            ->where('settings_type', 'sms_config')->first();

        if (isset($config) && ! is_null($config->live_values)) {
            return json_decode($config->live_values, true);
        }

        return null;
    }
}
