<?php
/* Envío WhatsApp: Twilio simple con cURL */
function wpp_send($toE164, $text, &$error = null)
{
    if (!defined('WPP_ENABLED') || WPP_ENABLED !== true) {
        $error = 'WPP_DISABLED';
        return ['ok' => false, 'id' => null, 'error' => $error];
    }

    $sid   = WPP_SID;
    $token = WPP_TOKEN;
    $from  = WPP_FROM; // formato: whatsapp:+1XXXXXXXXXX
    $to    = (strpos($toE164, 'whatsapp:') === 0) ? $toE164 : ('whatsapp:' . $toE164);

    $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";
    $post = http_build_query([
        'From' => $from,
        'To'   => $to,
        'Body' => $text,
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $post,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => "{$sid}:{$token}",
        CURLOPT_TIMEOUT => 20,
    ]);
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($resp === false || $http >= 400) {
        $error = $err ?: "HTTP {$http} - {$resp}";
        return ['ok' => false, 'id' => null, 'error' => $error];
    }

    $json = @json_decode($resp, true);
    $sidMsg = $json['sid'] ?? null;
    return ['ok' => true, 'id' => $sidMsg, 'error' => null];
}
