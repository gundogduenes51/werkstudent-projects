<?php
/**
 * simple Klasse für einen Slack Webhook
 *
 * Die Webhook-URL wird nicht im Code hinterlegt (siehe LifKwFinder_Settings::getWebHookUrl()).
 *
 * usage:
 *
 * $slack = new SlackWebhook($webhookUrl);
 * $slack->sendSimple('Testnachricht');
 */



class SlackWebhook
{
  private string $webhookUrl;

  public function __construct(string $webhookUrl)
  {
    $this->webhookUrl = $webhookUrl;
  }

    private function post(array $payload): bool
    {
        $json = json_encode($payload);

        // --- FALLBACK: Falls cURL nicht installiert ist ---
        if (!function_exists('curl_init')) {
            $options = [
                'http' => [
                    'method'  => 'POST',
                    'header'  => "Content-type: application/json\r\n" .
                        "Content-Length: " . strlen($json) . "\r\n",
                    'content' => $json,
                    'ignore_errors' => true // Um den Status Code abrufen zu können
                ]
            ];
            $context = stream_context_create($options);
            $result = file_get_contents($this->webhookUrl, false, $context);

            // HTTP Status Code Prüfung
            if (isset($http_response_header)) {
                preg_match('{HTTP\/\S*\s(\d{3})}', $http_response_header[0], $matches);
                $status = (int) $matches[1];
                return $status === 200;
            }
            return false;
        }

        // --- STANDARD: cURL Verwendung ---
        $ch = curl_init($this->webhookUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($json)
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $status === 200;
    }

  // ------------------------------------------------------------
  // 1. Einfache Nachricht (Text / Markdown)
  // ------------------------------------------------------------
  public function sendSimple(string $message): bool
  {
    return $this->post([
      'text' => $message
    ]);
  }

  // ------------------------------------------------------------
  // 2. Attachment (farbiger Rahmen / Box)
  // ------------------------------------------------------------
  public function sendAttachment(string $title, string $text, string $color = '#36a64f'): bool
  {
    return $this->post([
      'attachments' => [
        [
          'color' => $color,
          'title' => $title,
          'text'  => $text
        ]
      ]
    ]);
  }

  // ------------------------------------------------------------
  // 3. Block Kit Nachricht (visuell am stärksten)
  // ------------------------------------------------------------
  public function sendBlock(string $headline, string $body): bool
  {
    return $this->post([
      'blocks' => [
        [
          'type' => 'header',
          'text' => [
            'type' => 'plain_text',
            'text' => $headline
          ]
        ],
        [
          'type' => 'section',
          'text' => [
            'type' => 'mrkdwn',
            'text' => $body
          ]
        ],
        [
          'type' => 'divider'
        ]
      ]
    ]);
  }
}