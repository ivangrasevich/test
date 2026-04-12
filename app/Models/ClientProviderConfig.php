<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * App\Models\ClientProviderConfig.
 *
 * @property int    $id
 * @property int    $client_id
 * @property string $provider      'ibanq' | 'fcb'
 * @property string $environment   'sandbox' | 'production'
 * @property bool   $is_active
 * @property string $credentials   Crypt::encrypt(JSON) — зашифрованные учётные данные
 * @property array|null $settings  Произвольные настройки (не секретные)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read Client $client
 */
class ClientProviderConfig extends Model
{
    protected $fillable = [
        'client_id',
        'provider',
        'environment',
        'is_active',
        'credentials',
        'settings',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings'  => 'array',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Расшифровать и вернуть credentials как массив.
     *
     * @throws BusinessException если данные повреждены или не могут быть расшифрованы
     */
    public function getDecryptedCredentials(): array
    {
        try {
            $decrypted = Crypt::decrypt($this->credentials);
        } catch (DecryptException $e) {
            throw new BusinessException(
                "Failed to decrypt credentials for provider config [{$this->id}]: {$e->getMessage()}"
            );
        }

        try {
            $data = json_decode($decrypted, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new BusinessException(
                "Invalid credentials JSON for provider config [{$this->id}]: {$e->getMessage()}"
            );
        }

        return $data;
    }
}
