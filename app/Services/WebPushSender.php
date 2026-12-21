<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WebPushSender
{
    public function isConfigured(): bool
    {
        return filled(config('webpush.vapid.public_key'))
            && filled(config('webpush.vapid.private_key'));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function sendToUser(User $user, array $payload): void
    {
        if (! $this->isConfigured()) {
            Log::info('Web Push ignoré : clés VAPID absentes.', ['user_id' => $user->id]);

            return;
        }

        $user->loadMissing('pushSubscriptions');

        foreach ($user->pushSubscriptions as $subscription) {
            $this->sendToSubscription($subscription, $payload);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function sendToSubscription(PushSubscription $subscription, array $payload): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        try {
            $body = $this->encryptPayload($subscription, json_encode($payload, JSON_THROW_ON_ERROR));
            $audience = $this->audience($subscription->endpoint);

            $response = Http::withHeaders([
                'TTL' => '86400',
                'Content-Encoding' => 'aes128gcm',
                'Content-Type' => 'application/octet-stream',
                'Authorization' => $this->vapidHeader($audience),
            ])->withBody($body, 'application/octet-stream')
                ->post($subscription->endpoint);

            if (in_array($response->status(), [404, 410], true)) {
                $subscription->delete();
            }
        } catch (\Throwable $exception) {
            Log::warning('Échec d\'envoi Web Push.', [
                'subscription_id' => $subscription->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function vapidHeader(string $audience): string
    {
        $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256'], JSON_THROW_ON_ERROR));
        $claims = $this->base64UrlEncode(json_encode([
            'aud' => $audience,
            'exp' => now()->addHours(12)->timestamp,
            'sub' => config('webpush.vapid.subject'),
        ], JSON_THROW_ON_ERROR));

        $unsigned = $header.'.'.$claims;
        $privateKey = $this->normalizePrivateKey((string) config('webpush.vapid.private_key'));
        $signature = '';

        if (! openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Impossible de signer le jeton VAPID.');
        }

        $jwt = $unsigned.'.'.$this->base64UrlEncode($this->derToJose($signature));
        $publicKey = (string) config('webpush.vapid.public_key');

        return 'vapid t='.$jwt.', k='.$publicKey;
    }

    private function encryptPayload(PushSubscription $subscription, string $payload): string
    {
        $userPublicKey = $this->base64UrlDecode($subscription->public_key);
        $authSecret = $this->base64UrlDecode($subscription->auth_token);

        $localKey = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);

        if ($localKey === false) {
            throw new \RuntimeException('Impossible de générer la clé ECDH locale.');
        }

        $details = openssl_pkey_get_details($localKey);
        $localPublic = "\x04".$details['ec']['x'].$details['ec']['y'];

        $peerPem = $this->uncompressedKeyToPem($userPublicKey);
        $sharedSecret = openssl_pkey_derive($peerPem, $localKey, 32);

        if ($sharedSecret === false) {
            throw new \RuntimeException('Échec de la dérivation ECDH Web Push.');
        }

        $salt = random_bytes(16);
        $ikm = hash_hkdf('sha256', $sharedSecret, 32, "WebPush: info\x00".$userPublicKey.$localPublic, $authSecret);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);

        $padded = $payload."\x02";
        $tag = '';
        $ciphertext = openssl_encrypt($padded, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);

        if ($ciphertext === false) {
            throw new \RuntimeException('Échec du chiffrement Web Push.');
        }

        $recordSize = pack('N', 4096);

        return $salt.$recordSize."\x41".$localPublic.$ciphertext.$tag;
    }

    private function uncompressedKeyToPem(string $uncompressed): string
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$uncompressed;
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";

        return $pem;
    }

    private function normalizePrivateKey(string $privateKey): string
    {
        if (Str::contains($privateKey, 'BEGIN')) {
            return $privateKey;
        }

        $raw = $this->base64UrlDecode($privateKey);
        $derPrefix = hex2bin('30770201010420');
        $derSuffix = hex2bin('a00a06082a8648ce3d030107a144034200');
        $public = '';

        return "-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode($derPrefix.$raw.$derSuffix.$public), 64, "\n")."-----END EC PRIVATE KEY-----\n";
    }

    private function derToJose(string $der): string
    {
        $offset = 3;
        if (ord($der[1]) & 0x80) {
            $offset += ord($der[1]) & 0x0F;
        }

        $rLength = ord($der[$offset]);
        $r = substr($der, $offset + 1, $rLength);
        $sLength = ord($der[$offset + 2 + $rLength]);
        $s = substr($der, $offset + 3 + $rLength, $sLength);

        return str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT)
            .str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
    }

    private function audience(string $endpoint): string
    {
        $parts = parse_url($endpoint);

        return ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '');
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }
}
