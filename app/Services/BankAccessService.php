<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\Payment;

class BankAccessService
{
    /** @var array<int, string[]> */
    private array $cache = [];

    /**
     * Returns the list of bank provider values the user is allowed to access.
     *
     * @return string[]
     */
    public function allowedBanksFor(User $user): array
    {
        if (!isset($this->cache[$user->id])) {
            $this->cache[$user->id] = $user->bankAccesses()->pluck('bank')->all();
        }

        return $this->cache[$user->id];
    }

    public function canAccessPayment(User $user, Payment $payment): bool
    {
        return in_array($payment->provider, $this->allowedBanksFor($user), true);
    }
}
