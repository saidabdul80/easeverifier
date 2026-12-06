<?php

namespace App\Services;

use App\Models\ApiLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class BlockedAttemptLogger
{
    public function record(Request $request, User $user, string $code, string $message, int $status, string $source, ?int $branchId = null): void
    {
        try {
            ApiLog::query()->create([
                'user_id' => $user->id,
                'branch_id' => $branchId,
                'direction' => 'inbound',
                'endpoint' => $request->path(),
                'method' => $request->method(),
                'request_headers' => ApiLog::headerSummary($request->headers->all()),
                'request_body' => ApiLog::requestSummary($request->except(['api_key', 'branch', '_token'])),
                'response_status' => $status,
                'response_body' => $this->summary($code, $message, $status, $source),
                'ip_address' => $request->ip(),
            ]);
        } catch (Throwable $exception) {
            Log::error('Unable to record blocked customer attempt.', ['user_id' => $user->id, 'code' => $code, 'exception' => $exception::class]);
        }
    }

    public function markBlocked(ApiLog $log, string $code, string $message, int $status, string $source): void
    {
        try {
            $log->update(['response_status' => $status, 'response_body' => $this->summary($code, $message, $status, $source)]);
        } catch (Throwable $exception) {
            Log::error('Unable to record blocked customer outcome.', ['log_id' => $log->id, 'exception' => $exception::class]);
        }
    }

    private function summary(string $code, string $message, int $status, string $source): array
    {
        return [
            ...ApiLog::responseSummary(['success' => false, 'error_code' => $code, 'error' => $message], $status),
            'outcome' => 'blocked',
            'source' => $source,
        ];
    }
}
