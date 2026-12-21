<?php

namespace App\Http\Requests;

use App\Models\PushSubscription;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePushSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', PushSubscription::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'url', 'max:500'],
            'public_key' => ['required', 'string', 'max:255'],
            'auth_token' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'endpoint.required' => 'L\'endpoint de l\'abonnement push est obligatoire.',
            'public_key.required' => 'La clé publique est obligatoire.',
            'auth_token.required' => 'Le jeton d\'authentification push est obligatoire.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'endpoint' => ['description' => 'URL d\'abonnement Web Push.', 'example' => 'https://fcm.googleapis.com/fcm/send/abc'],
            'public_key' => ['description' => 'Clé p256dh.', 'example' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM'],
            'auth_token' => ['description' => 'Secret auth.', 'example' => 'tBHItJI5svbpez7KI4CCXg'],
            'content_encoding' => ['description' => 'Encodage, aes128gcm par défaut.', 'example' => 'aes128gcm'],
        ];
    }
}
