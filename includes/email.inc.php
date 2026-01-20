<?php

declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT']. "/vendor/autoload.php"; 
use GuzzleHttp\Client;

//Brevo
function sendEmail(string $toEmail, string $fromEmail, string $fromName, string $subject, string $content, array $attachmentFilePaths=[]) {

    $client = new Client();

    $env = require dirname(dirname(__DIR__))."/config/env.php";
    $apiKey = $env["BREVO_KEY"]; 
    $url = 'https://api.brevo.com/v3/smtp/email'; 

    $body = [
        "sender" => ["email" => $fromEmail, "name" => $fromName], 
        "to" => [["email" => $toEmail]], 
        "subject" => $subject, 
        "htmlContent" => $content 
    ];

    // Add attachments if provided
    if (!empty($attachmentFilePaths)) {
        $attachments = [];
        foreach ($attachmentFilePaths as $filePath) {
            if (file_exists($filePath)) {
                $fileContent = file_get_contents($filePath);
                $base64Content = base64_encode($fileContent);
                $fileName = basename($filePath);
                
                $attachments[] = [
                    "content" => $base64Content,
                    "name" => $fileName 
                ];
            } else {
                error_log("Attachment file not found: $filePath");
            }
        }
        
        if (!empty($attachments)) {
            $body["attachment"] = $attachments; 
        }
    }

    try {
        $response = $client->post($url, [
            'headers' => [
                'api-key' => $apiKey, 
                'Content-Type'  => 'application/json'
            ],
            'json' => $body
        ]);

    $statusCode = $response->getStatusCode();
    $responseBody = $response->getBody()->getContents();
    
    error_log("Brevo Status Code: " . $statusCode);
    error_log("Brevo Response: " . $responseBody);


        return in_array($response->getStatusCode(), [200, 201]); // Changed from 202
    } catch (Exception $e) {
        error_log("Brevo API Error: " . $e->getMessage());
        return false;
    }
}

//sendgrid
/*function sendEmail(string $toEmail, string $fromEmail, string $fromName, string $subject, string $content, array $attachmentFilePaths=[]) {

    $client = new Client();

    $env = require dirname(dirname(__DIR__))."/config/env.php";
    $apiKey = $env["SENDGRID_KEY"]; 
    $url = 'https://api.sendgrid.com/v3/mail/send';

    $body = [
        "personalizations" => [[
            "to" => [["email" => $toEmail]],
            "subject" => $subject
        ]],
        "from" => ["email" => $fromEmail, "name" => $fromName],
        "content" => [[
            "type" => "text/html",
            "value" => $content
        ]]
    ];

    // Add attachments if provided
    if (!empty($attachmentFilePaths)) {
        $attachments = [];
        foreach ($attachmentFilePaths as $filePath) {
            if (file_exists($filePath)) {
                $fileContent = file_get_contents($filePath);
                $base64Content = base64_encode($fileContent);
                $fileName = basename($filePath);
                
                $attachments[] = [
                    "content" => $base64Content,
                    "filename" => $fileName,
                    "type" => mime_content_type($filePath),
                    "disposition" => "attachment"
                ];
            } else {
                error_log("Attachment file not found: $filePath");
            }
        }
        
        if (!empty($attachments)) {
            $body["attachments"] = $attachments;
        }
    }

    try {
        $response = $client->post($url, [
            'headers' => [
                'Authorization' => "Bearer $apiKey",
                'Content-Type'  => 'application/json'
            ],
            'json' => $body
        ]);

        return $response->getStatusCode() === 202;
    } catch (Exception $e) {
        error_log("SendGrid API Error: " . $e->getMessage());
        return false;
    }
}*/

