<?php
require_once 'config.php';

function verifyRecaptcha($token, $expectedAction = '')
{
    if (!RECAPTCHA_ENABLED) {
        return [
            'success' => true,
            'message' => 'reCAPTCHA disabled'
        ];
    }

    if (empty($token)) {
        return [
            'success' => false,
            'message' => 'Missing reCAPTCHA token.'
        ];
    }

    $postData = http_build_query([
        'secret' => RECAPTCHA_SECRET_KEY,
        'response' => $token
    ]);

    if (!function_exists('curl_init')) {
        return [
            'success' => false,
            'message' => 'cURL is not enabled in PHP.'
        ];
    }

    $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);

        return [
            'success' => false,
            'message' => 'Could not contact reCAPTCHA verification server: ' . $error
        ];
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        return [
            'success' => false,
            'message' => 'reCAPTCHA server returned HTTP ' . $httpCode
        ];
    }

    $result = json_decode($response, true);

    if (!$result || empty($result['success'])) {
        return [
            'success' => false,
            'message' => 'reCAPTCHA verification failed.'
        ];
    }

    if (!empty($expectedAction) && isset($result['action']) && $result['action'] !== $expectedAction) {
        return [
            'success' => false,
            'message' => 'reCAPTCHA action mismatch.'
        ];
    }

    if (isset($result['score']) && $result['score'] < 0.3) {
        return [
            'success' => false,
            'message' => 'reCAPTCHA score too low.'
        ];
    }

    return [
        'success' => true,
        'message' => 'reCAPTCHA verified.'
    ];
}