<?php
/**
 * Tiny SMTP sender (Gmail over SSL, port 465). No libraries needed.
 * Returns true on success, false on any failure (the reason is written to the PHP error log).
 */
function smtp_send(array $smtp, string $to, string $subject, string $body, string $replyTo = ""): bool {
  $host = $smtp["host"] ?? "smtp.gmail.com";
  $port = (int)($smtp["port"] ?? 465);
  $user = trim((string)($smtp["user"] ?? ""));
  $pass = str_replace(" ", "", (string)($smtp["pass"] ?? "")); // Google shows the app password with spaces
  if ($user === "" || $pass === "" || $to === "") return false;

  $fp = @stream_socket_client("ssl://" . $host . ":" . $port, $errno, $errstr, 15);
  if (!$fp) { error_log("SMTP connect failed: $errstr ($errno)"); return false; }
  stream_set_timeout($fp, 15);

  $read = function () use ($fp): string {
    $r = "";
    while (($l = fgets($fp, 515)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === " ") break; }
    return $r;
  };
  $fail = "";
  $send = function (string $line, string $expect) use ($fp, $read, &$fail): bool {
    fwrite($fp, $line . "\r\n");
    $r = $read();
    if (strpos($r, $expect) !== 0) { $fail = trim($r); return false; }
    return true;
  };

  $ok = strpos($read(), "220") === 0
     && $send("EHLO localhost", "250")
     && $send("AUTH LOGIN", "334")
     && $send(base64_encode($user), "334")
     && $send(base64_encode($pass), "235")
     && $send("MAIL FROM:<" . $user . ">", "250")
     && $send("RCPT TO:<" . $to . ">", "250")
     && $send("DATA", "354");

  if ($ok) {
    $headers = [
      "Date: " . date("r"),
      "From: DOi PC Website <" . $user . ">",
      "To: <" . $to . ">",
      "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
      "MIME-Version: 1.0",
      "Content-Type: text/plain; charset=UTF-8",
      "Content-Transfer-Encoding: 8bit",
    ];
    if ($replyTo !== "" && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $headers[] = "Reply-To: <" . $replyTo . ">";
    $text = preg_replace("/^\./m", "..", str_replace(["\r\n", "\r"], "\n", $body));
    $msg = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $text);
    $ok = $send($msg . "\r\n.", "250");
  }
  if (!$ok) error_log("SMTP send failed: " . $fail);
  @fwrite($fp, "QUIT\r\n");
  fclose($fp);
  return $ok;
}
