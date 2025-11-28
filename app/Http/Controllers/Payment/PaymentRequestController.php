<?php
declare(strict_types=1);

namespace App\Http\Controllers\Payment;

use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;
use App\HttpRepositories\Ibanq\Requests\ListBeneficiariesRequestDTO;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\DTOs\Payment\ClientPaymentRequestData;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\UseCases\Payments\CreatePaymentRequestUseCase;

class PaymentRequestController extends Controller
{
    public function store(StorePaymentRequest $request, CreatePaymentRequestUseCase $useCase, IbanqHttpRepositoryInterface $q ): JsonResponse
    {
//        $filters = new ListBeneficiariesRequestDTO(
//            uniqueReference: '$ctx->uniqueReference',
//            country: 'UZB',
//            type: 'individual',
//            name: null,
//            workflowStatus: null,
//            canApprove: null,
//            offset: 0,
//            limit: 1,
//        );
//
//
//        $e = $q->listBeneficiaries($filters);
//
//dd($e);
        $payment = $useCase->execute(ClientPaymentRequestData::from($request->validated()['data']));

        return response()->json([
            'id'     => $payment->id,
            'status' => $payment->status,
        ], 201);
    }
}

//private function createRemotePayment(
//        Payment $payment,
//        MagmaPaymentRequest $magma,
//        BeneficiaryAccount $account,
//        PreparedPaymentContext $ctx,
//    ): void {
//        // TODO: привести к реальному формату Ibanq (minor/decimal + exponent)
//        $amount = $ctx->amountMinor / 100;
//
//        $charityNumber = $payment->charity_number !== null
//            ? (int) $payment->charity_number
//            : null;
//
//        $purposeOfPayment = new PurposeOfPaymentDTO(
//            purposeCode: $payment->purpose_code,
//            invoiceNumber: $payment->invoice_number,
//            invoiceDate: $payment->invoice_date?->toDateString(),
//            charityNumber: $charityNumber,
//        );
//
//        $beneficiaryAccountId = $account->ifx_account_id;
//        if ($beneficiaryAccountId === null) {
//            throw new RuntimeException('Beneficiary account id is missing for payment creation');
//        }
//        $requestDto = new CreatePaymentRequestDTO(
//            beneficiaryAccountId: $beneficiaryAccountId,
//            amount: $amount,
//            currency: $ctx->currency,
//            reference: $ctx->reference,
//            sendOn: $payment->send_on?->toDateString(),
//            arriveBy: $payment->arrive_by?->toDateString(),
//            paymentMethod: $payment->payment_method,
//            purposeOfPayment: $purposeOfPayment,
//        );
//
//        $ifxPaymentIdResponse = $this->ibanq->createPayment($requestDto);
//
//        if (empty($ifxPaymentIdResponse)) {
//            throw new RuntimeException('Empty IFX payment id returned from Ibanq');
//        }
//
//        $payment->ifx_payment_id = $ifxPaymentIdResponse;
//        $payment->status = PaymentStatusEnum::CREATED_ON_IFX->value;
//        $payment->save();
//
//        $magma->status = PaymentStatusEnum::CREATED_ON_IFX->value;
//        $magma->save();
//    }
