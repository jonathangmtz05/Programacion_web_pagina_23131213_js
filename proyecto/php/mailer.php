<?php
/**
 * Simple mail helper: sends email with HTML body and optional PDF attachment.
 * - If USE_SMTP is true in email_config.php, it tries to send via SMTP (AUTH LOGIN)
 *   with STARTTLS/SSL support using stream_socket_client.
 * - Otherwise it falls back to PHP mail().
 *
 * This is intentionally small and not a full replacement for PHPMailer. For
 * production use prefer installing PHPMailer via Composer.
 */
require_once __DIR__ . '/email_config.php';

function send_mail_with_pdf(string $to, string $subject, string $htmlBody, string $pdfContent = null, string $fromName = null, string $fromEmail = null, string &$error = null): bool {
    $error = null;
    $fromEmail = $fromEmail ?: SHOP_FROM_EMAIL;
    $fromName = $fromName ?: SHOP_FROM_NAME;

    // Build multipart message
    $boundary = '=_b_' . md5(uniqid((string)time(), true));
    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'From: ' . sprintf('%s <%s>', $fromName, $fromEmail);
    $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';

    $message = "--$boundary\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
    $message .= $htmlBody . "\r\n";

    if ($pdfContent !== null) {
        $filename = 'recibo_' . date('Ymd_His') . '.pdf';
        $message .= "--$boundary\r\n";
        $message .= "Content-Type: application/pdf; name=\"$filename\"\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n";
        $message .= "Content-Disposition: attachment; filename=\"$filename\"\r\n\r\n";
        $message .= chunk_split(base64_encode($pdfContent)) . "\r\n";
    }

    $message .= "--$boundary--\r\n";

    // Try SMTP if configured
    if (defined('USE_SMTP') && USE_SMTP) {
        $errno = 0; $errstr = '';
        $host = SMTP_HOST;
        $port = SMTP_PORT;
        $timeout = defined('SMTP_TIMEOUT') ? SMTP_TIMEOUT : 10;

        $transport = null;
        $remote = ($port == 465 && (SMTP_ENCRYPTION === 'ssl')) ? 'ssl://' . $host . ':' . $port : $host . ':' . $port;
        $transport = @stream_socket_client($remote, $errno, $errstr, $timeout);
        if (!$transport) {
            $error = "No se pudo conectar al servidor SMTP: $errstr ($errno)";
            return false;
        }
        stream_set_timeout($transport, $timeout);
        $server_resp = smtp_get_response($transport);
        // EHLO
        $server_name = gethostname() ?: 'localhost';
        smtp_command($transport, "EHLO $server_name", 250, $error);

        // STARTTLS if requested and not ssl direct
        if (SMTP_ENCRYPTION === 'tls' && stripos($remote, 'ssl://') !== 0) {
            smtp_command($transport, 'STARTTLS', 220, $error);
            if ($error) { fclose($transport); return false; }
            if (!stream_socket_enable_crypto($transport, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                $error = 'No se pudo iniciar TLS en la conexión SMTP';
                fclose($transport);
                return false;
            }
            // EHLO again
            smtp_command($transport, "EHLO $server_name", 250, $error);
        }

        // AUTH LOGIN
        if (!empty(SMTP_USER)) {
            smtp_command($transport, 'AUTH LOGIN', 334, $error);
            if ($error) { fclose($transport); return false; }
            smtp_command($transport, base64_encode(SMTP_USER), 334, $error);
            if ($error) { fclose($transport); return false; }
            smtp_command($transport, base64_encode(SMTP_PASS), 235, $error);
            if ($error) { fclose($transport); return false; }
        }

        // MAIL FROM
        smtp_command($transport, 'MAIL FROM:<' . $fromEmail . '>', 250, $error); if ($error) { fclose($transport); return false; }
        // RCPT TO
        smtp_command($transport, 'RCPT TO:<' . $to . '>', 250, $error); if ($error) { fclose($transport); return false; }
        // DATA
        smtp_command($transport, 'DATA', 354, $error); if ($error) { fclose($transport); return false; }

        // Headers for SMTP DATA (we already have headers array)
        $allHeaders = implode("\r\n", $headers) . "\r\n" . 'Subject: ' . $subject . "\r\nTo: $to\r\n\r\n";
        $data = $allHeaders . $message . "\r\n.";
        fwrite($transport, $data . "\r\n");
        $resp = smtp_get_response($transport);
        if ($resp === null || (int)substr($resp,0,3) >= 400) {
            $error = 'Error enviando DATA via SMTP: ' . trim($resp);
            fclose($transport);
            return false;
        }
        smtp_command($transport, 'QUIT', 221, $errstr);
        fclose($transport);
        return true;
    }

    // Fallback to PHP mail()
    $mailHeaders = implode("\r\n", $headers);
    $sent = @mail($to, $subject, $message, $mailHeaders);
    if (!$sent) $error = 'mail() devolvió false';
    return (bool)$sent;
}

function smtp_command($sock, $cmd, $expectCode = 250, string &$error = null) {
    $error = null;
    if ($cmd !== null && $cmd !== '') {
        fwrite($sock, $cmd . "\r\n");
    }
    $resp = smtp_get_response($sock);
    if ($resp === null) { $error = 'Sin respuesta del servidor SMTP'; return null; }
    $code = (int)substr(trim($resp), 0, 3);
    if ($expectCode && $code !== $expectCode && ($code < 200 || $code >= 400)) {
        $error = 'Respuesta SMTP inesperada: ' . trim($resp);
        return null;
    }
    return $resp;
}

function smtp_get_response($sock) {
    $data = '';
    while (($line = fgets($sock, 515)) !== false) {
        $data .= $line;
        // Last line of multi-line response starts with code + space
        if (preg_match('/^\d{3} /', $line)) break;
    }
    return $data === '' ? null : $data;
}

?>