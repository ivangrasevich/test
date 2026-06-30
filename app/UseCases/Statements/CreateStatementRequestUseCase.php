<?php

declare(strict_types=1);

namespace App\UseCases\Statements;

use App\DTOs\Statement\CreateStatementRequestData;
use App\Enums\BankEnum;
use App\Enums\StatementRequestStatusEnum;
use App\Enums\StatementSourceEnum;
use App\Exceptions\BusinessException;
use App\Jobs\Statements\FetchStatementJob;
use App\Models\Client;
use App\Models\ProviderAccount;
use App\Models\StatementRequest;
use Illuminate\Database\UniqueConstraintViolationException;

class CreateStatementRequestUseCase
{
    public function execute(Client $client, CreateStatementRequestData $data): StatementRequest
    {
        $source = BankEnum::from($data->provider)->source();

        $providerAccount = ProviderAccount::query()->firstOrCreate(
            [
                'client_id' => $client->id,
                'provider' => $data->provider,
                'external_id' => $data->account,
                'currency' => strtoupper($data->currency),
            ],
            [
                'source' => $source,
                'is_active' => true,
            ]
        );

        $statementRequest = new StatementRequest;
        $statementRequest->client_id = $client->id;
        $statementRequest->provider_account_id = $providerAccount->id;
        $statementRequest->transaction_id = $data->transaction_id;
        $statementRequest->status = StatementRequestStatusEnum::NEW;
        $statementRequest->source = $source;
        $statementRequest->period_from = $data->period_from;
        $statementRequest->period_to = $data->period_to;
        $statementRequest->auto_send_to_magma = $data->auto_send_to_magma;
        $statementRequest->delivery_email = $data->delivery_email;
        $statementRequest->origin = $data->origin;

        try {
            $statementRequest->save();
        } catch (UniqueConstraintViolationException) {
            throw new BusinessException('Statement request with this transaction_id already exists');
        }

        if ($source === StatementSourceEnum::SELF) {
            FetchStatementJob::dispatch($statementRequest->id);
        }

        return $statementRequest;
    }
}
