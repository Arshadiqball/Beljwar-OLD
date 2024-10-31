<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected $client;
    protected $apiUrl;
    protected $token;

    public function __construct()
    {
        $this->client = new Client();
        $this->apiUrl = env('WHATSAPP_URL'); 
        $this->token = env('WHATSAPP_KEY'); 
    }

    public function sendMessage($phoneNumber, $message)
    {
        $url = $this->apiUrl . '/v1/messages';

        $data = [
            'phone' => $phoneNumber,
            'message' => $message,
        ];

        $title = "Beljwar";
        if ($title) {
            $data['title'] = $title;
        }

        $imageUrl = "https://dxbitprojects.com/beljwar/public/Beljwarlogo.png";
        if ($imageUrl) {
            $data['image'] = [
                'url' => $imageUrl,
                'caption' => $message 
            ];
        }

        try {
            $response = $this->client->post($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->token,
                    'Content-Type' => 'application/json',
                ],
                'json' => $data,
            ]);
        
            return json_decode($response->getBody()->getContents(), true);
        
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            if ($e->hasResponse()) {
                $errorResponse = $e->getResponse()->getBody()->getContents();
                $statusCode = $e->getResponse()->getStatusCode();
                Log::error('Request failed with status ' . $statusCode . ': ' . $errorResponse);
        
                return [
                    'error' => 'Unable to send message',
                    'message' => $errorResponse,
                    'status' => $statusCode,
                ];
            } else {
                return [
                    'error' => 'Unable to send message',
                    'message' => $e->getMessage(),
                ];
            }
        } catch (\Exception $e) {
            return [
                'error' => 'Unable to send message',
                'message' => $e->getMessage(),
            ];
        }    
    }
}
