<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq;

use App\HttpRepositories\Ibanq\Requests\CreateBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiaryAccountRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreatePaymentRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateThirdPartyPaymentRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiariesResponseList;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiaryAccountListResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqPaymentResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsResponseList;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletTransactionsResponse;

interface IbanqHttpRepositoryInterface
{
    public function wallets(int $offset = 0, int $limit = 50): IbanqWalletsResponseList;

    public function wallet(string $id): IbanqWalletResponse;

    public function listBeneficiaries(string $uniqueReference): IbanqBeneficiariesResponseList;

    public function createBeneficiary(CreateBeneficiariesRequestDTO $dto): string;

    public function approveBeneficiary(string $beneficiaryId): void;

    public function viewBeneficiary(string $beneficiaryId): array;

    public function updateBeneficiary(string $beneficiaryId, array $payload): void;

    public function listBeneficiaryAccounts(string $beneficiaryId): IbanqBeneficiaryAccountListResponse;

    public function addBeneficiaryAccount(string $beneficiaryId, CreateBeneficiaryAccountRequestDTO $dto): string;

    public function viewBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId): array;

    public function updateBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId, array $payload): void;

    public function createPayment(CreatePaymentRequestDTO $dto): string;

    public function viewPayment(string $id): IbanqPaymentResponse;

    public function createThirdPartyPayment(CreateThirdPartyPaymentRequestDTO $dto): string;

    public function walletTransactionsV2(string $walletId, string $currency, array $query = []): IbanqWalletTransactionsResponse;
}
