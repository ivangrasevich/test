<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\StatementRequestStatusEnum;
use App\Enums\StatementSourceEnum;
use App\Jobs\Statements\FetchStatementJob;
use App\Models\StatementRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ResetStuckStatementRequestsCommand extends Command
{
    protected $signature = 'statements:reset-stuck';

    protected $description = 'Reset statement requests stuck in processing for more than 10 minutes';

    private const STUCK_MINUTES = 10;

    private const MAX_ATTEMPTS = 3;

    public function handle(): void
    {
        $threshold = Carbon::now()->subMinutes(self::STUCK_MINUTES);

        $stuck = StatementRequest::query()
            ->where('status', StatementRequestStatusEnum::PROCESSING)
            ->where('updated_at', '<', $threshold)
            ->get();

        foreach ($stuck as $request) {
            DB::transaction(function () use ($request) {
                /** @var StatementRequest|null $fresh */
                $fresh = StatementRequest::query()
                    ->where('id', $request->id)
                    ->where('status', StatementRequestStatusEnum::PROCESSING)
                    ->lockForUpdate()
                    ->first();

                if ($fresh === null) {
                    return;
                }

                $attempts = $fresh->attempts + 1;

                if ($attempts >= self::MAX_ATTEMPTS) {
                    $fresh->status = StatementRequestStatusEnum::FAILED;
                    $fresh->error_message = 'Automatically failed after '.self::MAX_ATTEMPTS.' stuck resets';
                    $fresh->attempts = $attempts;
                    $fresh->save();

                } else {
                    $fresh->status = StatementRequestStatusEnum::NEW;
                    $fresh->attempts = $attempts;
                    $fresh->save();

                    if ($fresh->source === StatementSourceEnum::SELF) {
                        FetchStatementJob::dispatch($fresh->id)->afterCommit();
                    }

                }
            });
        }
    }
}
