<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq;

use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponseDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsListResponseDTO;

interface IbanqHttpRepositoryInterface
{
    public function listWallets(array $query = []): IbanqWalletsListResponseDTO;

    public function viewWallet(string $walletId): IbanqWalletResponseDTO;

    public function viewWalletTransactions(string $walletId, array $query = []): array;

    public function listBeneficiaries(array $filters = []): array;

    public function createBeneficiary(array $payload): string;

    public function viewBeneficiary(string $beneficiaryId): array;

    public function updateBeneficiary(string $beneficiaryId, array $payload): void;

    public function deleteBeneficiary(string $beneficiaryId): void;

    public function listBeneficiaryAccounts(string $beneficiaryId, array $filters = []): array;

    public function addBeneficiaryAccount(string $beneficiaryId, array $payload): string;

    public function viewBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId): array;

    public function updateBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId, array $payload): void;

    public function deleteBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId): void;

    public function createPayment(array $payload): string;

    public function listPayments(array $filters = []): array;

    public function viewPayment(string $paymentId): array;
}
