<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/SmsLogModel.php';

/**
 * Envoi de SMS. Chaque SMS est enregistré dans `sms_log` (statut : simulated / sent / failed).
 * Un échec d'envoi ne doit JAMAIS bloquer l'action de l'utilisateur : send() n'émet pas d'exception.
 */
class SmsService
{
    private const MAX_LENGTH = 160;

    private array $config;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../config/sms.php';
    }

    /**
     * Normalise un numéro : 8 chiffres -> +216XXXXXXXX (Tunisie), 00… -> +…, format international accepté.
     * @return string|null le numéro au format +XXXXXXXXXXX, ou null s'il est invalide
     */
    public static function normalizePhone(string $raw): ?string
    {
        $phone = preg_replace('/[\s\-().]/', '', trim($raw)) ?? '';
        if (preg_match('/^\d{8}$/', $phone)) {
            $phone = '+216' . $phone;
        } elseif (str_starts_with($phone, '00')) {
            $phone = '+' . substr($phone, 2);
        }
        return preg_match('/^\+[1-9]\d{7,14}$/', $phone) ? $phone : null;
    }

    public function getDriver(): string
    {
        return (string) $this->config['driver'];
    }

    /** Envoie un SMS à un numéro. @return bool true si le SMS est parti (ou a été simulé) */
    public function send(?int $userId, string $phone, string $message): bool
    {
        $message = mb_substr(trim($message), 0, self::MAX_LENGTH);
        $driver = $this->getDriver();
        $normalized = self::normalizePhone($phone);

        if ($normalized === null || $message === '') {
            $this->record($userId, $phone, $message, $driver, 'failed');
            return false;
        }

        try {
            $ok = $driver === 'twilio' ? $this->sendWithTwilio($normalized, $message) : true;
            $status = $ok ? ($driver === 'twilio' ? 'sent' : 'simulated') : 'failed';
        } catch (Throwable $e) {
            $status = 'failed';
        }
        $this->record($userId, $normalized, $message, $driver, $status);
        return $status !== 'failed';
    }

    /**
     * Envoie le même message à plusieurs destinataires.
     * @param array<int, array{id: int, phone: string}> $recipients
     * @return int nombre de SMS partis (ou simulés)
     */
    public function sendMany(array $recipients, string $message): int
    {
        $count = 0;
        foreach ($recipients as $recipient) {
            if ($this->send($recipient['id'], $recipient['phone'], $message)) {
                $count++;
            }
        }
        return $count;
    }

    private function record(?int $userId, string $phone, string $message, string $driver, string $status): void
    {
        try {
            SmsLogModel::log($userId, $phone, $message, $driver, $status);
        } catch (Throwable $e) {
            // Le journal ne doit pas non plus bloquer l'application.
        }
    }

    /** Appel de l'API REST Twilio (cURL). Nécessite sid / token / from dans la configuration. */
    private function sendWithTwilio(string $to, string $message): bool
    {
        $twilio = $this->config['twilio'];
        if ($twilio['sid'] === '' || $twilio['token'] === '' || $twilio['from'] === '' || !function_exists('curl_init')) {
            return false;
        }
        $curl = curl_init('https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($twilio['sid']) . '/Messages.json');
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['To' => $to, 'From' => $twilio['from'], 'Body' => $message]),
            CURLOPT_USERPWD        => $twilio['sid'] . ':' . $twilio['token'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        return $code === 201;
    }
}
