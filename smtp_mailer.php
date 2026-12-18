<?php
/**
 * Lightweight SMTP mailer (no Composer dependency).
 */
class SmtpMailer
{
    private $host;
    private $port;
    private $encryption;
    private $username;
    private $password;
    private $fromEmail;
    private $fromName;
    private $timeout;
    private $sesConfigurationSet;
    private $lastError = '';

    public function __construct(array $config)
    {
        $this->host = $config['host'] ?? 'localhost';
        $this->port = (int)($config['port'] ?? 587);
        $this->encryption = strtolower($config['encryption'] ?? 'tls');
        $this->username = $config['username'] ?? '';
        $this->password = $config['password'] ?? '';
        $this->fromEmail = $config['from_email'] ?? $this->username;
        $this->fromName = $config['from_name'] ?? 'OTC Arbitrage';
        $this->timeout = (int)($config['timeout'] ?? 30);
        $this->sesConfigurationSet = trim((string)($config['ses_configuration_set'] ?? ''));
    }

    public function getLastError()
    {
        return $this->lastError;
    }

    public function send($toEmail, $subject, $htmlBody, $textBody = '')
    {
        $this->lastError = '';
        $socket = null;

        try {
            $remote = ($this->encryption === 'ssl' ? 'ssl://' : '') . $this->host . ':' . $this->port;
            $socket = @stream_socket_client(
                $remote,
                $errno,
                $errstr,
                $this->timeout,
                STREAM_CLIENT_CONNECT
            );

            if (!$socket) {
                throw new Exception("SMTP connect failed: $errstr ($errno)");
            }

            stream_set_timeout($socket, $this->timeout);
            $this->expect($socket, [220]);

            $hostname = gethostname() ?: 'localhost';
            $this->command($socket, "EHLO $hostname", [250]);

            if ($this->encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception('Failed to enable TLS');
                }
                $this->command($socket, "EHLO $hostname", [250]);
            }

            if ($this->username !== '') {
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode($this->username), [334]);
                $this->command($socket, base64_encode($this->password), [235]);
            }

            $this->command($socket, 'MAIL FROM:<' . $this->fromEmail . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);

            if ($textBody === '') {
                $textBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));
            }

            $boundary = 'b_' . bin2hex(random_bytes(12));
            $headers = [
                'Date: ' . date('r'),
                'From: ' . $this->encodeAddress($this->fromName, $this->fromEmail),
                'To: <' . $toEmail . '>',
                'Subject: ' . $this->encodeHeader($subject),
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
                'X-Mailer: OTC-Arbitrage-SMTP',
            ];
            if ($this->sesConfigurationSet !== '') {
                $headers[] = 'X-SES-CONFIGURATION-SET: ' . $this->sesConfigurationSet;
            }

            $message = implode("\r\n", $headers) . "\r\n\r\n";
            $message .= '--' . $boundary . "\r\n";
            $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $message .= chunk_split(base64_encode($textBody)) . "\r\n";
            $message .= '--' . $boundary . "\r\n";
            $message .= "Content-Type: text/html; charset=UTF-8\r\n";
            $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $message .= chunk_split(base64_encode($htmlBody)) . "\r\n";
            $message .= '--' . $boundary . "--\r\n";

            // Dot-stuffing
            $message = preg_replace('/^\./m', '..', $message);
            fwrite($socket, $message . "\r\n.\r\n");
            $this->expect($socket, [250]);

            $this->command($socket, 'QUIT', [221]);
            fclose($socket);
            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            if (is_resource($socket)) {
                fclose($socket);
            }
            return false;
        }
    }

    private function command($socket, $command, array $expectedCodes)
    {
        fwrite($socket, $command . "\r\n");
        return $this->expect($socket, $expectedCodes);
    }

    private function expect($socket, array $expectedCodes)
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }

        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new Exception('Unexpected SMTP response: ' . trim($response));
        }
        return $response;
    }

    private function encodeHeader($value)
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    private function encodeAddress($name, $email)
    {
        return $this->encodeHeader($name) . ' <' . $email . '>';
    }
}
