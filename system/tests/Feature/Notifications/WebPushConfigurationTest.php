<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Notifications\Services\WebPushService;
use RuntimeException;
use Tests\TestCase;

class WebPushConfigurationTest extends TestCase
{
    public function test_vapid_signing_requires_a_matching_configured_p256_pair(): void
    {
        $service = app(WebPushService::class);
        $configured = WebPushService::generateVapidKeys();
        $different = WebPushService::generateVapidKeys();
        config([
            'services.webpush.vapid_public_key' => $configured['public_key'],
            'services.webpush.vapid_private_pem' => $different['private_pem'],
        ]);

        expect(fn () => $service->createVapidToken('https://fcm.googleapis.com'))
            ->toThrow(RuntimeException::class, 'Web push signing is unavailable.');
    }

    public function test_raw_private_scalar_must_match_the_configured_public_point(): void
    {
        $publicPair = WebPushService::generateVapidKeys();
        $privatePair = WebPushService::generateVapidKeys();
        config([
            'services.webpush.vapid_public_key' => $publicPair['public_key'],
            'services.webpush.vapid_private_pem' => null,
            'services.webpush.vapid_private_key' => $privatePair['private_key'],
        ]);

        expect(fn () => app(WebPushService::class)->createVapidToken('https://fcm.googleapis.com'))
            ->toThrow(RuntimeException::class, 'Web push signing is unavailable.');
    }

    public function test_generated_vapid_keys_have_fixed_p256_width(): void
    {
        $keys = WebPushService::generateVapidKeys();

        expect(strlen(WebPushService::base64UrlDecode($keys['public_key'])))->toBe(65)
            ->and(strlen(WebPushService::base64UrlDecode($keys['private_key'])))->toBe(32);
    }

    public function test_rfc8291_client_decryption_confirms_fixed_width_point_and_nul_info_labels(): void
    {

        $receiver = WebPushService::generateVapidKeys();
        $auth = '1234567890abcdef';
        $plaintext = '{"title":"Configured test"}';
        $record = app(WebPushService::class)->encryptPayload(
            $plaintext,
            $receiver['public_key'],
            WebPushService::base64UrlEncode($auth),
        );

        $salt = substr($record, 0, 16);
        $senderPoint = substr($record, 21, 65);
        $ciphertext = substr($record, 86, -16);
        $tag = substr($record, -16);
        $senderDer = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$senderPoint;
        $senderPem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($senderDer), 64, "\n")."-----END PUBLIC KEY-----\n";
        $senderPublicKey = openssl_pkey_get_public($senderPem);
        $receiverPrivateKey = openssl_pkey_get_private($receiver['private_pem']);
        $receiverPoint = WebPushService::base64UrlDecode($receiver['public_key']);
        $sharedSecret = openssl_pkey_derive($senderPublicKey, $receiverPrivateKey);
        $keyInfo = "WebPush: info\0".$receiverPoint.$senderPoint;
        $prkAuth = hash_hkdf('sha256', $sharedSecret, 32, $keyInfo, $auth);
        $prk = hash_hkdf('sha256', $prkAuth, 32, 'Content-Encoding: aes128gcm'."\0", $salt);
        $cek = substr($prk, 0, 16);
        $nonce = hash_hkdf('sha256', $prkAuth, 12, 'Content-Encoding: nonce'."\0", $salt);
        $decrypted = openssl_decrypt($ciphertext, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);

        expect(strlen($senderPoint))->toBe(65)
            ->and($decrypted)->toBe($plaintext."\x02");
    }

    public function test_vapid_signing_rejects_the_wrong_curve(): void
    {
        $wrongCurveKey = openssl_pkey_new([
            'curve_name' => 'secp384r1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);
        expect($wrongCurveKey)->not->toBeFalse();
        openssl_pkey_export($wrongCurveKey, $privatePem);
        $p256 = WebPushService::generateVapidKeys();
        config([
            'services.webpush.vapid_public_key' => $p256['public_key'],
            'services.webpush.vapid_private_pem' => $privatePem,
        ]);

        expect(fn () => app(WebPushService::class)->createVapidToken('https://fcm.googleapis.com'))
            ->toThrow(RuntimeException::class, 'Web push signing is unavailable.');
    }

    public function test_vapid_signing_produces_a_verifiable_configured_es256_token(): void
    {
        $keys = WebPushService::generateVapidKeys();
        config([
            'services.webpush.vapid_public_key' => $keys['public_key'],
            'services.webpush.vapid_private_pem' => $keys['private_pem'],
            'services.webpush.vapid_subject' => 'mailto:test@example.test',
        ]);

        $token = app(WebPushService::class)->createVapidToken('https://fcm.googleapis.com');
        [$header, $claims, $signature] = explode('.', $token);
        $publicRaw = WebPushService::base64UrlDecode($keys['public_key']);
        $publicDer = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$publicRaw;
        $publicPem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($publicDer), 64, "\n")."-----END PUBLIC KEY-----\n";

        expect(openssl_verify($header.'.'.$claims, self::p1363ToDer(WebPushService::base64UrlDecode($signature)), $publicPem, OPENSSL_ALGO_SHA256))
            ->toBe(1)
            ->and(json_decode(WebPushService::base64UrlDecode($claims), true)['aud'])->toBe('https://fcm.googleapis.com');
    }

    private static function p1363ToDer(string $signature): string
    {
        $r = ltrim(substr($signature, 0, 32), "\0");
        $s = ltrim(substr($signature, 32, 32), "\0");
        if ((ord($r[0]) & 0x80) !== 0) {
            $r = "\0".$r;
        }
        if ((ord($s[0]) & 0x80) !== 0) {
            $s = "\0".$s;
        }
        $sequence = "\x02".chr(strlen($r)).$r."\x02".chr(strlen($s)).$s;

        return "\x30".chr(strlen($sequence)).$sequence;
    }
}
