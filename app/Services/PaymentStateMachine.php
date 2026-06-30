<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentStatusEnum;
use App\Exceptions\InvalidPaymentTransitionException;

/**
 * Centralises all allowed payment status transitions.
 *
 * Every status change in the system must pass through canTransition() or assertTransition()
 * so that invalid transitions are caught at the policy level rather than discovered at runtime.
 *
 * Adding a new status:
 *   1. Add the case to PaymentStatusEnum.
 *   2. Add an entry to transitions() (even if empty — terminal states have []).
 *   3. Add incoming edges to the appropriate existing states.
 */
final class PaymentStateMachine
{
    /**
     * Allowed transitions: from status → list of allowed to-statuses.
     *
     * on_review → preparing is a temporary transition used by UpdateBeneficiaryDataUseCase
     * when it needs to update beneficiary data on the bank side (it sets PREPARING,
     * performs the update, then restores the original status).
     *
     * @return array<string, list<PaymentStatusEnum>>
     */
    private static function transitions(): array
    {
        return [
            PaymentStatusEnum::NEW->value             => [PaymentStatusEnum::PREPARING],
            // on_review → preparing: used by UpdateBeneficiaryDataUseCase as a temporary
            //   lock while it pushes beneficiary changes to the bank, then restores the status.
            PaymentStatusEnum::PREPARING->value       => [
                PaymentStatusEnum::ON_REVIEW,
                PaymentStatusEnum::APPROVED,
                PaymentStatusEnum::FAILED,
                PaymentStatusEnum::BANK_ERROR,
            ],
            PaymentStatusEnum::ON_REVIEW->value       => [PaymentStatusEnum::APPROVED, PaymentStatusEnum::CANCELLED, PaymentStatusEnum::PREPARING],
            PaymentStatusEnum::APPROVED->value        => [
                PaymentStatusEnum::CREATED_IN_BANK,
                PaymentStatusEnum::BANK_ERROR,
                PaymentStatusEnum::PROCESSING_AGENT,
            ],
            PaymentStatusEnum::PROCESSING_AGENT->value => [
                PaymentStatusEnum::CREATED_IN_BANK,
                PaymentStatusEnum::FAILED,
            ],
            PaymentStatusEnum::CREATED_IN_BANK->value => [PaymentStatusEnum::COMPLETED, PaymentStatusEnum::FAILED, PaymentStatusEnum::CANCELLED],
            PaymentStatusEnum::BANK_ERROR->value      => [PaymentStatusEnum::ON_REVIEW],
            PaymentStatusEnum::FAILED->value          => [],
            PaymentStatusEnum::CANCELLED->value       => [],
            PaymentStatusEnum::COMPLETED->value       => [],
        ];
    }

    public function canTransition(PaymentStatusEnum $from, PaymentStatusEnum $to): bool
    {
        return in_array($to, self::transitions()[$from->value] ?? [], true);
    }

    /**
     * @throws InvalidPaymentTransitionException if the transition is not allowed
     */
    public function assertTransition(PaymentStatusEnum $from, PaymentStatusEnum $to): void
    {
        if (!$this->canTransition($from, $to)) {
            throw new InvalidPaymentTransitionException($from, $to);
        }
    }
}
