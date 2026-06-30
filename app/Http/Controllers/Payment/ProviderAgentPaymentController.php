<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payment;

use App\Models\Client;
use App\Models\Payment;
use App\Enums\BankEnum;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Enums\PaymentStatusEnum;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\Payment\AgentPaymentCompleteRequest;

class ProviderAgentPaymentController extends Controller
{
    public function getPayments(): JsonResponse
    {
        /** @var Client $client */
        $client = request()->attributes->get('client');

        $agentProviders = array_map(
            static fn (BankEnum $bank) => $bank->value,
            array_filter(BankEnum::cases(), static fn (BankEnum $bank) => $bank->isAgent())
        );

        $items = Payment::query()
            ->with('magmaPaymentRequest')
            ->where('client_id', $client->id)
            ->whereIn('provider', $agentProviders)
            ->where('status', PaymentStatusEnum::APPROVED->value)
            ->orderBy('id')
            ->get()
            ->map(fn (Payment $payment) => $this->formatPaymentItem($payment));

        return response()->json(['items' => $items]);
    }

    public function ack(int $id): JsonResponse
    {
        /** @var Client $client */
        $client = request()->attributes->get('client');

        $updated = DB::transaction(function () use ($id, $client) {
            $payment = Payment::query()
                ->where('id', $id)
                ->where('client_id', $client->id)
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                return null;
            }

            $bank = BankEnum::tryFrom($payment->provider);
            if ($bank === null || !$bank->isAgent()) {
                return 'invalid_provider';
            }

            if ($payment->status !== PaymentStatusEnum::APPROVED->value) {
                return $payment->status;
            }

            $payment->status = PaymentStatusEnum::PROCESSING_AGENT->value;
            $payment->save();

            if ($payment->magmaPaymentRequest !== null) {
                $payment->magmaPaymentRequest->status = PaymentStatusEnum::PROCESSING_AGENT->value;
                $payment->magmaPaymentRequest->save();
            }

            return PaymentStatusEnum::PROCESSING_AGENT->value;
        });

        if ($updated === null) {
            abort(404);
        }

        if ($updated === 'invalid_provider') {
            return response()->json(['error' => 'Payment provider is not agent-processed'], 422);
        }

        if ($updated !== PaymentStatusEnum::PROCESSING_AGENT->value) {
            return response()->json(['error' => 'Payment already taken or completed'], 409);
        }

        return response()->json(['status' => PaymentStatusEnum::PROCESSING_AGENT->value]);
    }

    public function complete(AgentPaymentCompleteRequest $request, int $id): JsonResponse
    {
        /** @var Client $client */
        $client = $request->attributes->get('client');

        $payment = Payment::query()
            ->with('magmaPaymentRequest')
            ->where('id', $id)
            ->where('client_id', $client->id)
            ->first();

        if ($payment === null) {
            abort(404);
        }

        $bank = BankEnum::tryFrom($payment->provider);
        if ($bank === null || !$bank->isAgent()) {
            return response()->json(['error' => 'Payment provider is not agent-processed'], 422);
        }

        if (in_array($payment->status, [
            PaymentStatusEnum::CREATED_IN_BANK->value,
            PaymentStatusEnum::COMPLETED->value,
            PaymentStatusEnum::FAILED->value,
            PaymentStatusEnum::CANCELLED->value,
        ], true)) {
            return response()->json(['status' => $payment->status]);
        }

        if ($payment->status !== PaymentStatusEnum::PROCESSING_AGENT->value) {
            return response()->json(['error' => 'Payment is not in processing state'], 409);
        }

        $data = $request->validated();

        if ($data['status'] === 'failed') {
            $payment->status = PaymentStatusEnum::FAILED->value;
            $payment->save();

            if ($payment->magmaPaymentRequest !== null) {
                $payment->magmaPaymentRequest->status = PaymentStatusEnum::FAILED->value;
                $payment->magmaPaymentRequest->save();
            }

            return response()->json(['status' => PaymentStatusEnum::FAILED->value]);
        }

        $externalId = $data['external_payment_id'] ?? ($payment->provider . '_' . $payment->id);

        $payment->external_payment_id = $externalId;
        $payment->status = PaymentStatusEnum::CREATED_IN_BANK->value;
        $payment->save();

        if ($payment->magmaPaymentRequest !== null) {
            $payment->magmaPaymentRequest->status = PaymentStatusEnum::CREATED_IN_BANK->value;
            $payment->magmaPaymentRequest->save();
        }

        return response()->json(['status' => PaymentStatusEnum::CREATED_IN_BANK->value]);
    }

    private function formatPaymentItem(Payment $payment): array
    {
        $magma = $payment->magmaPaymentRequest;

        return [
            'id' => $payment->id,
            'status' => $payment->status,
            'provider' => $payment->provider,
            'amount' => $payment->amount / 100,
            'currency' => $payment->currency,
            'transaction_id' => $magma?->transaction_id,
            'full_reference' => $magma?->full_reference,
            'payee' => [
                'name' => $magma?->payee_name,
                'inn' => $magma?->payee_inn,
                'account_number' => $magma?->payee_account_number,
                'iban' => $magma?->payee_iban,
                'swift_code' => $magma?->payee_swift_code,
                'code_vo' => $magma?->payee_code_vo,
                'bank_name' => $magma?->payee_bank_name,
            ],
            'payer' => [
                'name' => $magma?->payer_name,
                'iban' => $magma?->payer_iban,
                'account_number' => null,
            ],
        ];
    }
}
