<?php
function send_mail_simple(string $to, string $subject, string $body): bool {
  $from = 'AAFC Uniforms <no-reply@430uniforms.com>'; // change if needed
  $headers = "From: {$from}\r\n";
  $headers .= "Reply-To: {$from}\r\n";
  $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
  return @mail($to, $subject, $body, $headers);
}

function send_request_receipt_email(string $to, int $requestId, $cadetId, string $item, string $size, int $qty, string $statusLink): bool {
  $subject = "AAFC Uniform Request Receipt (#{$requestId})";
  $body =
"Thanks — your uniform request has been received.\n\n" .
"Request ID: {$requestId}\n" .
"Cadet ID: {$cadetId}\n" .
"Item: {$item}\n" .
"Size: {$size}\n" .
"Quantity: {$qty}\n" .
"Status: Pending\n\n" .
"Track your request here:\n{$statusLink}\n\n" .
"AAFC Uniforms\n";
  return send_mail_simple($to, $subject, $body);
}

function send_request_status_update_email(string $to, int $requestId, $cadetId, string $item, string $size, int $qty, string $status, string $statusLink): bool {
  $subject = "AAFC Uniform Request Update (#{$requestId})";
  $body =
"Update on your uniform request.\n\n" .
"Request ID: {$requestId}\n" .
"Cadet ID: {$cadetId}\n" .
"Item: {$item}\n" .
"Size: {$size}\n" .
"Quantity: {$qty}\n" .
"New Status: " . strtoupper($status) . "\n\n" .
"View live status:\n{$statusLink}\n\n" .
"AAFC Uniforms\n";
  return send_mail_simple($to, $subject, $body);
}
?>