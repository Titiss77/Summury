<?php

declare(strict_types=1);

namespace App\Libraries;

/** Chiffrement AES-256-GCM authentifié des contenus privés de la messagerie. */
final class MessageCipher
{
    private const PREFIX = 'enc:v1:';
    private const CIPHER = 'aes-256-gcm';

    public static function isEncrypted(?string $value): bool
    {
        return null !== $value && str_starts_with($value, self::PREFIX);
    }

    public static function encrypt(?string $plaintext): ?string
    {
        if (null === $plaintext || '' === $plaintext || self::isEncrypted($plaintext)) {
            return $plaintext;
        }

        $nonce = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $nonce, $tag, '', 16);

        if (false === $ciphertext || 16 !== strlen($tag)) {
            throw new \RuntimeException('Impossible de chiffrer le contenu du message.');
        }

        return self::PREFIX.base64_encode($nonce.$tag.$ciphertext);
    }

    /** Les anciennes valeurs non préfixées restent lisibles avant migration. */
    public static function decrypt(?string $value): ?string
    {
        if (null === $value || '' === $value || !self::isEncrypted($value)) {
            return $value;
        }

        $payload = base64_decode(substr($value, strlen(self::PREFIX)), true);
        if (false === $payload || strlen($payload) < 28) {
            throw new \RuntimeException('Format de message chiffré invalide.');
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

        if (false === $plaintext) {
            throw new \RuntimeException('Déchiffrement impossible : clé incorrecte ou contenu altéré.');
        }

        return $plaintext;
    }

    private static function key(): string
    {
        $configured = trim((string) env('MESSAGING_ENCRYPTION_KEY'));
        $decoded = '' !== $configured ? base64_decode($configured, true) : false;

        if (false === $decoded || 32 !== strlen($decoded)) {
            throw new \RuntimeException('MESSAGING_ENCRYPTION_KEY doit être une clé Base64 représentant exactement 32 octets.');
        }

        return $decoded;
    }
}
