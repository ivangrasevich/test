<?php

declare(strict_types=1);

namespace App\UseCases\Statements;

use App\DTOs\Statement\StatementTransactionData;
use App\Enums\StatementRequestStatusEnum;
use App\Exceptions\BusinessException;
use App\HttpRepositories\Ibanq\IbanqHttpRepository;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletTransactionResponse;
use App\Models\ClientProviderConfig;
use App\Models\StatementRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Throwable;

readonly class FetchStatementUseCase
{
    public function __construct(
        private SaveStatementTransactionsUseCase $saveUseCase,
    ) {}

    public function execute(int $statementRequestId): void
    {
        $statementRequest = StatementRequest::query()->with('providerAccount', 'client')->findOrFail($statementRequestId);

        $statementRequest->status = StatementRequestStatusEnum::PROCESSING;
        $statementRequest->save();

        try {
            $transactions = $this->fetchFromProvider($statementRequest);
            $this->saveUseCase->execute($statementRequest, $transactions);
        } catch (Throwable $e) {
            $statementRequest->status = StatementRequestStatusEnum::FAILED;
            $statementRequest->error_message = $e->getMessage();
            $statementRequest->save();

            throw $e;
        }
    }

    /** @return StatementTransactionData[]
     * @throws BusinessException
     */
    private function fetchFromProvider(StatementRequest $statementRequest): array
    {
        $account = $statementRequest->providerAccount;
        $provider = $account->provider;

        return match ($provider) {
            'ibanq' => $this->fetchFromIbanq($statementRequest),
            default => throw new BusinessException("Statement fetching not implemented for provider: $provider"),
        };
    }

    /** @return StatementTransactionData[]
     * @throws BusinessException
     */
    private function fetchFromIbanq(StatementRequest $statementRequest): array
    {
        $account = $statementRequest->providerAccount;
        $client = $statementRequest->client;

        try {
            $config = ClientProviderConfig::query()
                ->where('client_id', $client->id)
                ->where('provider', 'ibanq')
                ->where('is_active', true)
                ->firstOrFail();
        } catch (ModelNotFoundException) {
            throw new BusinessException("No active IBANQ config for client [$client->slug]");
        }

        $credentials = $config->getDecryptedCredentials();
        $repo = new IbanqHttpRepository(
            credentials: $credentials,
            tokenCacheKey: "ibanq-token-$client->slug",
        );

        $walletId = $account->external_id;
        $currency = $account->currency;

        $transactions = [];
        $offset = 0;
        $limit = 50;

        do {
            $page = $repo->walletTransactionsV2($walletId, $currency, [
                'dateFrom' => $statementRequest->period_from->format('Y-m-d'),
                'dateTo' => $statementRequest->period_to->format('Y-m-d'),
                'offset' => $offset,
                'limit' => $limit,
            ]);

            foreach ($page->items as $item) {
                $transactions[] = $this->mapIbanqTransaction($item, $currency);
            }

            $offset += $limit;

            if (count($page->items) < $limit) {
                break;
            }
        } while ($offset < $page->total);

        return $transactions;
    }

    private function mapIbanqTransaction(IbanqWalletTransactionResponse $item, string $fallbackCurrency): StatementTransactionData
    {
        return new StatementTransactionData(
            external_transaction_id: $item->id,
            transaction_date: $item->date,
            amount: (int) round((float) ($item->amount['amount'] ?? '0') * 100),
            direction: $item->type,
            currency: $item->amount['currency'] ?? $fallbackCurrency,
            counterparty_name: $item->otherParty,
            counterparty_account: $item->accountNumber,
            counterparty_swift: $item->swiftBic,
            counterparty_sort_code: $item->sortCode,
            reference: $item->reference,
            reason_for_return: $item->reasonForReturn,
        );
    }
}
