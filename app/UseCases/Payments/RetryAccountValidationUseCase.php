<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Enums\BankEnum;
use App\Models\Payment;
use Illuminate\Support\Str;
use App\Enums\SyncStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Exceptions\BusinessException;
use App\HttpRepositories\FCB\Requests\FcbHeaderDTO;
use App\HttpRepositories\FCB\FcbHttpRepositoryInterface;
use App\HttpRepositories\FCB\Requests\FcbAccountValidationRequestDTO;

readonly class RetryAccountValidationUseCase
{
    public function __construct(
        private FcbHttpRepositoryInterface $fcbRepository,
    ) {
    }

    public function execute(Payment $payment): void
    {
        if ($payment->status !== PaymentStatusEnum::BANK_ERROR->value) {
            throw new BusinessException('Payment must be in BANK_ERROR status to retry validation.');
        }

        if ($payment->provider !== BankEnum::FCB->value) {
            throw new BusinessException('Retry validation is only supported for FCB payments.');
        }

        $account = $payment->beneficiaryAccount;
        if ($account === null) {
            throw new BusinessException('No beneficiary account linked to this payment.');
        }

        $accountNumber = $account->account_number;
        if (empty($accountNumber)) {
            throw new BusinessException('FCB: Account number is required.');
        }

        // Validate account in FCB
        $dto = new FcbAccountValidationRequestDTO(
            header: FcbHeaderDTO::forAccountValidation(),
            accountId: $accountNumber,
        );

        $response = $this->fcbRepository->validateAccount($dto);

        if (!$response->isSuccess) {
            throw new BusinessException("FCB account validation failed: {$response->message}");
        }

        $accountStatus = $response->accountStatus ?? '';
        if (strtoupper($accountStatus) !== 'A') {
            $statusDisplay = $accountStatus === '' ? 'empty' : $accountStatus;

            throw new BusinessException(
                "FCB: Account is not active (status: {$statusDisplay}). " .
                "Only accounts with status 'A' (Active) can receive payments."
            );
        }

        // Validation succeeded — update account and payment
        $account->status = SyncStatusEnum::SYNCED->value;
        $account->save();

        $payment->beneficiary_account_id = $account->id;
        $payment->status = PaymentStatusEnum::ON_REVIEW->value;
        $payment->save();
    }
}
