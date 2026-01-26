<?php
declare(strict_types=1);

namespace App\Http\Controllers\Payment;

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
//        if (empty($request->header('Origin'))) {
//            throw new BusinessException('Origin header not set');
//        }
//
//        $data = ClientPaymentRequestData::from([
//            ...$request->validated()['data'],
//            'origin' => $request->header('Origin'),
//        ]); //todo

        $data = ClientPaymentRequestData::from([$request->validated()['data']]);

        $payment = $useCase->execute($data);

        return response()->json([
            'id'     => $payment->id,
            'status' => $payment->status,
        ], 201);
    }
}
