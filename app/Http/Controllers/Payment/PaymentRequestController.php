<?php
declare(strict_types=1);

namespace App\Http\Controllers\Payment;

use App\DTOs\ClientPaymentRequestData;
use App\Http\Controllers\Controller;
use App\UseCases\CreatePaymentRequestUseCase;
use Illuminate\Contracts\View\View;
use Illuminate\Contracts\View\Factory;
use App\Exceptions\ModuleNotFoundException;
use Illuminate\Contracts\Foundation\Application;
use App\Http\Controllers\Traits\HasPermissionTrait;
use App\Http\Controllers\Traits\HasNotificationTrait;

class PaymentRequestController extends Controller
{
    public function store(StorePaymentRequest $request, CreatePaymentRequestUseCase $useCase)
    {
        $paymentDto = ClientPaymentRequestData::from($request->validated());

        $paymentRequest = $useCase->execute($paymentDto);

        return response()->json([
            'id'     => $paymentRequest->id,
            'status' => $paymentRequest->status->value,
        ], 201);
    }
}
