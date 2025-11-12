<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq;

use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponseDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsListResponseDTO;

final class LocalIbamqHttpRepository implements IbanqHttpRepositoryInterface
{
    public function wallets(int $offset = 0, int $limit = 50): IbanqWalletsListResponseDTO
    {
        // имитация реального ответа /api/wallets
        $response = [
            'data' => [
                [
                    'id'       => 'wal_001',
                    'iban'     => 'GB29NWBK60161331926819',
                    'swift'    => 'NWBKGB2L',
                    'currency' => 'GBP',
                    'balances' => [
                        ['currency' => 'GBP', 'amount' => '15234.77'],
                        ['currency' => 'USD', 'amount' => '0.00'],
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
                        ['currency' => 'USD', 'amount' => '120.00'],
                    ],
                    'name'     => 'Ops EUR Wallet',
                ],
            ],
            'meta' => [
                'total'  => 2,           // общее кол-во (для примера — 2)
                'offset' => $offset,     // эхо параметров пагинации
                'limit'  => $limit,
            ],
        ];

        return IbanqWalletsListResponseDTO::from($response);
    }

    public function wallet(string $walletId): IbanqWalletResponseDTO
    {
        // имитация ответа /api/wallets/{id}
        $map = [
            'wal_001' => [
                'id'       => 'wal_001',
                'iban'     => 'GB29NWBK60161331926819',
                'swift'    => 'NWBKGB2L',
                'currency' => 'GBP',
                'balances' => [
                    ['currency' => 'GBP', 'amount' => '15234.77'],
                    ['currency' => 'USD', 'amount' => '0.00'],
                ],
                'name'     => 'Main GBP Wallet',
            ],
            'wal_002' => [
                'id'       => 'wal_002',
                'iban'     => 'DE89370400440532013000',
                'swift'    => 'COBADEFFXXX',
                'currency' => 'EUR',
                'balances' => [
                    ['currency' => 'EUR', 'amount' => '9876.54'],
                    ['currency' => 'USD', 'amount' => '120.00'],
                ],
                'name'     => 'Ops EUR Wallet',
            ],
        ];

        $payload = $map[$walletId] ?? [
            'id'       => $walletId,
            'iban'     => 'FR1420041010050500013M02606',
            'swift'    => 'PSSTFRPPMON',
            'currency' => 'EUR',
            'balances' => [
                ['currency' => 'EUR', 'amount' => '0.00'],
            ],
            'name'     => 'Mock Wallet',
        ];

        return IbanqWalletResponseDTO::from($payload);
    }
}
