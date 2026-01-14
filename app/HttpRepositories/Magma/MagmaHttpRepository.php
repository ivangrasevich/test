<?php
declare(strict_types=1);

namespace App\HttpRepositories\Magma;

use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;
use App\HttpRepositories\Magma\Requests\NotifyPaymentStatusRequestDTO;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Client\PendingRequest;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqPaymentResponse;
use App\HttpRepositories\Ibanq\Requests\CreatePaymentRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsResponseList;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiariesResponseList;
use App\HttpRepositories\Ibanq\Requests\CreateThirdPartyPaymentRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiaryAccountRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiaryAccountListResponse;

class MagmaHttpRepository implements MagmaHttpRepositoryInterface
{
    public function notifyPaymentStatus(NotifyPaymentStatusRequestDTO $DTO): void
    {
         $this->baseRequest()->get('api/en-GB/v1/banking/integrations/webhook/ifx ', $DTO->jsonSerialize());
    }

    private function baseRequest(): PendingRequest
    {
        return Http::baseUrl(config('services.magma.domain_api'))
            ->withHeaders(['Access-Token' => config('services.magma.access_key')])
            ->connectTimeout(20)
            ->timeout(20);
    }


}
