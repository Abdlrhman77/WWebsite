<?php
// save_log.php
function save_email_log($data) {
    $log_file = 'email_logs.txt';
    
    // إضافة طابع زمني
    $log_entry = date('Y-m-d H:i:s') . " | ";
    $log_entry .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . " | ";
    $log_entry .= "Name: " . $data['name'] . " | ";
    $log_entry .= "Email: " . $data['email'] . " | ";
    $log_entry .= "Subject: " . $data['subject'] . " | ";
    $log_entry .= "Message: " . substr($data['message'], 0, 100) . "...\n";
    $log_entry .= str_repeat("-", 80) . "\n";
    
    // حفظ في الملف
    file_put_contents($log_file, $log_entry, FILE_APPEND);
    
    // حماية الملف
    chmod($log_file, 0644);
}


save_email_log([
    'name' => $name,
    'email' => $email,
    'subject' => $subject,
    'message' => $message
]);