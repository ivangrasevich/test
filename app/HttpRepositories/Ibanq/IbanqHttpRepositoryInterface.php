<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq;

use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponseDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsListResponseDTO;

interface IbanqHttpRepositoryInterface
{
    public function wallets(int $offset = 0, int $limit = 50): IbanqWalletsListResponseDTO;

    public function wallet(string $walletId): IbanqWalletResponseDTO;
}
