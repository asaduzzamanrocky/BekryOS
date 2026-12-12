<?php

namespace App\Sms;

use App\Enums\SmsStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BulkSmsBdDriver implements SmsGateway
{
    private const URL = 'https://bulksmsbd.net/api/smsapi';

    private const SUBMITTED = 202;

    public function __construct(
        #[\SensitiveParameter] private readonly string $apiKey,
        private readonly string $senderId,
    ) {}

    public function send(string $to, string $message): SmsResult
    {
        try {
            // In the body, not the address, so the key stays out of access logs.
            $response = Http::asForm()->acceptJson()->timeout(15)->post(self::URL, [
                'api_key' => $this->apiKey,
                'type' => 'text',
                'number' => $to,
                'senderid' => $this->senderId,
                'message' => $message,
            ]);
        } catch (ConnectionException) {
            return new SmsResult(SmsStatus::Failed, 'Could not reach BulkSMSBD.');
        }

        // Anything that is not their "submitted" answer counts as a failure.
        $code = $response->json('response_code');
        $accepted = $response->successful() && (int) $code === self::SUBMITTED;
        $text = $response->json($accepted ? 'success_message' : 'error_message');
        $summary = trim((is_scalar($code) ? $code : 'HTTP '.$response->status()).' '.(is_string($text) ? $text : ''));

        if ($this->apiKey !== '') {
            $summary = str_replace($this->apiKey, '[hidden]', $summary);
        }

        return new SmsResult(
            $accepted ? SmsStatus::Sent : SmsStatus::Failed,
            Str::limit($summary, 450),
        );
    }
}
