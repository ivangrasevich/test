<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;
use App\Enums\PaymentStatusEnum;
use App\UseCases\Payments\UpdatePaymentStatusFromIfxUseCase;

class SyncIfxPaymentStatusesCommand extends Command
{
    /**
     * Имя консольной команды.
     */
    protected $signature = 'payments:sync-ifx-statuses';

    /**
     * Описание команды.
     */
    protected $description = 'Sync payment statuses with IFX for payments that have ifx_payment_id but are not in final state.';

    public function __construct(
        private readonly UpdatePaymentStatusFromIfxUseCase $updatePaymentStatusFromIfx,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Starting IFX payment status sync...');

        $finalStatuses = [
            PaymentStatusEnum::COMPLETED->value,
            PaymentStatusEnum::FAILED->value,
            PaymentStatusEnum::CANCELLED->value,
        ];

        Payment::query()
            ->whereNotNull('ifx_payment_id')
            ->whereNotIn('status', $finalStatuses)
            ->orderBy('id')
            ->chunkById(50, function ($payments): void {

                foreach ($payments as $payment) {
                    try {
                        $this->updatePaymentStatusFromIfx->execute($payment);
                    } catch (\Throwable $e) {
                        $this->error(sprintf(
                            'Failed to sync payment: %s',
                            $e->getMessage()
                        ));
                    }
                }
            });

        $this->info('IFX payment status sync finished.');

        return self::SUCCESS;
    }
}
