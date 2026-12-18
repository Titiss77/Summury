<?php

declare(strict_types=1);

namespace App\Libraries;

use RuntimeException;

/** Chiffrement AES-256-GCM authentifié des contenus privés de la messagerie. */
final class MessageCipher
{
    private const PREFIX = 'enc:v1:';
    private const CIPHER = 'aes-256-gcm';

    private static function key(): string
    {
        $configured = trim((string) env('MESSAGING_ENCRYPTION_KEY'));
        $decoded = $configured !== '' ? base64_decode($configured, true) : false;

        if ($decoded === false || strlen($decoded) !== 32) {
            throw new RuntimeException('MESSAGING_ENCRYPTION_KEY doit être une clé Base64 représentant exactement 32 octets.');
        }

        return $decoded;
    }

    public static function isEncrypted(?string $value): bool
    {
        return $value !== null && str_starts_with($value, self::PREFIX);
    }

    public static function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '' || self::isEncrypted($plaintext)) {
            return $plaintext;
        }

        $nonce = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $nonce, $tag, '', 16);

        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new RuntimeException('Impossible de chiffrer le contenu du message.');
        }

        return self::PREFIX . base64_encode($nonce . $tag . $ciphertext);
    }

    /** Les anciennes valeurs non préfixées restent lisibles avant migration. */
    public static function decrypt(?string $value): ?string
    {
        if ($value === null || $value === '' || !self::isEncrypted($value)) {
            return $value;
        }

        $payload = base64_decode(substr($value, strlen(self::PREFIX)), true);
        if ($payload === false || strlen($payload) < 28) {
            throw new RuntimeException('Format de message chiffré invalide.');
        }

        $plaintext = openssl_decrypt(
            substr($payload, 28),
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            substr($payload, 0, 12),
            substr($payload, 12, 16),
            ''
        );

        if ($plaintext === false) {
            throw new RuntimeException('Déchiffrement impossible : clé incorrecte ou contenu altéré.');
        }

        return $plaintext;
    }
}
