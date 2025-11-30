<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq;

use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponse;
use App\HttpRepositories\Ibanq\Requests\CreatePaymentRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsResponseList;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiariesResponseList;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiaryAccountResponse;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiaryAccountRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiaryAccountListResponse;

final class LocalIbamqHttpRepository implements IbanqHttpRepositoryInterface
{
    // просто счётчики, чтобы id были уникальны в рамках процесса
    private static int $beneficiaryCounter = 1;
    private static int $accountCounter = 1;
    private static int $paymentCounter = 1;

    // -------------------------------------------------
    // Wallets
    // -------------------------------------------------

    public function wallets(int $offset = 0, int $limit = 50): IbanqWalletsResponseList
    {
        $response = [
            'data' => [
                [
                    'id'       => 'wal_001',
                    'iban'     => 'GB29NWBK60161331926819',
                    'swift'    => 'NWBKGB2L',
                    'currency' => 'GBP',
                    'balances' => [
                        ['currency' => 'GBP', 'amount' => '15234.77'],
                    ],
                    'name'     => 'Main GBP Wallet',
                ],
                [
                    'id'       => 'wal_002',
                    'iban'     => 'DE89370400440532013000',
                    'swift'    => 'COBADEFFXXX',
                    'currency' => 'EUR',
                    'balances' => [
                        ['currency' => 'EUR', 'amount' => '9876.54'],
                    ],
                    'name'     => 'Ops EUR Wallet',
                ],
            ],
            'meta' => [
                'total'  => 2,
                'offset' => $offset,
                'limit'  => $limit,
            ],
        ];

        return IbanqWalletsResponseList::from($response);
    }

    public function wallet(string $id): IbanqWalletResponse
    {
        $payload = [
            'id'       => $id,
            'iban'     => 'GB29NWBK60161331926819',
            'swift'    => 'NWBKGB2L',
            'currency' => 'GBP',
            'balances' => [
                ['currency' => 'GBP', 'amount' => '12345.67'],
            ],
            'name'     => 'Mock Wallet ' . $id,
        ];

        return IbanqWalletResponse::from($payload);
    }

    // -------------------------------------------------
    // Beneficiaries
    // -------------------------------------------------

    public function listBeneficiaries(string $uniqueReference): IbanqBeneficiariesResponseList
    {
        $response = [
            'data' => [
                [
                    'id'              => '9c628089-f270-a3b1-ca9626f32c0c',
                    'firstName'       => 'Johnqw',
                    'lastName'        => 'Doeqw',
                    'email'           => 'userw@example.com',
                    'phone'           => 'string',
                    'uniqueReference' => 'string',
                    'status'          => 'new',
                    'canApprove'      => true,
                ],
            ],
            'meta' => [
                'count'  => 1,
                'offset' => 0,
                'limit'  => 1,
                'total'  => 100,
            ],
        ];

        return IbanqBeneficiariesResponseList::from($response);
    }

    public function createBeneficiary(CreateBeneficiariesRequestDTO $dto): string
    {
        // возвращаем только id, как после маппинга HTTP-ответа { "id": "..." }
        return $this->generateUuid('ben', self::$beneficiaryCounter++);
    }

    public function approveBeneficiary(string $beneficiaryId): void
    {
    }

    // -------------------------------------------------
    // Beneficiary Accounts
    // -------------------------------------------------
    public function listBeneficiaryAccounts(string $beneficiaryId): IbanqBeneficiaryAccountListResponse
    {
        $account = IbanqBeneficiaryAccountResponse::from([
            'id'               => 'cc12e19f-8f3e-4e56-b1bb-39282d47ad14cool',
            'currency'         => 'GBP',
            'accountHolder'    => 'Mr J and Mrs J Smith',
            'nickname'         => 'John and Jane - Joint Account',
            'accountNumber'    => '12668468',
            'iban'             => 'PL60102010260000042270201111',
            'sortCode'         => '404452',
            'swiftBic'         => 'BREXPLPW',
            'defaultReference' => 'Salary payment',
        ]);

        return IbanqBeneficiaryAccountListResponse::from([
            'data' => [$account],
        ]);
    }

    public function addBeneficiaryAccount(string $beneficiaryId, CreateBeneficiaryAccountRequestDTO $dto): string
    {
        // возвращаем только id (как из {"id": "..." }), каждый вызов — новый
        return $this->generateUuid('acc', self::$accountCounter++);
    }

    // -------------------------------------------------
    // Payments
    // -------------------------------------------------

    public function createPayment(CreatePaymentRequestDTO $dto): string
    {
        // пример ответа: {"id": "..."}
        return  $this->generateUuid('pay', self::$paymentCounter++);
    }

    public function viewPayment(string $id): array
    {
        // пример детального ответа, с подстановкой id
        return [
            'id' => $id,
            'batch' => [
                'id' => '9a4e5473-9208-46b7-bd54-08b953ebc28d',
            ],
            'beneficiary' => [
                'id' => '7d139da4-c907-4a5b-a5e5-4f0f185ea7f1',
            ],
            'bankAccount' => [
                'id' => '96807f24-230a-47dd-a55e-a051a12e6335',
            ],
            'amount' => [
                'amount'   => 13324.01,
                'currency' => 'GBP',
            ],
            'reference'     => 'Example Reference',
            'status'        => 'pending_approval',
            'chargeMethod'  => 'FPS',
            'sendOn'        => '2025-11-19',
            'arriveBy'      => '2025-11-19',
            'purposeOfPayment' => [
                'purposeCode'   => 'For Charity',
                'invoiceNumber' => 'IN1234454',
                'invoiceDate'   => '2024-04-11',
                'charityNumber' => 123123123,
            ],
            'ultimateDebtorName'                => 'ABC Ltd',
            'ultimateDebtorIdentificationNumber'=> '11223344',
            'ultimateDebtorStreetName'          => 'Cavendish Square',
            'ultimateDebtorBuildingNumber'      => '33',
            'ultimateDebtorBuildingName'        => 'string',
            'ultimateDebtorCity'                => 'London',
            'ultimateDebtorCountry'             => 'GB',
            'ultimateDebtorPostCode'            => 'W1G 0PW',
        ];
    }

    // -------------------------------------------------
    // Helpers
    // -------------------------------------------------

    private function generateUuid(string $prefix, int $counter): string
    {
        // простой "uuid-подобный" id: уникальный в рамках процесса и похожий на реальные
        $random = bin2hex(random_bytes(8)); // 16 hex chars

        // формируем что-то вроде: pay-c65af008-bae1-42b5-bcf8-00000001abcd1234
        return sprintf(
            '%s-%s-%08x',
            $prefix,
            $this->formatAsUuidLike($random),
            $counter
        );
    }

    private function formatAsUuidLike(string $hex16): string
    {
        // hex16 длиной 16 символов -> fake UUID 8-4-4-4-12 (добиваем нулями)
        $hex = str_pad($hex16, 32, '0'); // 32 hex chars

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }
}
