<?php
// Copy this file to config/config.php and fill in the real values. config.php is git-ignored.
return [
  'db'   => ['host' => 'localhost', 'name' => 'doi_pc_simple', 'user' => 'root', 'pass' => ''],
  'mail' => [
    'to'   => 'owner@gmail.com',          // WHO RECEIVES quote requests (the owner's email)
    'from' => 'noreply@yourdomain.com',   // only used if smtp below is left empty (plain mail())
    // Gmail SMTP: the account that SENDS the emails. Needs 2-Step Verification + an App Password
    // (Google Account > Security > App passwords). Use the 16-character app password, NOT the real password.
    'smtp' => ['host' => 'smtp.gmail.com', 'port' => 465, 'user' => 'sender@gmail.com', 'pass' => 'xxxx xxxx xxxx xxxx'],
  ],
  'app'  => ['debug' => true], // true shows error details in the admin while developing
];
