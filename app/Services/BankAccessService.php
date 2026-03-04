<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\Payment;

class BankAccessService
{
    /**
     * Returns the list of bank provider values the user is allowed to access.
     *
     * @return string[]
     */
    public function allowedBanksFor(User $user): array
    {
        return $user->bankAccesses()->pluck('bank')->all();
    }

    public function canAccessPayment(User $user, Payment $payment): bool
    {
        return in_array($payment->provider, $this->allowedBanksFor($user), true);
    }
}
