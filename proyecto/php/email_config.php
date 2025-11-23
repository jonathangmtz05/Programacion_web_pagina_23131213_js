<?php
// Email configuration for SMTP sending using Gmail SMTP
// For Gmail, you need to:
// 1. Enable 2-step verification in your Google Account
// 2. Generate an "App Password" for this application
// 3. Use that App Password here instead of your regular Gmail password

define('USE_SMTP', true);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_ENCRYPTION', 'tls');
define('SMTP_USER', 'sportx372@gmail.com');
define('SMTP_PASS', 'mjcy moan kaxh xbav');
// From address used when sending emails
if (!defined('SHOP_FROM_EMAIL')) define('SHOP_FROM_EMAIL', 'sportx372@gmail.com');
if (!defined('SHOP_FROM_NAME')) define('SHOP_FROM_NAME', 'SportX Shop');

// Optional: set a timeout for SMTP socket
define('SMTP_TIMEOUT', 10);
?>