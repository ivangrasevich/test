<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payment;

use App\Models\Client;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Exceptions\BusinessException;
use App\DTOs\Payment\ClientPaymentRequestData;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\UseCases\Payments\CreatePaymentRequestUseCase;

class PaymentRequestController extends Controller
{
    public function store(
        StorePaymentRequest $request,
        CreatePaymentRequestUseCase $useCase
    ): JsonResponse {
        if (empty($request->header('Origin'))) {
            throw new BusinessException('Origin header not set');
        }

        /** @var Client $client */
        $client = $request->attributes->get('client');

        $data = ClientPaymentRequestData::from([
            ...$request->validated()['data'],
            'origin' => $request->header('Origin'),
        ]);

        $payment = $useCase->execute($data, $client);

        return response()->json([
            'id'     => $payment->id,
            'status' => $payment->status,
        ], 201);
    }
}
