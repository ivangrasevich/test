<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int    $id
 * @property int    $user_id
 * @property string $bank
 */
class UserBankAccess extends Model
{
    protected $table = 'user_bank_access';

    protected $fillable = ['user_id', 'bank'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
