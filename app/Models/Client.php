<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Contracts\Encryption\DecryptException;

/**
 * App\Models\Client.
 *
 * @property int         $id
 * @property string      $slug
 * @property string      $name
 * @property string      $access_key      SHA-256 hash of the raw access key
 * @property bool        $is_active
 * @property array|null  $settings        Non-sensitive settings e.g. ['webhook_path' => '...']
 *                                       webhook_access_token хранится отдельно в webhook_secret (зашифрован)
 * @property string|null $webhook_secret  Crypt::encrypt(raw_token)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read ClientProviderConfig[] $providerConfigs
 */
class Client extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'access_key',
        'is_active',
        'settings',
        'webhook_secret',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings'  => 'array',
    ];

    public function providerConfigs(): HasMany
    {
        return $this->hasMany(ClientProviderConfig::class);
    }

    /**
     * Расшифровать и вернуть webhook access token.
     * Возвращает null если токен не задан или повреждён.
     */
    public function getWebhookAccessToken(): ?string
    {
        if ($this->webhook_secret === null) {
            return null;
        }

        try {
            return Crypt::decrypt($this->webhook_secret);
        } catch (DecryptException) {
            return null;
        }
    }

    /**
     * Найти активного клиента по сырому access key (сравнение через хэш).
     */
    public static function findByRawKey(string $rawKey): ?self
    {
        return static::query()
            ->where('access_key', hash('sha256', $rawKey))
            ->where('is_active', true)
            ->first();
    }
}
