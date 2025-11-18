<?php
declare(strict_types=1);

namespace App\Http\Controllers\Payment;

use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\UseCases\CreatePaymentRequestUseCase;
use App\DTOs\Payment\ClientPaymentRequestData;
use App\Http\Requests\Payment\StorePaymentRequest;

class PaymentRequestController extends Controller
{
    public function store(StorePaymentRequest $request, CreatePaymentRequestUseCase $useCase): JsonResponse
    {
        $dto = ClientPaymentRequestData::from($request->validated()['data']);

        $payment = $useCase->execute($dto);

        return response()->json([
            'id'     => $payment->id,
            'status' => $payment->status,
        ], 201);
    }
}
