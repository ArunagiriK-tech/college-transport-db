<?php
// Copy this file to sms_config.php and enter your own Twilio credentials.

define('TWILIO_ACCOUNT_SID', 'YOUR_TWILIO_ACCOUNT_SID');
define('TWILIO_AUTH_TOKEN', 'YOUR_TWILIO_AUTH_TOKEN');
define('TWILIO_PHONE_NUMBER', 'YOUR_TWILIO_PHONE_NUMBER');
define('ADMIN_PHONE', 'YOUR_ADMIN_PHONE');

// Keep true while testing. Set false only when ready to send real SMS.
define('SMS_TEST_MODE', true);

// Format phone numbers.
function formatPhoneNumber($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);

    if (substr($phone, 0, 1) === '0') {
        $phone = '91' . substr($phone, 1);
    }

    if (substr($phone, 0, 1) !== '+') {
        $phone = '+' . $phone;
    }

    return $phone;
}

// Log SMS activity.
function logSMS($to, $message, $status, $sid = null) {
    $logFile = __DIR__ . '/../logs/sms_log.txt';
    $logDir = dirname($logFile);

    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $logEntry = sprintf(
        "[%s] TO: %s | STATUS: %s | SID: %s | MESSAGE: %s\n",
        date('Y-m-d H:i:s'),
        $to,
        $status,
        $sid ?? 'N/A',
        substr($message, 0, 100)
    );

    file_put_contents($logFile, $logEntry, FILE_APPEND);
}
?>