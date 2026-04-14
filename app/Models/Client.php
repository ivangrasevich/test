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
 * @property string      $access_key     SHA-256 hash of the raw access key
 * @property bool        $is_active
 * @property string|null $webhook_path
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
        'webhook_path',
        'webhook_secret',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function providerConfigs(): HasMany
    {
        return $this->hasMany(ClientProviderConfig::class);
    }

    /**
     * Returns the decrypted webhook access token, or null if not set / decryption fails.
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
     * Find an active client by raw access key (compare via hash).
     */
    public static function findByRawKey(string $rawKey): ?self
    {
        return static::query()
            ->where('access_key', hash('sha256', $rawKey))
            ->where('is_active', true)
            ->first();
    }
}
