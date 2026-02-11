<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;
use App\Enums\PaymentStatusEnum;
use App\UseCases\Payments\UpdatePaymentStatusUseCase;

class SyncPaymentStatusesCommand extends Command
{
    /**
     * Имя консольной команды.
     */
    protected $signature = 'payments:sync-statuses';

    /**
     * Описание команды.
     */
    protected $description = 'Sync payment statuses with bank providers (IBANQ, FCB) for payments that have external_payment_id but are not in final state.';

    public function __construct(
        private readonly UpdatePaymentStatusUseCase $updatePaymentStatusFromIfx,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Starting payment status sync...');
        Payment::query()
            ->whereNotNull('external_payment_id')
            ->where('status', PaymentStatusEnum::CREATED_IN_BANK->value)
            ->orderBy('id')
            ->chunkById(50, function ($payments): void {

                foreach ($payments as $payment) {
                    try {
                        $this->updatePaymentStatusFromIfx->execute($payment);
                    } catch (\Throwable $e) {
                        $this->error(sprintf(
                            'Failed to sync payment #%d: %s',
                            $payment->id,
                            $e->getMessage()
                        ));
                    }
                }
            });

        $this->info('Payment status sync finished.');

        return self::SUCCESS;
    }
}
