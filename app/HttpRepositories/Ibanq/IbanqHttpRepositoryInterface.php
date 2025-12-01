<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq;

use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqPaymentResponse;
use App\HttpRepositories\Ibanq\Requests\CreatePaymentRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsResponseList;
use App\HttpRepositories\Ibanq\Requests\ListBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiariesResponseList;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiaryAccountRequestDTO;
use App\HttpRepositories\Ibanq\Requests\ListBeneficiariesAccountsRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiaryAccountListResponse;

interface IbanqHttpRepositoryInterface
{
    public function wallets(int $offset = 0, int $limit = 50): IbanqWalletsResponseList;

    public function wallet(string $id): IbanqWalletResponse;

    public function listBeneficiaries(string $uniqueReference): IbanqBeneficiariesResponseList;

    public function createBeneficiary(CreateBeneficiariesRequestDTO $dto): string;

    public function approveBeneficiary(string $beneficiaryId): void;

    public function listBeneficiaryAccounts(string $beneficiaryId): IbanqBeneficiaryAccountListResponse;

    public function addBeneficiaryAccount(string $beneficiaryId, CreateBeneficiaryAccountRequestDTO $dto): string;

    public function createPayment(CreatePaymentRequestDTO $dto): string;

    public function viewPayment(string $id): IbanqPaymentResponse;
}

//interface IbanqHttpRepositoryInterface
//{
//    public function listWallets(array $query = []): IbanqWalletsResponseList;
//
//    public function viewWallet(string $walletId): IbanqWalletResponse;
//
//    public function viewWalletTransactions(string $walletId, array $query = []): array;
//
//    public function listBeneficiaries(ListBeneficiariesRequestDTO $filters): IbanqBeneficiariesResponseList;
//
//    public function createBeneficiary(CreateBeneficiariesRequestDTO $beneficiariesRequestDTO): string;
//
//    public function viewBeneficiary(string $beneficiaryId): array;
//
//    public function updateBeneficiary(string $beneficiaryId, array $payload): void;
//
//    public function deleteBeneficiary(string $beneficiaryId): void;
//
//    public function listBeneficiaryAccounts(ListBeneficiariesAccountsRequestDTO $beneficiaryId): array;
//
//    public function addBeneficiaryAccount(string $beneficiaryId, array $payload): string;
//
//    public function viewBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId): array;
//
//    public function updateBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId, array $payload): void;
//
//    public function deleteBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId): void;
//
//    public function createPayment(CreatePaymentRequestDTO $payload): string;
//
//    public function listPayments(array $filters = []): array;
//
//    public function viewPayment(string $paymentId): array;
//}

//Давай перейдем к реализации. Я уже создал job
//
//<?php
//declare(strict_types=1);
//
//namespace App\Jobs\Payments;
//
//use App\UseCases\Payments\PreparePaymentUseCase;
//use Throwable;
//use Illuminate\Bus\Queueable;
//use Illuminate\Queue\SerializesModels;
//use Illuminate\Queue\InteractsWithQueue;
//use Illuminate\Contracts\Queue\ShouldQueue;
//use Illuminate\Foundation\Bus\Dispatchable;
//
//class PreparePaymentJob implements ShouldQueue
//{
//    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
//
//    public int $tries = 1;
//    public int $timeout = 200;
//
//    public function __construct(
//        public readonly int $paymentId,
//    ) {
//    }
//
//    public function handle(PreparePaymentUseCase $paymentsUseCase): void
//    {
//        $paymentsUseCase->execute($this->paymentId);
//    }
//
//    public function failed(Throwable $exception): void
//    {
//        parent::failed($exception);
//    }
//}
//
//и UseCase
//
//<?php
//
//declare(strict_types=1);
//
//namespace App\UseCases\Payments;
//
//use App\Enums\PaymentStatusEnum;
//use App\Models\Payment;
//use App\Models\MagmaPaymentRequest;
//use App\Models\BeneficiaryAccount;
//use Illuminate\Support\Facades\DB;
//
//final readonly class PreparePaymentUseCase
//{
//    public function __construct(
//        private EnsureBeneficiaryAndAccountUseCase $beneficiaryUseCase,
//    ) {
//    }
//
//    public function execute(int $paymentId): void
//    {
//        /** @var Payment|null $payment */
//        $payment = Payment::query()
//            ->with('magmaPaymentRequest')
//            ->find($paymentId);
//
//        if ($payment === null) {
//            return;
//        }
//
//        if (!in_array($payment->status, [PaymentStatusEnum::NEW->value, PaymentStatusEnum::FAILED->value])) {
//            return;
//        }
//
//        DB::transaction(function () use ($payment): void {
//            // 1. Переводим статус в PREPARING
//            $payment->status = PaymentStatusEnum::PREPARING->value;
//            $payment->save();
//
//            /** @var MagmaPaymentRequest $magma */
//            $magma = $payment->magmaPaymentRequest;
//
//            // 2. Обеспечиваем наличие Beneficiary + BeneficiaryAccount
//            /** @var BeneficiaryAccount $beneficiaryAccount */
//            $beneficiaryAccount = $this->beneficiaryUseCase->execute($payment, $magma);
//
//            // 3. Привязываем аккаунт и отправляем платёж на ревью
//            $payment->beneficiary_account_id = $beneficiaryAccount->id;
//            $payment->status = PaymentStatusEnum::ON_REVIEW->value;
//            $payment->save();
//        });
//    }
//}
//
//Нужно их подправить под мое флоу. Пока не нужно создавать дополнительные useCase или таски, просто пропиши всю логику в этом useCase а потом уже будем думать над структурой, если все будет хорошо работаться.
