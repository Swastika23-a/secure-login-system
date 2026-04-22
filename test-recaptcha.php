<?php
session_start();

$siteKey = "6LeGp3IrAAAAAIibNNCnluHQiOP1Qh_wkXX2xSr9";
$secretKey = "6LeGp3IrAAAAAJ18Q_ygKcN6N6Ch-fSdaI7OaPlW";

echo "<h2>reCAPTCHA Test</h2>";
echo "<p><strong>Site Key:</strong> " . htmlspecialchars($siteKey) . "</p>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recaptchaToken = $_POST['g-recaptcha-response'] ?? '';

    if (empty($recaptchaToken)) {
        echo "<p style='color:red;'>❌ No reCAPTCHA token received</p>";
    } else {
        echo "<p style='color:green;'>✅ Token received: " . htmlspecialchars(substr($recaptchaToken, 0, 20)) . "...</p>";

        $postData = http_build_query([
            'secret' => $secretKey,
            'response' => $recaptchaToken
        ]);

        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);

        if ($response === false) {
            echo "<p style='color:red;'>❌ cURL error: " . htmlspecialchars(curl_error($ch)) . "</p>";
        } else {
            $result = json_decode($response, true);

            echo "<p><strong>reCAPTCHA Response:</strong></p>";
            echo "<pre>" . htmlspecialchars(print_r($result, true)) . "</pre>";

            if (!empty($result['success'])) {
                echo "<p style='color:green;'>✅ reCAPTCHA verification successful!</p>";
                echo "<p><strong>Score:</strong> " . htmlspecialchars((string)($result['score'] ?? 'N/A')) . "</p>";
                echo "<p><strong>Action:</strong> " . htmlspecialchars((string)($result['action'] ?? 'N/A')) . "</p>";
            } else {
                echo "<p style='color:red;'>❌ reCAPTCHA verification failed!</p>";
                echo "<p><strong>Error codes:</strong> " . htmlspecialchars(implode(', ', $result['error-codes'] ?? [])) . "</p>";
            }
        }

        curl_close($ch);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>reCAPTCHA Test</title>
    <script src="https://www.google.com/recaptcha/api.js?render=<?php echo htmlspecialchars($siteKey, ENT_QUOTES, 'UTF-8'); ?>"></script>
</head>
<body>
    <form method="POST" id="testForm">
        <input type="hidden" id="g-recaptcha-response" name="g-recaptcha-response">
        <button type="submit">Test reCAPTCHA</button>
    </form>

    <script>
        document.getElementById('testForm').addEventListener('submit', function(e) {
            e.preventDefault();

            grecaptcha.ready(function() {
                grecaptcha.execute('<?php echo htmlspecialchars($siteKey, ENT_QUOTES, 'UTF-8'); ?>', {action: 'test'})
                .then(function(token) {
                    document.getElementById('g-recaptcha-response').value = token;
                    document.getElementById('testForm').submit();
                });
            });
        });
    </script>
</body>
</html>