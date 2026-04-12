<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use RuntimeException;
use App\Models\Payment;
use App\Models\Beneficiary;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAddress;
use Illuminate\Support\Facades\DB;
use App\Services\PaymentProviderFactory;
use App\DTOs\Payment\UpdateBeneficiaryDataDTO;

class UpdateBeneficiaryDataUseCase
{
    public function __construct(
        private PaymentProviderFactory $providerFactory,
    ) {
    }

    public function execute(Payment $payment, UpdateBeneficiaryDataDTO $dto): void
    {
        if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
            throw new RuntimeException('Payment is not on ON_REVIEW status.');
        }

        $payment->load('beneficiaryAccount.beneficiary.addresses', 'client');

        /** @var Beneficiary|null $beneficiary */
        $beneficiary = $payment->beneficiaryAccount?->beneficiary;

        if ($beneficiary === null) {
            throw new RuntimeException('Beneficiary is not attached to this payment.');
        }

        /** @var BeneficiaryAddress|null $address */
        $address = $beneficiary->addresses->first();

        if ($address === null) {
            $address = new BeneficiaryAddress([
                'beneficiary_id' => $beneficiary->id,
            ]);
        }

        if ($payment->client === null) {
            throw new RuntimeException('Payment has no associated client.');
        }

        $provider = $this->providerFactory->forClient($payment->client, $payment->provider);

        $originalStatus = $payment->status;

        DB::transaction(function () use ($payment, $beneficiary, $address, $dto, $originalStatus, $provider): void {
            $payment->status = PaymentStatusEnum::PREPARING->value;
            $payment->save();

            $beneficiary->name = $dto->beneficiary_name;
            $address->address_line1 = $dto->beneficiary_address_line1;
            $address->address_line2 = $dto->beneficiary_address_line2;
            $address->city = $dto->beneficiary_city;
            $address->postcode = $dto->beneficiary_postcode;
            $address->country = $dto->beneficiary_country;

            $beneficiary->save();
            $beneficiary->addresses()->save($address);

            if ($beneficiary->beneficiary_id !== null) {
                $payload = $this->buildBeneficiaryUpdatePayload($beneficiary, $address);

                if (!empty($payload)) {
                    $provider->updateBeneficiary(
                        $beneficiary->beneficiary_id,
                        $payload
                    );
                }
            }

            $payment->status = $originalStatus;
            $payment->save();
        });
    }

    private function buildBeneficiaryUpdatePayload(
        Beneficiary $beneficiary,
        BeneficiaryAddress $address
    ): array {
        $root = ['name' => $beneficiary->name];

        $root['address'] = [
            'addressLine1' => $address->address_line1,
            'addressLine2' => $address->address_line2,
            'city'         => $address->city,
            'postCode'     => $address->postcode,
            'country'      => $address->country,
        ];

        return $root;
    }
}
