<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Requests;

use Spatie\LaravelData\Data;

final class FcbIntPaymentRequestDTO extends Data
{
    public function __construct(
        public FcbHeaderDTO $header,
        public string $transactionNo,
        public string $transactionTypeCode,
        public string $fromAccountNo,
        public string $toAccountNo,
        public float $transactionAmount,
        public string $transactionDate,
        public string $transactionCurrency,
        public string $beneficiaryName,
        public string $beneficiaryCountry,
        public string $beneficiarySwiftCode,
        public string $remitPurpose,
        public string $dmsIndex,
        public string $tresRefNumber,
        public string $brCode,
        public string $exchangeRateCode,
        public ?string $remarks1 = null,
        public ?string $remarks2 = null,
    ) {
    }

    public function toRequestPayload(): array
    {
        $data = [
            'transactionNo' => $this->transactionNo,
            'transactionTypeCode' => $this->transactionTypeCode,
            'fromAccountNo' => $this->fromAccountNo,
            'toAccountNo' => $this->toAccountNo,
            'transactionAmount' => $this->transactionAmount,
            'transactionDate' => $this->transactionDate,
            'transactionCurrency' => $this->transactionCurrency,
            'beneficiaryName' => $this->beneficiaryName,
            'beneficiaryCountry' => $this->beneficiaryCountry,
            'beneficiarySwiftCode' => $this->beneficiarySwiftCode,
            'remit_purpose' => $this->remitPurpose,
            'DMS_Index' => $this->dmsIndex,
            'Tres_Ref_Number' => $this->tresRefNumber,
            'BRCode' => $this->brCode,
            'exchangeRateCode' => $this->exchangeRateCode,
        ];

        if ($this->remarks1 !== null) {
            $data['remarks1'] = $this->remarks1;
        }

        if ($this->remarks2 !== null) {
            $data['remarks2'] = $this->remarks2;
        }

        return [
            'header' => $this->header->toArray(),
            'data' => $data,
        ];
    }
}
