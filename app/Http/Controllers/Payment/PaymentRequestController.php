<?php
declare(strict_types=1);

namespace App\Http\Controllers\Payment;

use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\DTOs\Payment\ClientPaymentRequestData;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\UseCases\Payments\CreatePaymentRequestUseCase;

class PaymentRequestController extends Controller
{
    public function store(StorePaymentRequest $request, CreatePaymentRequestUseCase $useCase): JsonResponse
    {
        $payment = $useCase->execute(ClientPaymentRequestData::from($request->validated()['data']));

        return response()->json([
            'id'     => $payment->id,
            'status' => $payment->status,
        ], 201);
    }
}
