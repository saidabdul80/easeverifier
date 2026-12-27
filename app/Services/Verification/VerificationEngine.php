<?php

namespace App\Services\Verification;

use App\Models\ApiKey;
use App\Models\ApiLog;
use App\Models\Branch;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Models\VerificationService;
use App\Notifications\InsufficientBalanceNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VerificationEngine
{
    protected ?string $apiKeyEnvironment = null;

    protected bool $isTestMode = false;

    protected ?Branch $activeBranch = null;

    /**
     * Set the API key environment (test/live).
     */
    public function setEnvironment(?ApiKey $apiKey): self
    {
        if ($apiKey) {
            $this->apiKeyEnvironment = $apiKey->environment;
            $this->isTestMode = $apiKey->environment === 'test';
            $this->activeBranch = $apiKey->branch;
        }

        return $this;
    }

    /**
     * Perform a verification request.
     */
    public function verify(
        User $user,
        VerificationService $service,
        string $searchParameter,
        string $source = 'web',
        ?string $ipAddress = null,
        ?Branch $branch = null,
        bool $chargeWallet = true,
        ?float $amountCharged = null,
    ): VerificationResult {
        $branch ??= $this->activeBranch;

        // Determine if we should charge (test mode = free if test provider available)
        $shouldCharge = $chargeWallet;
        $usedTestProvider = false;
        $useMockTestResponse = false;

        // Get providers based on environment
        $providers = $this->getProviders($service);

        // Log::info('VerificationEngine::verify', [
        //     'source' => $source,
        //     'isTestMode' => $this->isTestMode,
        //     'apiKeyEnvironment' => $this->apiKeyEnvironment,
        //     'providersCount' => $providers->count(),
        // ]);

        // Check if test mode and test providers exist
        if ($this->isTestMode) {
            $testProviders = $providers->where('environment', 'test');
            if ($testProviders->isNotEmpty()) {
                $providers = $testProviders;
                $shouldCharge = false;
                $usedTestProvider = true;
            } else {
                $shouldCharge = false;
                $useMockTestResponse = true;
            }
        } else {
            $providers = $providers->where('environment', 'live');
        }

        if ($providers->isEmpty() && ! $useMockTestResponse) {
            return VerificationResult::failure('Service temporarily unavailable', 'NO_PROVIDER');
        }

        // Get the price for this service
        $price = $amountCharged ?? $user->getPriceForService($service);
        $recordedAmount = $shouldCharge ? $price : ($chargeWallet ? 0 : $price);

        Log::info('VerificationEngine::verify charging', [
            'shouldCharge' => $shouldCharge,
            'price' => $price,
            'userId' => $user->id,
        ]);

        // Handle wallet debit atomically with proper locking
        $verificationRequest = null;
        $transaction = null;
        $wallet = null;
        $targetWallet = $branch?->wallet ?? $user->wallet;

        try {
            // Use DB transaction with locking to prevent race conditions
            $result = DB::transaction(function () use ($user, $service, $searchParameter, $shouldCharge, $price, $recordedAmount, $source, $ipAddress, $branch, $targetWallet, &$verificationRequest, &$transaction, &$wallet) {
                // Get wallet with lock INSIDE the transaction
                $wallet = \App\Models\Wallet::query()
                    ->whereKey($targetWallet?->id)
                    ->lockForUpdate()
                    ->first();

                // Check balance only if charging (with locked wallet)
                if ($shouldCharge && (! $wallet || ! $wallet->hasSufficientFunds($price))) {
                    $currentBalance = $wallet ? $wallet->total_balance : 0;

                    return [
                        'error' => 'INSUFFICIENT_FUNDS',
                        'current_balance' => $currentBalance,
                        'amount_needed' => $price,
                        'service_name' => $service->name,
                    ];
                }

                // Create verification request record
                $verificationRequest = VerificationRequest::create([
                    'user_id' => $user->id,
                    'branch_id' => $branch?->id,
                    'verification_service_id' => $service->id,
                    'reference' => VerificationRequest::generateReference(),
                    'search_parameter' => $searchParameter,
                    'amount_charged' => $recordedAmount,
                    'status' => 'processing',
                    'source' => $source,
                    'ip_address' => $ipAddress,
                ]);

                // Debit wallet only if charging (wallet is already locked)
                if ($shouldCharge && $price > 0 && $wallet) {
                    $balanceBefore = $wallet->balance;
                    $bonusBalanceBefore = $wallet->bonus_balance;
                    $originalAmount = $price;
                    $amount = $price;

                    // First deduct from bonus balance if available
                    $bonusDeduction = 0;
                    if ($wallet->bonus_balance > 0) {
                        $bonusDeduction = min($wallet->bonus_balance, $amount);
                        $wallet->bonus_balance -= $bonusDeduction;
                        $amount -= $bonusDeduction;
                    }

                    // Then deduct remaining from main balance
                    $wallet->balance -= $amount;
                    $wallet->save();

                    // Create transaction record
                    $transaction = $wallet->transactions()->create([
                        'user_id' => $wallet->user_id,
                        'reference' => \App\Models\Transaction::generateReference(),
                        'type' => 'debit',
                        'category' => 'verification',
                        'amount' => $originalAmount,
                        'balance_before' => $balanceBefore,
                        'bonus_balance_before' => $bonusBalanceBefore,
                        'balance_after' => $wallet->balance,
                        'bonus_balance_after' => $wallet->bonus_balance,
                        'description' => "Verification: {$service->name} - {$searchParameter}",
                        'metadata' => [
                            'verification_request_id' => $verificationRequest->id,
                            'bonus_deducted' => $bonusDeduction,
                            'main_deducted' => $amount,
                            'original_amount' => $originalAmount,
                        ],
                        'status' => 'completed',
                    ]);

                    $verificationRequest->update(['transaction_id' => $transaction->id]);
                }

                return ['success' => true];
            });

            // Check if transaction returned an error
            if (isset($result['error'])) {
                // Send email notification for insufficient balance (max once per 5 minutes per user)
                if ($result['error'] === 'INSUFFICIENT_FUNDS') {
                    $cacheKey = "insufficient_balance_notified:{$user->id}";

                    if (! Cache::has($cacheKey)) {
                        try {
                            $user->notify(new InsufficientBalanceNotification(
                                $result['amount_needed'],
                                $result['current_balance'],
                                $result['service_name']
                            ));
                            // Set cache for 5 minutes to prevent duplicate notifications
                            Cache::put($cacheKey, true, now()->addMinutes(5));
                            Log::info("Insufficient balance notification sent to user {$user->id}");
                        } catch (\Exception $e) {
                            Log::error('Failed to send insufficient balance notification: '.$e->getMessage());
                        }
                    } else {
                        Log::info("Skipping insufficient balance notification for user {$user->id} - already sent within 5 minutes");
                    }
                }

                return VerificationResult::failure('Insufficient wallet balance', $result['error']);
            }
        } catch (\Exception $e) {
            Log::error('VerificationEngine debit failed: '.$e->getMessage());

            return VerificationResult::failure('Payment processing failed: '.$e->getMessage(), 'PAYMENT_ERROR');
        }

        // Safety check - should never happen
        if (! $verificationRequest) {
            return VerificationResult::failure('Failed to create verification request', 'INTERNAL_ERROR');
        }

        if ($useMockTestResponse) {
            $result = $this->getMockResponseForService($service, $searchParameter);

            $verificationRequest->update([
                'response_data' => $result->getData(),
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return $result;
        }

        // Try providers in order
        $result = $this->tryProviders(
            $providers,
            $searchParameter,
            $user,
            $verificationRequest,
            $usedTestProvider,
            $branch,
            $service->slug === 'nin'
        );

        if ($result->isSuccessful()) {
            return $result;
        }

        // All providers failed - check if we should refund
        // Do NOT refund for "not found" results (404 status codes or "not found" messages)
        // These are valid verification results indicating the data doesn't exist
        $shouldRefund = $this->shouldRefundOnFailure($result);

        if ($transaction && $transaction->amount > 0 && $wallet && $shouldRefund) {
            $this->refundAndFail($verificationRequest, $wallet, (float) $transaction->amount, 'All providers failed');
        } else {
            $verificationRequest->markAsFailed($result->getErrorMessage() ?? 'All providers failed');
        }

        return $result;
    }

    /**
     * Determine if we should refund on failure.
     * Do NOT refund for "not found" results - these are valid verification outcomes.
     */
    protected function shouldRefundOnFailure(VerificationResult $result): bool
    {
        $errorMessage = strtolower($result->getErrorMessage() ?? '');
        $errorCode = strtolower($result->errorCode ?? '');

        // List of patterns that indicate "not found" - should NOT be refunded
        $noRefundPatterns = [
            'not found',
            'no record',
            'record not found',
            'records not found',
            'does not exist',
            'invalid',
            'no data',
            'no result',
        ];

        // List of status codes that indicate "not found" - should NOT be refunded
        $noRefundCodes = ['404', 'not_found', 'no_record', 'invalid_id'];

        // Check error message for "not found" patterns
        foreach ($noRefundPatterns as $pattern) {
            if (str_contains($errorMessage, $pattern)) {
                Log::info("Not refunding - error message contains '{$pattern}': {$result->getErrorMessage()}");

                return false;
            }
        }

        // Check error code
        foreach ($noRefundCodes as $code) {
            if ($errorCode === $code || str_contains($errorCode, $code)) {
                Log::info("Not refunding - error code matches '{$code}': {$result->errorCode}");

                return false;
            }
        }

        // Should refund for other failures (network errors, provider down, etc.)
        return true;
    }

    /**
     * Get providers based on environment with caching.
     */
    protected function getProviders(VerificationService $service)
    {
        $cacheKey = "service_providers:{$service->id}";

        return Cache::remember($cacheKey, 60, function () use ($service) {
            return $service->activeProviders()->orderBy('priority')->get();
        });
    }

    /**
     * Try providers in the correct order based on environment.
     */
    protected function tryProviders(
        $providers,
        string $searchParameter,
        User $user,
        VerificationRequest $verificationRequest,
        bool $tryTestFirst,
        ?Branch $branch = null,
        bool $requiresFirstName = false
    ): VerificationResult {
        // Sort providers: test first if in test mode, otherwise live first
        $sortedProviders = $providers->sortBy(function ($provider) use ($tryTestFirst) {
            $envPriority = ($tryTestFirst && $provider->environment === 'test') ? 0 :
                          (! $tryTestFirst && $provider->environment === 'live' ? 0 : 1);

            return [$envPriority, $provider->priority];
        });

        $result = null;

        foreach ($sortedProviders as $provider) {
            for ($attempt = 1; $attempt <= ($requiresFirstName ? 2 : 1); $attempt++) {
                $result = $this->callProvider($provider, $searchParameter, $user, $verificationRequest, $branch);

                if (! $requiresFirstName || ! $result->isSuccessful() || $this->hasNinFirstName($result->getData())) {
                    break;
                }

                Log::warning('NIN provider response is missing a first name.', [
                    'provider_id' => $provider->id,
                    'verification_request_id' => $verificationRequest->id,
                    'attempt' => $attempt,
                ]);

                $result = VerificationResult::failure(
                    'NIN details error. Please try again later or contact support.',
                    'INCOMPLETE_PROVIDER_RESPONSE',
                    $result->responseTime
                );
            }

            if ($result->isSuccessful()) {
                $isSandbox = $provider->environment === 'test';
                $data = $result->getData();

                $verificationRequest->update([
                    'service_provider_id' => $provider->id,
                    'response_data' => $data,
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

                // Return the stored payload: photos are now signed storage URLs, not base64.
                $data = $verificationRequest->response_data ?? $data;

                // Log::info('Verification successful: ' , [$result]);
                return VerificationResult::success($data, $result->responseTime, $provider->id, $isSandbox);
            }
        }

        return $result ?? VerificationResult::failure('All providers failed', 'PROVIDER_ERROR');
    }

    public function hasNinFirstName(array $data): bool
    {
        foreach (['first_name', 'firstname', 'firstName'] as $key) {
            if (isset($data[$key]) && is_string($data[$key]) && trim($data[$key]) !== '') {
                return true;
            }
        }

        return isset($data['data']) && is_array($data['data']) && $this->hasNinFirstName($data['data']);
    }

    /**
     * Call a specific provider.
     */
    protected function callProvider(
        ServiceProvider $provider,
        string $searchParameter,
        User $user,
        VerificationRequest $verificationRequest,
        ?Branch $branch = null
    ): VerificationResult {
        $startTime = microtime(true);

        try {
            $headers = array_merge(
                $provider->request_headers ?? [],
                $provider->buildAuthHeaders()
            );

            $body = $provider->buildRequestBody($searchParameter);
            $url = $provider->full_url;

            // Log outbound request (async would be better for production)
            $apiLog = ApiLog::create([
                'user_id' => $user->id,
                'branch_id' => $branch?->id,
                'verification_request_id' => $verificationRequest->id,
                'direction' => 'outbound',
                'endpoint' => $url,
                'method' => $provider->http_method,
                'request_headers' => ApiLog::headerSummary($headers),
                'request_body' => ApiLog::requestSummary($body),
                'ip_address' => request()->ip(),
            ]);

            // Make the HTTP request with optimized settings
            $response = Http::timeout($provider->timeout)
                ->connectTimeout(5) // Fast connection timeout
                ->withHeaders($headers)
                ->send($provider->http_method, $url, ['json' => $body]);
            $responseTime = (int) ((microtime(true) - $startTime) * 1000);
            $responsePayload = $response->json();

            if (! is_array($responsePayload)) {
                $responsePayload = [
                    'message' => substr($response->body(), 0, 300),
                ];
            }

            // Update API log with response
            $apiLog->update([
                'response_status' => $response->status(),
                'response_body' => null,
                'response_time' => $responseTime,
            ]);

            $message = $responsePayload['message'] ?? '';
            $message = is_array($message) ? json_encode($message) : (string) $message;

            if ($response->tooManyRequests() || str_contains(strtolower($message), 'too many requests')) {
                return VerificationResult::failure(
                    $message !== '' ? $message : 'Too many verification requests. Please wait before trying again.',
                    'PROVIDER_RATE_LIMITED',
                    $responseTime
                );
            }

            if ($response->successful()) {

                $datajson = $response->json();

                // Check for "not found" conditions in the response body
                // These are valid verification results - the record simply doesn't exist
                $statusCode = $datajson['statusCode'] ?? $datajson['status_code'] ?? null;
                $message = $datajson['message'] ?? '';
                $messageStr = is_array($message) ? json_encode($message) : (string) $message;

                if ($statusCode === '404' || $statusCode === 404 ||
                    stripos($messageStr, 'not found') !== false ||
                    stripos($messageStr, 'no record') !== false) {
                    Log::info('Record not found (valid result, no refund): '.$messageStr);

                    return VerificationResult::failure(
                        'Record not found: '.$messageStr,
                        '404_NOT_FOUND',
                        $responseTime
                    );
                }

                Log::info('Response received successfully');
                $rawResponse = $response->json();

                if (isset($datajson['response_code']) && $datajson['response_code'] == '00') {
                    $mappedData = $this->mapResponse(['data' => $datajson], $provider->response_mapping ?? []);
                    $finalData = $this->resolveSuccessfulResponseData($provider, $mappedData, $rawResponse, $verificationRequest);

                    return VerificationResult::success($finalData, $responseTime, $provider->id, $provider->environment === 'test');
                }

                $mappedData = $this->mapResponse($rawResponse, $provider->response_mapping ?? []);
                $finalData = $this->resolveSuccessfulResponseData($provider, $mappedData, $rawResponse, $verificationRequest);

                return VerificationResult::success($finalData, $responseTime, $provider->id, $provider->environment === 'test');
            }
            $message = $response->json()['message'] ?? 'Unknown error';
            $message = is_array($message) ? json_encode($message) : (string) $message;

            if ($this->isProviderAccountFailure($message)) {
                Log::warning('Provider account failure during verification.', [
                    'provider_id' => $provider->id,
                    'provider_name' => $provider->name,
                    'verification_request_id' => $verificationRequest->id,
                    'response_status' => $response->status(),
                    'provider_message' => $message,
                ]);

                return VerificationResult::failure(
                    'Verification service is temporarily unavailable. Please try again later or contact support.',
                    'PROVIDER_ACCOUNT_ERROR',
                    $responseTime
                );
            }

            return VerificationResult::failure(
                'Provider returned error: '.$message,
                'PROVIDER_ERROR',
                $responseTime
            );
        } catch (\Exception $e) {
            Log::error($e);
            $responseTime = (int) ((microtime(true) - $startTime) * 1000);

            return VerificationResult::failure($e->getMessage(), 'EXCEPTION', $responseTime);
        }
    }

    /**
     * Generate mock response for test providers (instant response).
     */
    protected function getMockResponseForService(VerificationService $service, string $searchParameter): VerificationResult
    {
        $mockData = match ($service->slug) {
            'nin' => [
                'first_name' => 'John',
                'last_name' => 'Doe',
                'middle_name' => 'Smith',
                'date_of_birth' => '1990-05-15',
                'gender' => 'Male',
                'phone' => '08012345678',
                'nin' => $searchParameter,
                'photo' => 'https://ui-avatars.com/api/?name=John+Doe&size=200',
            ],
            'bvn' => [
                'first_name' => 'John',
                'last_name' => 'Doe',
                'middle_name' => 'Smith',
                'date_of_birth' => '1990-05-15',
                'phone' => '08012345678',
                'bvn' => $searchParameter,
                'bank_name' => 'Test Bank',
            ],
            'cac' => [
                'company_name' => 'Test Company Limited',
                'rc_number' => $searchParameter,
                'registration_date' => '2015-03-20',
                'company_type' => 'Private Limited Company',
                'address' => '123 Business Street, Lagos',
                'status' => 'Active',
            ],
            default => [
                'verified' => true,
                'id' => $searchParameter,
                'message' => 'Verification successful',
            ],
        };

        return VerificationResult::success($mockData, 50, null, true); // 50ms mock response time
    }

    /**
     * Map provider response to our standard format.
     */
    protected function mapResponse(array $response, array $mapping): array
    {
        $mapped = [];

        foreach ($mapping as $ourKey => $providerPath) {
            $mapped[$ourKey] = Arr::get($response, $providerPath);
        }

        return $mapped;
    }

    /**
     * Use mapped response data when it contains meaningful values.
     * Fall back to the raw provider payload when mapping is empty or misconfigured.
     */
    protected function resolveSuccessfulResponseData(
        ServiceProvider $provider,
        array $mappedData,
        array $rawResponse,
        VerificationRequest $verificationRequest
    ): array {
        if ($this->hasMeaningfulResponseData($mappedData)) {
            return $mappedData;
        }

        Log::warning('Provider response mapping produced no usable data; falling back to raw payload.', [
            'provider_id' => $provider->id,
            'provider_name' => $provider->name,
            'verification_request_id' => $verificationRequest->id,
            'response_mapping' => $provider->response_mapping ?? [],
        ]);

        return $rawResponse;
    }

    protected function hasMeaningfulResponseData(array $data): bool
    {
        if ($data === []) {
            return false;
        }

        foreach ($data as $value) {
            if (is_array($value)) {
                if ($this->hasMeaningfulResponseData($value)) {
                    return true;
                }

                continue;
            }

            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }

    protected function isProviderAccountFailure(string $message): bool
    {
        $normalizedMessage = strtolower($message);

        foreach ([
            'failed_precondition',
            'insufficient fund',
            'insufficient funds',
            'credit facility',
            'credit has expired',
        ] as $pattern) {
            if (str_contains($normalizedMessage, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Refund user and mark request as failed.
     */
    protected function refundAndFail(
        VerificationRequest $request,
        $wallet,
        float $amount,
        string $errorMessage
    ): void {
        // Prevent double refunds - check if already refunded
        if ($request->status === 'failed') {
            Log::warning("Attempted double refund for verification: {$request->reference}");

            return;
        }

        // Use DB transaction to ensure atomicity
        DB::transaction(function () use ($request, $wallet, $amount, $errorMessage) {
            // Lock the verification request to prevent race conditions
            $lockedRequest = VerificationRequest::where('id', $request->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Check if already failed to prevent double processing
            if ($lockedRequest->status === 'failed') {
                return;
            }

            // Check if a refund transaction already exists for this request
            $existingRefund = \App\Models\Transaction::where('category', 'refund')
                ->where('metadata->verification_request_id', $lockedRequest->id)
                ->lockForUpdate()
                ->exists();

            if ($existingRefund) {
                Log::warning("Refund already exists for verification: {$lockedRequest->reference}");
                $lockedRequest->markAsFailed($errorMessage);

                return;
            }

            try {
                // Refund the user
                $wallet->credit(
                    $amount,
                    'refund',
                    "Refund for failed verification: {$lockedRequest->reference}",
                    [
                        'verification_request_id' => $lockedRequest->id,
                        'original_amount' => $amount,
                        'reason' => $errorMessage,
                    ]
                );

                // Update the request status
                $lockedRequest->markAsFailed($errorMessage);

                Log::info("Successfully refunded {$amount} for verification: {$lockedRequest->reference}");

            } catch (\Exception $e) {
                Log::error("Failed to process refund for verification {$lockedRequest->reference}: ".$e->getMessage());
                throw $e; // Re-throw to trigger rollback
            }
        });
    }
}
