<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB;

use App\HttpRepositories\FCB\Requests\FcbIntPaymentRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbTransactionInquiryRequestDTO;
use App\HttpRepositories\FCB\Responses\FcbPaymentResponseDTO;
use App\HttpRepositories\FCB\Requests\FcbAccountValidationRequestDTO;
use App\HttpRepositories\FCB\Responses\FcbAccountValidationResponseDTO;
use App\HttpRepositories\FCB\Responses\PaymentInquiryResult;
use App\Models\Payment;

interface FcbHttpRepositoryInterface
{
    /**
     * Валидация банковского счёта.
     */
    public function validateAccount(FcbAccountValidationRequestDTO $dto): FcbAccountValidationResponseDTO;

    /**
     * Создание международного платежа (INT).
     */
    public function createIntPayment(FcbIntPaymentRequestDTO $dto): FcbPaymentResponseDTO;

    /**
     * Проверка статуса платежа.
     */
    public function inquire(FcbTransactionInquiryRequestDTO $dto): PaymentInquiryResult;
}
