<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Requests;

use Spatie\LaravelData\Data;

/**
 * FCB INT Payment Request DTO according to MAGMAH2H specification.
 *
 * Per FCB spec (page 10-13): INT Payment for international transfers.
 * Endpoint: IFSWebServices_D
 */
final class FcbIntPaymentRequestDTO extends Data
{
    public function __construct(
        public FcbHeaderDTO $header,

        // Core transaction fields (BUSINESS)
        public string $transactionNo,
        public string $fromAccountNo,  // Debit account (selected by currency)
        public string $toAccountNo,    // Beneficiary account
        public float $transactionAmount,
        public string $transactionDate, // Format: "YYYY-MM-DDTHH:mm:ss.sss"
        public string $transactionCurrency,
        public ?string $toBranch = null,       // Beneficiary branch code (5 chars, required)

        // Optional transaction fields
        public ?string $fromBranch = null,
        public ?string $debitRemarks = null,
        public ?string $creditRemarks = null,

        // Required otherPaymentDetails (BUSINESS)
        public string $beneficiaryName = '',
        public string $beneficiaryCountry = '',
        public string $beneficiarySwiftCode = '',
        public string $remarks1 = '',
        public string $remitPurpose = '',

        // BRCode - required per FCB spec, configured value
        public string $brCode = '',

        // Optional otherPaymentDetails
        public ?string $purpose = null,
        public ?string $remittanceInfo1 = null,
        public ?string $remittanceInfo2 = null,
        public ?string $remittanceInfo3 = null,
        public ?string $remittanceInfo4 = null,
        public ?string $beneficiaryAddr1 = null,
        public ?string $beneficiaryAddr2 = null,
        public ?string $beneficiaryAddr3 = null,
        public ?string $beneficiaryBankCode = null,
        public ?string $beneficiaryBranchCode = null,

        // Additional required fields per FCB spec
        public ?string $dmsIndex = null,
        public ?string $tresRefNumber = null,
        public string $exchangeRateCode = '',
        public ?string $remarks2 = null,
        public string $chargeOption = 'OUR',
    ) {}

    /**
     * Формирует payload для HTTP-запроса согласно документации FCB.
     *
     * Per FCB spec (page 10-12): INT Payment request structure.
     */
    public function toRequestPayload(): array
    {
        $data = [
            'transactionNo'       => $this->transactionNo,
            'transactionTypeCode' => 'INT',
            'fromAccountNo'       => $this->fromAccountNo,
            'toAccountNo'         => $this->toAccountNo,
            'toBranch'            => $this->toBranch,
            'transactionAmount'   => $this->transactionAmount,
            'transactionDate'     => $this->transactionDate,
            'transactionCurrency' => $this->transactionCurrency,
        ];

        if ($this->fromBranch !== null) {
            $data['fromBranch'] = $this->fromBranch;
        }

        if ($this->debitRemarks !== null) {
            $data['debitRemarks'] = $this->debitRemarks;
        }

        if ($this->creditRemarks !== null) {
            $data['creditRemarks'] = $this->creditRemarks;
        }

        $data['otherPaymentDetails'] = $this->buildOtherPaymentDetails();

        return [
            'header' => $this->header->toArray(),
            'data'   => $data,
        ];
    }

    private function buildOtherPaymentDetails(): array
    {
        $details = [
            'beneficiaryName'      => $this->beneficiaryName,
            'beneficiaryCountry'   => $this->beneficiaryCountry,
            'beneficiarySwiftCode' => $this->beneficiarySwiftCode,
            'chargeOption'         => $this->chargeOption,
            'DMS_Index'            => $this->dmsIndex,
            'Tres_Ref_Number'      => $this->tresRefNumber,
            'BRCode'               => $this->brCode,
            'exchangeRateCode'     => $this->exchangeRateCode,
            'remarks1'             => $this->remarks1,
            'remarks2'             => $this->remarks2,
            'remit_purpose'        => $this->remitPurpose,
        ];

        if ($this->purpose !== null) {
            $details['purpose'] = $this->purpose;
        }

        if ($this->remittanceInfo1 !== null) {
            $details['remittanceInfo1'] = $this->remittanceInfo1;
        }

        if ($this->remittanceInfo2 !== null) {
            $details['remittanceInfo2'] = $this->remittanceInfo2;
        }

        if ($this->remittanceInfo3 !== null) {
            $details['remittanceInfo3'] = $this->remittanceInfo3;
        }

        if ($this->remittanceInfo4 !== null) {
            $details['remittanceInfo4'] = $this->remittanceInfo4;
        }

        if ($this->beneficiaryAddr1 !== null) {
            $details['beneficiaryAddr1'] = $this->beneficiaryAddr1;
        }

        if ($this->beneficiaryAddr2 !== null) {
            $details['beneficiaryAddr2'] = $this->beneficiaryAddr2;
        }

        if ($this->beneficiaryAddr3 !== null) {
            $details['beneficiaryAddr3'] = $this->beneficiaryAddr3;
        }

        if ($this->beneficiaryBankCode !== null) {
            $details['beneficiaryBankCode'] = $this->beneficiaryBankCode;
        }

        if ($this->beneficiaryBranchCode !== null) {
            $details['beneficiaryBranchCode'] = $this->beneficiaryBranchCode;
        }

        return $details;
    }
}
