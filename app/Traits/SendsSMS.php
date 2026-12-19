<?php

namespace App\Traits;

use Illuminate\Support\Facades\Http;

trait SendsSMS
{
    protected $smsApiUrl = '';
    protected $smsApiKey = '';

    public function __construct()
    {
        $this->smsApiUrl = (string) env('SMS_GATEWAY_URL', '');
        $this->smsApiKey = (string) env('SMS_GATEWAY_API_KEY', '');
    }

    public function sendSms($number, $message, $senderId, $type = 'text', $label = 'transactional')
    {
        if ($this->smsApiUrl === '' || $this->smsApiKey === '') {
            return ['error' => 'SMS gateway is not configured'];
        }

        try {
            $response = Http::get($this->smsApiUrl, [
                'api_key' => $this->smsApiKey,
                'type' => $type,
                'contacts' => $number,
                'senderid' => $senderId,
                'msg' => urlencode($message),
                'label' => $label,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return ['error' => $response->body()];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public function checkSmsBalance()
    {
        if ($this->smsApiUrl === '' || $this->smsApiKey === '') {
            return ['error' => 'SMS gateway is not configured'];
        }

        try {
            $response = Http::get($this->smsApiUrl, [
                'api_key' => $this->smsApiKey,
                'type' => 'balance',
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return ['error' => $response->body()];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
}
