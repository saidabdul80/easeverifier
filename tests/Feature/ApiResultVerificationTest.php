<?php

use App\Models\ApiKey;
use App\Models\CustomerServicePricing;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Models\VerificationService;
use App\Services\ResultVerify\ResultGates\NabtebResult;
use App\Services\ResultVerify\ResultGates\NbaisResult;
use App\Services\ResultVerify\ResultGates\NecoEVerify;
use App\Services\ResultVerify\ResultGates\NECOResult;
use App\Services\ResultVerify\ResultGates\WAECInstantResult;
use App\Services\ResultVerify\ResultGates\WAECResult;
use App\Services\ResultVerify\ResultInterface;
use App\Services\ResultVerify\ResultVerificationEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function createResultApiUser(float $balance = 100): User
{
    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $user->wallet()->create([
        'balance' => $balance,
        'bonus_balance' => 0,
    ]);
    approveCustomerKyc($user);

    return $user;
}

function createResultService(string $slug, float $price): VerificationService
{
    return VerificationService::updateOrCreate(
        ['slug' => $slug],
        [
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'description' => 'Result verification test service',
            'default_price' => $price,
            'cost_price' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ],
    );
}

it('charges the configured customer price when loading WAEC form metadata', function () {
    $user = createResultApiUser(100);
    $service = createResultService('waec-result-form', 15);

    CustomerServicePricing::create([
        'user_id' => $user->id,
        'verification_service_id' => $service->id,
        'price' => 7,
        'is_active' => true,
    ]);

    $apiKey = ApiKey::generate($user->id, 'Production', 'live');

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$apiKey->getBearerToken(),
    ])->getJson('/api/v1/results/waec/form');

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.board', 'WAEC')
        ->assertJsonPath('sandbox', false);

    expect((float) $user->wallet()->first()->fresh()->balance)->toBe(93.0);

    $request = VerificationRequest::where('verification_service_id', $service->id)->first();
    expect($request)->not->toBeNull()
        ->and((float) $request->amount_charged)->toBe(7.0)
        ->and($request->status)->toBe('completed')
        ->and($request->request_data['action'])->toBe('form');
});

it('charges the fetch service independently from the form service', function () {
    $user = createResultApiUser(100);
    createResultService('waec-result-form', 5);
    $fetchService = createResultService('waec-result-fetch', 30);

    CustomerServicePricing::create([
        'user_id' => $user->id,
        'verification_service_id' => $fetchService->id,
        'price' => 23,
        'is_active' => true,
    ]);

    app()->instance(WAECResult::class, new class implements ResultInterface
    {
        public function formFields(): array
        {
            return [
                ['name' => 'txtExamNumber', 'label' => 'Examination Number', 'type' => 'text', 'required' => true],
                ['name' => 'ExamYear', 'label' => 'Examination Year', 'type' => 'select', 'required' => true],
                ['name' => 'ExamType', 'label' => 'Examination Type', 'type' => 'select', 'required' => true],
                ['name' => 'txtPIN', 'label' => 'PIN', 'type' => 'text', 'required' => true],
                ['name' => 'txtCardSerialNo', 'label' => 'Card Serial Number', 'type' => 'text', 'required' => true],
            ];
        }

        public function fetchResult(array $params): string
        {
            return '<html>result</html>';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'success',
                'candidate' => ['name' => 'Jane Candidate', 'exam_number' => '1234567890'],
                'subjects' => [['subject' => 'MATHEMATICS', 'grade' => 'A1', 'score' => null]],
                'overall' => null,
            ];
        }
    });

    $apiKey = ApiKey::generate($user->id, 'Production', 'live');

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$apiKey->getBearerToken(),
    ])->postJson('/api/v1/results/waec/fetch', [
        'txtExamNumber' => '1234567890',
        'ExamYear' => '2025',
        'ExamType' => 'MAY/JUN',
        'txtPIN' => '123456789012',
        'txtCardSerialNo' => 'WRN123456789',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.board', 'WAEC')
        ->assertJsonPath('data.candidate.name', 'Jane Candidate');

    expect((float) $user->wallet()->first()->fresh()->balance)->toBe(77.0);

    expect(VerificationRequest::where('verification_service_id', $fetchService->id)->count())->toBe(1)
        ->and(VerificationRequest::whereHas('verificationService', fn ($query) => $query->where('slug', 'waec-result-form'))->count())->toBe(0);

    $request = VerificationRequest::where('verification_service_id', $fetchService->id)->first();
    expect((float) $request->amount_charged)->toBe(23.0)
        ->and($request->request_data['action'])->toBe('fetch')
        ->and($request->request_data['parameters']['txtPIN'])->toBe('123456789012')
        ->and($request->request_data['customer_parameters']['txtPIN'])->toBe('***REDACTED***');
});

it('stores raw result inputs for admin review and redacted inputs for customer display', function () {
    $user = createResultApiUser(100);
    createResultService('waec-result-form', 5);
    $fetchService = createResultService('waec-result-fetch', 10);

    app()->instance(WAECResult::class, new class implements ResultInterface
    {
        public function formFields(): array
        {
            return [
                ['name' => 'txtExamNumber', 'label' => 'Examination Number', 'type' => 'text', 'required' => true],
                ['name' => 'ExamYear', 'label' => 'Examination Year', 'type' => 'select', 'required' => true],
                ['name' => 'ExamType', 'label' => 'Examination Type', 'type' => 'select', 'required' => true],
                ['name' => 'txtPIN', 'label' => 'PIN', 'type' => 'text', 'required' => true],
                ['name' => 'txtCardSerialNo', 'label' => 'Card Serial Number', 'type' => 'text', 'required' => true],
            ];
        }

        public function fetchResult(array $params): string
        {
            return '<html>result</html>';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'success',
                'candidate' => ['name' => 'Admin Candidate', 'exam_number' => '4141607071'],
                'subjects' => [['subject' => 'COMMERCE', 'grade' => 'C4', 'score' => null]],
                'overall' => null,
            ];
        }
    });

    $apiKey = ApiKey::generate($user->id, 'Production', 'live');

    $this->withHeaders([
        'Authorization' => 'Bearer '.$apiKey->getBearerToken(),
    ])->postJson('/api/v1/results/waec/fetch', [
        'txtExamNumber' => '4141607071',
        'ExamYear' => '2026',
        'ExamType' => 'MAY/JUN',
        'txtPIN' => '123456789012',
        'txtCardSerialNo' => 'WRN123456789',
    ])->assertOk();

    $request = VerificationRequest::where('verification_service_id', $fetchService->id)->first();

    expect($request)->not->toBeNull()
        ->and($request->request_data['parameters']['txtPIN'])->toBe('123456789012')
        ->and($request->request_data['parameters']['txtCardSerialNo'])->toBe('WRN123456789')
        ->and($request->request_data['customer_parameters']['txtPIN'])->toBe('***REDACTED***')
        ->and($request->request_data['customer_parameters']['txtCardSerialNo'])->toBe('***REDACTED***');
});

it('stores NECO e-Verify exam type in the exact upstream case', function () {
    $engine = new class(app(\App\Services\ResultVerify\ResultFactory::class)) extends ResultVerificationEngine
    {
        public function record(array $params, ?string $board = null): array
        {
            return $this->recordableParams($params, $board);
        }
    };

    expect($engine->record(['exam_type' => 'ssce_int'], 'neco-everify')['exam_type'])->toBe('SSCEInt')
        ->and($engine->record(['exam_type' => 'ssce_ext'], 'neco-everify')['exam_type'])->toBe('SSCEExt')
        ->and($engine->record(['exam_type' => 'ssce_int'], 'neco')['exam_type'])->toBe('ssce_int');
});

it('does not charge sandbox API keys for NECO form or fetch', function () {
    $user = createResultApiUser(100);
    createResultService('neco-result-form', 10);
    createResultService('neco-result-fetch', 25);

    $apiKey = ApiKey::generate($user->id, 'Sandbox', 'test');

    $formResponse = $this->withHeaders([
        'Authorization' => 'Bearer '.$apiKey->getBearerToken(),
    ])->getJson('/api/v1/results/neco/form');

    $fetchResponse = $this->withHeaders([
        'Authorization' => 'Bearer '.$apiKey->getBearerToken(),
    ])->postJson('/api/v1/results/neco/fetch', [
        'exam_year' => '2025',
        'exam_type' => 'ssce_int',
        'reg_no' => '1234567890',
        'token' => '123456789012',
    ]);

    $formResponse->assertOk()->assertJsonPath('sandbox', true);
    $fetchResponse->assertOk()->assertJsonPath('sandbox', true);

    expect((float) $user->wallet()->first()->fresh()->balance)->toBe(100.0)
        ->and(VerificationRequest::count())->toBe(2)
        ->and((float) VerificationRequest::sum('amount_charged'))->toBe(0.0);
});

it('parses NBAIS html result into candidate and result payloads', function () {
    $html = <<<'HTML'
<!doctype html>
<html>
<body>
    <div class="result-sheet">
        <div><span class="sheet-label">Candidate Name</span><span class="sheet-value">SAYYID ABDULLAHI</span></div>
        <div><span class="sheet-label">Exam Number</span><span class="sheet-value">481634346OS</span></div>
        <div><span class="sheet-label">Exam Type</span><span class="sheet-value">SAISSC</span></div>
        <div><span class="sheet-label">Month/Year</span><span class="sheet-value">Nov/Dec - 2022</span></div>
        <div><span class="sheet-label">Centre Number</span><span class="sheet-value">OS001</span></div>
        <div><span class="sheet-label">Centre Name</span><span class="sheet-value">ISLAMIC INSTITUTE OF NIGERIA, EDE</span></div>
        <div><span class="sheet-label">Gender</span><span class="sheet-value">Male</span></div>
        <div><span class="sheet-label">DOB</span><span class="sheet-value">2006-03-14</span></div>
    </div>
    <img src="/storage/photos/481634346OS.jpg" alt="Candidate Photo" class="student-photo">
    <img src="/qrcode/481634346OS.png" alt="QR Code">
    <table class="results">
        <thead><tr><th>S/N</th><th>Subject</th><th>Grade</th><th>Remark</th></tr></thead>
        <tbody>
            <tr><td>1</td><td>ISLAMIC STUDIES</td><td>B3</td><td>GOOD</td></tr>
            <tr><td>2</td><td>MATHEMATICS</td><td>A1</td><td>EXCELLENT</td></tr>
        </tbody>
    </table>
    <div class="notes-container">
        <ol><li>The Result is provisional and not transferable</li></ol>
    </div>
</body>
</html>
HTML;

    $parsed = app(NbaisResult::class)->parseResult($html);

    expect($parsed['status'])->toBe('success')
        ->and($parsed['candidate']['name'])->toBe('SAYYID ABDULLAHI')
        ->and($parsed['candidate']['exam_number'])->toBe('481634346OS')
        ->and($parsed['candidate']['centre_number'])->toBe('OS001')
        ->and($parsed['candidate']['centre_name'])->toBe('ISLAMIC INSTITUTE OF NIGERIA, EDE')
        ->and($parsed['candidate']['gender'])->toBe('Male')
        ->and($parsed['candidate']['date_of_birth'])->toBe('2006-03-14')
        ->and($parsed['candidate']['passport'])->toBe('https://resultchecker.nbais.com.ng/storage/photos/481634346OS.jpg')
        ->and($parsed['result']['qr_code'])->toBe('https://resultchecker.nbais.com.ng/qrcode/481634346OS.png')
        ->and($parsed['result']['exam_label'])->toBe('Nov/Dec - 2022')
        ->and($parsed['result']['subjects'])->toHaveCount(2)
        ->and($parsed['result']['subjects'][0])->toMatchArray([
            'subject' => 'ISLAMIC STUDIES',
            'grade' => 'B3',
            'remark' => 'GOOD',
        ]);
});

it('charges NBAIS fetch separately and returns candidate plus result data', function () {
    $user = createResultApiUser(100);
    createResultService('nbais-result-form', 4);
    $fetchService = createResultService('nbais-result-fetch', 35);

    CustomerServicePricing::create([
        'user_id' => $user->id,
        'verification_service_id' => $fetchService->id,
        'price' => 19,
        'is_active' => true,
    ]);

    app()->instance(NbaisResult::class, new class extends NbaisResult
    {
        public function fetchResult(array $params): string
        {
            return '<html>NBAIS result</html>';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'success',
                'candidate' => [
                    'name' => 'NBAIS Candidate',
                    'exam_number' => '481634346OS',
                ],
                'result' => [
                    'board' => 'NBAIS',
                    'subjects' => [
                        ['subject' => 'ARABIC LANGUAGE', 'grade' => 'B3', 'remark' => 'GOOD', 'score' => 'GOOD'],
                    ],
                ],
                'subjects' => [
                    ['subject' => 'ARABIC LANGUAGE', 'grade' => 'B3', 'remark' => 'GOOD', 'score' => 'GOOD'],
                ],
                'overall' => null,
            ];
        }
    });

    $apiKey = ApiKey::generate($user->id, 'Production', 'live');

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$apiKey->getBearerToken(),
    ])->postJson('/api/v1/results/nbais/fetch', [
        'year' => '2022',
        'month' => 'Nov/Dec',
        'exam_no' => '481634346OS',
        'pin' => '123456789012',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('data.board', 'NBAIS')
        ->assertJsonPath('data.candidate.name', 'NBAIS Candidate')
        ->assertJsonPath('data.result.board', 'NBAIS')
        ->assertJsonPath('data.result.subjects.0.subject', 'ARABIC LANGUAGE');

    expect((float) $user->wallet()->first()->fresh()->balance)->toBe(81.0);

    $request = VerificationRequest::where('verification_service_id', $fetchService->id)->first();
    expect($request)->not->toBeNull()
        ->and((float) $request->amount_charged)->toBe(19.0)
        ->and($request->search_parameter)->toBe('481634346OS')
        ->and($request->request_data['action'])->toBe('fetch');
});

it('requires NBAIS form data for both result lookup stages', function () {
    $fields = collect(app(NbaisResult::class)->formFields())->keyBy('name');

    expect($fields)->toHaveKeys([
        'year',
        'month',
        'exam_no',
        'pin',
    ])
        ->and($fields)->not->toHaveKeys(['parent_cat', 'sub_cat', 'month-select', 'exam_type', 'serial'])
        ->and($fields['pin']['required'])->toBeTrue();
});

it('uses the new NBAIS check and pin session flow', function () {
    $gateway = new class extends NbaisResult
    {
        public array $calls = [];

        protected function request(string $url, string $method, ?array $payload, array $headers, string $cookieJar): string
        {
            $this->calls[] = compact('url', 'method', 'payload');

            return match (count($this->calls)) {
                1 => '<form action="/check" method="POST"><input type="hidden" name="_token" value="csrf-check"></form>',
                2 => '<h2>Candidate Found</h2><form action="/pin" method="POST"><input type="hidden" name="_token" value="csrf-pin"><input name="pin"></form>',
                3 => '<html><body><div class="sheet-label">Candidate Name</div><div class="sheet-value">Candidate</div><table class="results"><tr><th>Subject</th><th>Grade</th></tr><tr><td>ARABIC LANGUAGE</td><td>A1</td></tr></table></body></html>',
                default => throw new RuntimeException('Unexpected NBAIS request'),
            };
        }
    };

    $html = $gateway->fetchResult([
        'exam_no' => '481634346OS',
        'year' => '2022',
        'month' => 'Nov/Dec',
        'pin' => '123456789012',
        'parent_cat' => 'ignored',
        'sub_cat' => 'ignored',
        'exam_type' => 'ignored',
        'serial' => 'ignored',
    ]);

    expect($html)->toContain('table class="results"')
        ->and($gateway->calls)->toHaveCount(3)
        ->and($gateway->calls[0]['method'])->toBe('GET')
        ->and($gateway->calls[0]['url'])->toEndWith('/check')
        ->and($gateway->calls[1]['method'])->toBe('POST')
        ->and($gateway->calls[1]['url'])->toEndWith('/check')
        ->and($gateway->calls[1]['payload'])->toBe([
            'exam_no' => '481634346OS',
            'year' => '2022',
            'month' => 'Nov/Dec',
            '_token' => 'csrf-check',
            'website' => '',
        ])
        ->and($gateway->calls[2]['method'])->toBe('POST')
        ->and($gateway->calls[2]['url'])->toEndWith('/pin')
        ->and($gateway->calls[2]['payload'])->toBe([
            'pin' => '123456789012',
            '_token' => 'csrf-pin',
            'website' => '',
        ]);
});

it('uses WAEC encrypted display flow instead of the retired DisplayResult endpoint', function () {
    $gateway = new class extends WAECResult
    {
        public array $calls = [];

        protected function request(
            string $url,
            string $method,
            string|array|null $payload,
            array $headers,
            string $cookieJar,
            int $timeout,
            bool $failOnHttpError = true,
            string $step = 'request',
        ): string {
            $this->calls[] = compact('url', 'method', 'payload', 'headers', 'timeout', 'failOnHttpError', 'step');

            return match (count($this->calls)) {
                1 => '<html>WAEC form</html>',
                2 => '{"success":true,"q":"encrypted-token"}',
                3 => '<html>WAEC result</html>',
                default => throw new RuntimeException('Unexpected WAEC request'),
            };
        }
    };

    $html = $gateway->fetchResult([
        'txtExamNumber' => '4141607071',
        'ExamYear' => '2026',
        'ExamType' => 'MAY/JUN',
        'txtPIN' => '123456789012',
        'txtCardSerialNo' => 'WRN123456789',
    ]);

    expect($html)->toBe('<html>WAEC result</html>')
        ->and($gateway->calls)->toHaveCount(3)
        ->and($gateway->calls[0]['method'])->toBe('GET')
        ->and($gateway->calls[0]['url'])->toBe('https://www.waecdirect.org/')
        ->and($gateway->calls[1]['method'])->toBe('POST')
        ->and($gateway->calls[1]['url'])->toBe('https://www.waecdirect.org/Result/EncryptPayload')
        ->and(json_decode($gateway->calls[1]['payload'], true))->toBe([
            'examNumber' => '4141607071',
            'examYear' => '2026',
            'serial' => 'WRN123456789',
            'pin' => '123456789012',
            'examType' => 'MAY/JUN',
        ])
        ->and($gateway->calls[2]['method'])->toBe('GET')
        ->and($gateway->calls[2]['url'])->toBe('https://www.waecdirect.org/Result/Display?q=encrypted-token');
});

it('falls back to the legacy WAEC DisplayResult.aspx endpoint when encryption is unavailable', function () {
    $gateway = new class extends WAECResult
    {
        public array $calls = [];

        protected function request(
            string $url,
            string $method,
            string|array|null $payload,
            array $headers,
            string $cookieJar,
            int $timeout,
            bool $failOnHttpError = true,
            string $step = 'request',
        ): string {
            $this->calls[] = compact('url', 'method', 'step');

            return match (count($this->calls)) {
                1 => '<html>WAEC form</html>',
                2 => '<html><title>404 - File or directory not found.</title></html>',
                3 => '<html>WAEC result</html>',
                default => throw new RuntimeException('Unexpected WAEC request'),
            };
        }
    };

    $html = $gateway->fetchResult([
        'txtExamNumber' => '4141607071',
        'ExamYear' => '2025',
        'ExamType' => 'MAY/JUN',
        'txtPIN' => '123456789012',
        'txtCardSerialNo' => 'WRN123456789',
    ]);

    expect($html)->toBe('<html>WAEC result</html>')
        ->and($gateway->calls)->toHaveCount(3)
        ->and($gateway->calls[2]['method'])->toBe('GET')
        ->and($gateway->calls[2]['url'])->toBe('https://www.waecdirect.org/DisplayResult.aspx?ExamNumber=4141607071&ExamYear=2025&serial=WRN123456789&pin=123456789012&ExamType=MAY%2FJUN');
});

it('maps the legacy WAEC ResultError.aspx page to an invalid PIN error', function () {
    $html = '<html><head><title> Error Page</title></head><body><span id="lblErrorTitle">INVALID CARDS SUPPLIED.</span><span id="lblErrorMsg">INVALID CARDS SUPPLIED.</span></body></html>';

    expect((new WAECResult)->parseResult($html))->toBe([
        'status' => 'error',
        'code' => 'INVALID_PIN',
        'message' => 'INVALID CARDS SUPPLIED.',
    ]);
});

it('exposes an optional card serial field for legacy WAEC Direct cards', function () {
    $fields = collect(app(WAECInstantResult::class)->formFields());

    expect($fields->pluck('name')->all())->toBe([
        'txtExamNumber',
        'ExamYear',
        'ExamType',
        'txtPIN',
        'txtCardSerialNo',
    ])->and($fields->firstWhere('name', 'ExamType')['options'])->toBe([
        ['value' => 'MAY/JUN', 'label' => 'MAY/JUN (School Candidates)'],
        ['value' => 'NOV/DEC', 'label' => 'NOV/DEC (Private Candidates)'],
    ])->and($fields->firstWhere('name', 'txtPIN')['label'])->toBe('Result Checker PIN')
        ->and($fields->firstWhere('name', 'txtCardSerialNo')['required'])->toBeFalse();
});

it('uses the WAEC instant verification post and session result flow', function () {
    $calls = [];

    Http::fake(function (HttpRequest $request) use (&$calls) {
        $calls[] = [
            'method' => $request->method(),
            'url' => $request->url(),
            'data' => $request->data(),
        ];

        if ($request->method() === 'POST') {
            return Http::response(['state' => 1, 'msg' => 'Successful', 'data' => null]);
        }

        if (str_ends_with($request->url(), '/Home/InstantResultVerification')) {
            return Http::response(<<<'HTML'
                <html><body>
                    <table><tr><td>Candidate Name</td><td>Instant Candidate</td></tr></table>
                    <table><tr><td>ENGLISH LANGUAGE</td><td>C5</td></tr></table>
                </body></html>
                HTML);
        }

        return Http::response('<html>WAEC verification home</html>');
    });

    $gateway = app(WAECInstantResult::class);
    $html = $gateway->fetchResult([
        'txtExamNumber' => '4141607071',
        'ExamYear' => '2026',
        'ExamType' => 'NOV/DEC',
        'txtPIN' => '1111222233334444555',
    ]);
    $parsed = $gateway->parseResult($html);

    expect($calls)->toHaveCount(3)
        ->and($calls[0]['method'])->toBe('GET')
        ->and($calls[0]['url'])->toBe('https://verify.waeconline.org.ng/')
        ->and($calls[1])->toBe([
            'method' => 'POST',
            'url' => 'https://verify.waeconline.org.ng/Home/InstantResultVerification',
            'data' => [
                'ExamType' => '2',
                'PIN' => '1111222233334444555',
                'ExamYear' => '2026',
                'CandidateNo' => '4141607071',
                'ExamName' => 'WASSCE (For Private Candidates)',
            ],
        ])
        ->and($calls[2]['method'])->toBe('GET')
        ->and($calls[2]['url'])->toBe('https://verify.waeconline.org.ng/Home/InstantResultVerification')
        ->and($parsed['status'])->toBe('success')
        ->and($parsed['candidate']['name'])->toBe('Instant Candidate')
        ->and($parsed['subjects'][0]['grade'])->toBe('C5');
});

it('maps WAEC instant verification errors into result errors', function () {
    $parsed = app(WAECInstantResult::class)->parseResult(json_encode([
        'state' => -1,
        'msg' => 'Candidate Record Not Found For 4141607071',
        'data' => null,
    ], JSON_THROW_ON_ERROR));

    expect($parsed)->toBe([
        'status' => 'error',
        'code' => 'RESULT_NOT_FOUND',
        'message' => 'Candidate Record Not Found For 4141607071',
    ]);
});

it('falls back to WAEC instant verification without charging twice', function () {
    $user = createResultApiUser(100);
    $fetchService = createResultService('waec-result-fetch', 25);

    $primaryGateway = new class implements ResultInterface
    {
        public array $calls = [];

        public function formFields(): array
        {
            return [
                ['name' => 'txtExamNumber', 'required' => true],
                ['name' => 'ExamYear', 'required' => true],
                ['name' => 'ExamType', 'required' => true],
                ['name' => 'txtPIN', 'required' => true],
            ];
        }

        public function fetchResult(array $params): string
        {
            $this->calls[] = $params;

            return '<html>Invalid card details</html>';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'error',
                'code' => 'INVALID_PIN',
                'message' => 'Invalid card details.',
            ];
        }
    };

    $instantGateway = new class implements ResultInterface
    {
        public array $calls = [];

        public function formFields(): array
        {
            return [];
        }

        public function fetchResult(array $params): string
        {
            $this->calls[] = $params;

            return '<html>instant result</html>';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'success',
                'candidate' => ['name' => 'Fallback Candidate', 'exam_number' => '4141607071'],
                'subjects' => [['subject' => 'ENGLISH LANGUAGE', 'grade' => 'C5', 'score' => null]],
                'overall' => null,
            ];
        }
    };

    app()->instance(WAECResult::class, $primaryGateway);
    app()->instance(WAECInstantResult::class, $instantGateway);

    $result = app(ResultVerificationEngine::class)->verify($user, 'waec', [
        'txtExamNumber' => '4141607071',
        'ExamYear' => '2026',
        'ExamType' => 'MAY/JUN',
        'txtPIN' => '1111222233334444555',
        'txtCardSerialNo' => 'WRN123456789',
    ]);

    $request = VerificationRequest::where('verification_service_id', $fetchService->id)->first();

    expect($result->success)->toBeTrue()
        ->and($result->data['result_source'])->toBe('waec-instant')
        ->and($result->data['candidate']['name'])->toBe('Fallback Candidate')
        ->and($result->data['candidate']['exam_year'])->toBe('2026')
        ->and($result->data['candidate']['exam_type'])->toBe('MAY/JUN')
        ->and($primaryGateway->calls)->toHaveCount(1)
        ->and($instantGateway->calls)->toHaveCount(1)
        ->and((float) $user->wallet()->first()->fresh()->balance)->toBe(75.0)
        ->and(VerificationRequest::count())->toBe(1)
        ->and($request->status)->toBe('completed');
});

it('keeps the WAEC Direct error when the instant fallback also fails', function () {
    $user = createResultApiUser(100);
    createResultService('waec-result-fetch', 25);

    $primaryGateway = new class implements ResultInterface
    {
        public function formFields(): array
        {
            return [
                ['name' => 'txtExamNumber', 'required' => true],
                ['name' => 'ExamYear', 'required' => true],
                ['name' => 'ExamType', 'required' => true],
                ['name' => 'txtPIN', 'required' => true],
                ['name' => 'txtCardSerialNo', 'required' => false],
            ];
        }

        public function fetchResult(array $params): string
        {
            return '<html>primary error</html>';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'error',
                'code' => 'INVALID_PIN',
                'message' => 'Invalid WAEC Direct card details.',
            ];
        }
    };

    $instantGateway = new class implements ResultInterface
    {
        public function formFields(): array
        {
            return [];
        }

        public function fetchResult(array $params): string
        {
            return '{"state":-1}';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'error',
                'code' => 'INVALID_PIN',
                'message' => 'PIN Not Valid/Expired',
            ];
        }
    };

    app()->instance(WAECResult::class, $primaryGateway);
    app()->instance(WAECInstantResult::class, $instantGateway);

    $result = app(ResultVerificationEngine::class)->verify($user, 'waec', [
        'txtExamNumber' => '4141607071',
        'ExamYear' => '2026',
        'ExamType' => 'MAY/JUN',
        'txtPIN' => '123456789012',
        'txtCardSerialNo' => 'WRN123456789',
    ]);

    expect($result->success)->toBeFalse()
        ->and($result->errorCode)->toBe('INVALID_PIN')
        ->and($result->errorMessage)->toBe('Invalid WAEC Direct card details.')
        ->and(VerificationRequest::first()->error_message)->toBe('Invalid WAEC Direct card details.');
});

it('uses WAEC instant verification directly when no card serial is supplied', function () {
    $user = createResultApiUser(100);
    createResultService('waec-result-fetch', 25);

    $primaryGateway = new class implements ResultInterface
    {
        public array $calls = [];

        public function formFields(): array
        {
            return [
                ['name' => 'txtExamNumber', 'required' => true],
                ['name' => 'ExamYear', 'required' => true],
                ['name' => 'ExamType', 'required' => true],
                ['name' => 'txtPIN', 'required' => true],
            ];
        }

        public function fetchResult(array $params): string
        {
            $this->calls[] = $params;

            return '<html>should not be called</html>';
        }

        public function parseResult(string $html): array
        {
            return ['status' => 'error', 'code' => 'UNKNOWN_ERROR', 'message' => 'Not used'];
        }
    };

    $instantGateway = new class implements ResultInterface
    {
        public array $calls = [];

        public function formFields(): array
        {
            return [];
        }

        public function fetchResult(array $params): string
        {
            $this->calls[] = $params;

            return '<html>instant result</html>';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'success',
                'candidate' => ['name' => 'Direct Instant Candidate', 'exam_number' => '4141607071'],
                'subjects' => [['subject' => 'MATHEMATICS', 'grade' => 'B3', 'score' => null]],
                'overall' => null,
            ];
        }
    };

    app()->instance(WAECResult::class, $primaryGateway);
    app()->instance(WAECInstantResult::class, $instantGateway);

    $result = app(ResultVerificationEngine::class)->verify($user, 'waec', [
        'txtExamNumber' => '4141607071',
        'ExamYear' => '2026',
        'ExamType' => 'MAY/JUN',
        'txtPIN' => '1111222233334444555',
    ]);

    expect($result->success)->toBeTrue()
        ->and($result->data['result_source'])->toBe('waec-instant')
        ->and($result->data['candidate']['exam_number'])->toBe('4141607071')
        ->and($result->data['candidate']['exam_year'])->toBe('2026')
        ->and($result->data['candidate']['exam_type'])->toBe('MAY/JUN')
        ->and($primaryGateway->calls)->toHaveCount(0)
        ->and($instantGateway->calls)->toHaveCount(1)
        ->and((float) $user->wallet()->first()->fresh()->balance)->toBe(75.0);
});

it('parses WAEC current result display tables', function () {
    $html = <<<'HTML'
<html>
<body>
    <table id="tbCandidInfo">
        <tr><td>Examination Number</td><td>4141607071</td></tr>
        <tr><td>Candidate's Name</td><td>Sample Candidate</td></tr>
        <tr><td>Examination</td><td>WASSCE FOR SCHOOL CANDIDATES 2026</td></tr>
        <tr><td>Centre</td><td>Sample School</td></tr>
    </table>
    <table id="tbSubjectGrades">
        <tr><td>COMMERCE</td><td>C4</td></tr>
        <tr><td>ACCOUNTING</td><td>A1</td></tr>
        <tr><td>ENGLISH LANGUAGE</td><td>C6</td></tr>
    </table>
</body>
</html>
HTML;

    $parsed = app(WAECResult::class)->parseResult($html);

    expect($parsed['status'])->toBe('success')
        ->and($parsed['candidate']['exam_number'])->toBe('4141607071')
        ->and($parsed['candidate']['name'])->toBe('Sample Candidate')
        ->and($parsed['candidate']['centre'])->toBe('Sample School')
        ->and($parsed['subjects'])->toHaveCount(3)
        ->and($parsed['subjects'][0])->toBe([
            'subject' => 'COMMERCE',
            'grade' => 'C4',
            'score' => null,
        ]);
});

it('parses WAEC instant candidate metadata outside tables', function () {
    $html = <<<'HTML'
    <html>
    <body>
        <section class="candidate-summary">
            <div><span>Candidate's Name</span><strong>ADEOLA SAMPLE STUDENT</strong></div>
            <dl>
                <dt>Examination Number</dt><dd>4141607071</dd>
                <dt>Examination Year</dt><dd>2026</dd>
                <dt>Examination Type</dt><dd>WASSCE (For School Candidates)</dd>
            </dl>
        </section>
        <table>
            <tr><td>School Name</td><td>Ogunnire Comprehensive High School Ire-Ekiti</td></tr>
            <tr><td>MATHEMATICS</td><td>B3</td></tr>
        </table>
    </body>
    </html>
    HTML;

    $parsed = app(WAECInstantResult::class)->parseResult($html);

    expect($parsed['status'])->toBe('success')
        ->and($parsed['candidate']['name'])->toBe('ADEOLA SAMPLE STUDENT')
        ->and($parsed['candidate']['candidate_name'])->toBe('ADEOLA SAMPLE STUDENT')
        ->and($parsed['candidate']['exam_number'])->toBe('4141607071')
        ->and($parsed['candidate']['exam_year'])->toBe('2026')
        ->and($parsed['candidate']['exam_type'])->toBe('WASSCE (For School Candidates)')
        ->and($parsed['candidate']['centre'])->toBe('Ogunnire Comprehensive High School Ire-Ekiti');
});

it('parses WAEC candidate names from ASP.NET result element identifiers', function () {
    $html = <<<'HTML'
    <html><body>
        <span id="lblCandidateName">ADEOLA IDENTIFIER STUDENT</span>
        <input type="hidden" name="CandidateNumber" value="4141607071">
        <table><tr><td>MATHEMATICS</td><td>B3</td></tr></table>
    </body></html>
    HTML;

    $parsed = app(WAECInstantResult::class)->parseResult($html);

    expect($parsed['status'])->toBe('success')
        ->and($parsed['candidate']['name'])->toBe('ADEOLA IDENTIFIER STUDENT')
        ->and($parsed['candidate']['exam_number'])->toBe('4141607071');
});

it('parses the candidate name from the live WAEC instant result table', function () {
    $html = <<<'HTML'
    <html><body>
        <table>
            <thead><tr><th colspan="4">Personal Information</th></tr></thead>
            <tbody>
                <tr>
                    <td rowspan="4"><img src="/General/ShowPicture?CandidateNo=4141607071&amp;ExamYear=2026&amp;ExamType=1" alt="AYOMIDE"></td>
                    <td>Name</td>
                    <td>OMOJOLA  AYOMIDE MARCUS</td>
                </tr>
                <tr><td>Centre</td><td>Ogunnire Comprehensive High School Ire-Ekiti</td></tr>
                <tr><td colspan="2">MATHEMATICS</td><td colspan="2">B3</td></tr>
            </tbody>
        </table>
    </body></html>
    HTML;

    $parsed = app(WAECInstantResult::class)->parseResult($html);

    expect($parsed['status'])->toBe('success')
        ->and($parsed['candidate']['name'])->toBe('OMOJOLA AYOMIDE MARCUS')
        ->and($parsed['candidate']['candidate_name'])->toBe('OMOJOLA AYOMIDE MARCUS')
        ->and($parsed['candidate']['centre'])->toBe('Ogunnire Comprehensive High School Ire-Ekiti');
});

it('returns a clear NBAIS internal second stage error when a pin form is returned', function () {
    $html = <<<'HTML'
<!doctype html>
<html>
<body>
    <form action="validate-pin.php" method="POST">
        <input type="hidden" name="exam_no" value="481634346OS">
        <input type="text" name="pin" value="">
    </form>
</body>
</html>
HTML;

    $parsed = app(NbaisResult::class)->parseResult($html);

    expect($parsed['status'])->toBe('error')
        ->and($parsed['code'])->toBe('NBAIS_SECOND_STAGE_NOT_COMPLETED')
        ->and($parsed['message'])->toContain('PIN validation page');
});

it('maps NBAIS portal notification errors into structured errors', function () {
    $parsed = app(NbaisResult::class)->parseResult('<script>ecertNotify("Card Limit Reached", "error")</script>');

    expect($parsed['status'])->toBe('error')
        ->and($parsed['code'])->toBe('CARD_LIMIT_REACHED')
        ->and($parsed['message'])->toBe('Card Limit Reached');
});

it('maps html error pages for WAEC and NECO into structured errors', function () {
    $waec = app(WAECResult::class)->parseResult('<html><body><div class="alert alert-danger">Invalid card details supplied.</div></body></html>');
    $neco = app(NECOResult::class)->parseResult('<html><body><h3>Invalid token supplied.</h3></body></html>');

    expect($waec['status'])->toBe('error')
        ->and($waec['code'])->toBe('INVALID_PIN')
        ->and($waec['message'])->toBe('Invalid card details.')
        ->and($neco['status'])->toBe('error')
        ->and($neco['code'])->toBe('INVALID_PIN')
        ->and($neco['message'])->toBe('Invalid token supplied.');
});

it('parses NECO e-Verify successful JSON into candidate and subject details', function () {
    $json = <<<'JSON'
{
    "status": "200",
    "message": "Result verification successful.",
    "details": {
        "trackingId": "5c597e41-1264-4412-92da-cedcec838891",
        "candidateNo": "30231645GF",
        "candidateName": "ISHAQ KHADIJAT ALIYU",
        "sex": "FEMALE",
        "passport": "",
        "schoolNumber": "0050114",
        "school": "NADAWA INTERNATIONAL COLLEGE, MARABA GUMAU",
        "receiptNumber": "311479699568",
        "dateOfBirth": "",
        "requestingInstitution": "API",
        "stateOfOrigin": "",
        "requestedBy": "Online Service",
        "requestTimeStamp": "2026-06-27T00:00:00+01:00",
        "numberOfSubjects": 9,
        "examYear": "2013",
        "examType": "SSCE Internal",
        "results": [
            {"code": "101", "subject": "English Language", "grade": "C5"},
            {"code": "501", "subject": "Mathematics", "grade": "C5"},
            {"code": "104", "subject": "Hausa Language", "grade": "C6"},
            {"code": "203", "subject": "Islamic Studies", "grade": "C6"},
            {"code": "302", "subject": "Economics", "grade": "C6"},
            {"code": "502", "subject": "Biology", "grade": "C6"},
            {"code": "503", "subject": "Chemistry", "grade": "C5"},
            {"code": "505", "subject": "Physics", "grade": "D7"},
            {"code": "701", "subject": "Agricultural Science", "grade": "C6"}
        ]
    }
}
JSON;

    $parsed = app(NecoEVerify::class)->parseResult($json);

    expect($parsed['status'])->toBe('success')
        ->and($parsed['candidate']['candidate_name'])->toBe('ISHAQ KHADIJAT ALIYU')
        ->and($parsed['candidate']['exam_number'])->toBe('30231645GF')
        ->and($parsed['candidate']['exam_year'])->toBe('2013')
        ->and($parsed['candidate']['exam_type'])->toBe('SSCE Internal')
        ->and($parsed['candidate']['centre'])->toBe('NADAWA INTERNATIONAL COLLEGE, MARABA GUMAU')
        ->and($parsed['candidate']['tracking_id'])->toBe('5c597e41-1264-4412-92da-cedcec838891')
        ->and($parsed['subjects'])->toHaveCount(9)
        ->and($parsed['subjects'][0])->toMatchArray([
            'code' => '101',
            'subject' => 'English Language',
            'grade' => 'C5',
            'score' => null,
        ])
        ->and($parsed['result']['raw']['numberOfSubjects'])->toBe(9);
});

it('matches the working outside NECO e-Verify request flow', function () {
    config()->set('services.neco_everify.base_url', 'https://everify.neco.gov.ng/api_core');
    config()->set('services.neco_everify.bearer_token', 'test-bearer');
    config()->set('services.neco_everify.timeout', 45);

    $gateway = new class extends NecoEVerify
    {
        public array $calls = [];

        protected function postJson(string $url, array $payload, string $bearerToken, int $timeout): array
        {
            $this->calls[] = compact('url', 'payload', 'bearerToken', 'timeout');

            return [
                'status' => 200,
                'response' => 'NECO notice {"status":"200","details":{"candidateName":"Sample Candidate","candidateNo":"30231645GF","results":[{"subject":"English Language","grade":"C5"}]}}',
            ];
        }
    };

    $response = $gateway->fetchResult([
        'token' => 'rrr-token',
        'reg_no' => '30231645GF',
        'exam_year' => '2013',
        'exam_type' => 'ssce_int',
    ]);

    expect($gateway->calls)->toHaveCount(1)
        ->and($gateway->calls[0]['url'])->toBe('https://everify.neco.gov.ng/api_core/rrr')
        ->and($gateway->calls[0]['bearerToken'])->toBe('test-bearer')
        ->and($gateway->calls[0]['timeout'])->toBe(45)
        ->and($gateway->calls[0]['payload'])->toBe([
            'token' => 'rrr-token',
            'payref' => 'rrr-token',
            'examno' => '30231645GF',
            'exam_year' => '2013',
            'exam_type' => 'SSCEInt',
        ]);

    $parsed = $gateway->parseResult($response);

    expect($parsed['status'])->toBe('success')
        ->and($parsed['candidate']['candidate_name'])->toBe('Sample Candidate')
        ->and($parsed['subjects'][0]['subject'])->toBe('English Language');
});

it('sends NECO e-Verify exam type in the exact upstream case during verification', function () {
    config()->set('services.neco_everify.base_url', 'https://everify.neco.gov.ng/api_core');
    config()->set('services.neco_everify.bearer_token', 'test-bearer');
    config()->set('services.neco_everify.timeout', 45);

    $user = createResultApiUser(100);
    $fetchService = createResultService('neco-everify-result-fetch', 25);

    $gateway = new class extends NecoEVerify
    {
        public array $calls = [];

        protected function postJson(string $url, array $payload, string $bearerToken, int $timeout): array
        {
            $this->calls[] = compact('url', 'payload', 'bearerToken', 'timeout');

            return [
                'status' => 200,
                'response' => '{"status":"200","details":{"candidateName":"Sample Candidate","candidateNo":"30231645GF","results":[{"subject":"English Language","grade":"C5"}]}}',
            ];
        }
    };

    app()->instance(NecoEVerify::class, $gateway);

    $result = app(ResultVerificationEngine::class)->verify($user, 'neco-everify', [
        'token' => 'rrr-token',
        'reg_no' => '30231645GF',
        'exam_year' => '2013',
        'exam_type' => 'ssce_int',
    ]);

    $request = VerificationRequest::where('verification_service_id', $fetchService->id)->first();

    expect($result->success)->toBeTrue()
        ->and($gateway->calls)->toHaveCount(1)
        ->and($gateway->calls[0]['payload']['examno'])->toBe('30231645GF')
        ->and($gateway->calls[0]['payload']['exam_type'])->toBe('SSCEInt')
        ->and($request->search_parameter)->toBe('30231645GF')
        ->and($request->request_data['parameters']['exam_type'])->toBe('SSCEInt');
});

it('tries NECO e-Verify when standard NECO result fetch returns no result', function () {
    $user = createResultApiUser(100);
    $fetchService = createResultService('neco-result-fetch', 25);

    $standardGateway = new class implements ResultInterface
    {
        public array $calls = [];

        public function formFields(): array
        {
            return [
                ['name' => 'exam_year', 'label' => 'Examination Year', 'type' => 'select', 'required' => true],
                ['name' => 'exam_type', 'label' => 'Examination Type', 'type' => 'select', 'required' => true],
                ['name' => 'reg_no', 'label' => 'Examination Number', 'type' => 'text', 'required' => true],
                ['name' => 'token', 'label' => 'Result Checker Token', 'type' => 'text', 'required' => true],
            ];
        }

        public function fetchResult(array $params): string
        {
            $this->calls[] = $params;

            return '{"status":"error"}';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'error',
                'code' => 'RESULT_NOT_FOUND',
                'message' => 'No subject results were found. Please verify your details.',
            ];
        }
    };

    $everifyGateway = new class implements ResultInterface
    {
        public array $calls = [];

        public function formFields(): array
        {
            return [];
        }

        public function fetchResult(array $params): string
        {
            $this->calls[] = $params;

            return '{"status":"200"}';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'success',
                'candidate' => ['candidate_name' => 'Fallback Candidate', 'exam_number' => '2410896226BC'],
                'subjects' => [['subject' => 'English Language', 'grade' => 'C5', 'score' => null]],
                'overall' => null,
            ];
        }
    };

    app()->instance(NECOResult::class, $standardGateway);
    app()->instance(NecoEVerify::class, $everifyGateway);

    $result = app(ResultVerificationEngine::class)->verify($user, 'neco', [
        'token' => '362744610305233',
        'reg_no' => '2410896226BC',
        'exam_year' => '2024',
        'exam_type' => 'ssce_int',
    ]);

    $request = VerificationRequest::where('verification_service_id', $fetchService->id)->first();

    expect($result->success)->toBeTrue()
        ->and($result->data['candidate']['candidate_name'])->toBe('Fallback Candidate')
        ->and($result->data['result_source'])->toBe('neco-everify')
        ->and($standardGateway->calls)->toHaveCount(1)
        ->and($everifyGateway->calls)->toHaveCount(1)
        ->and($everifyGateway->calls[0]['examno'])->toBe('2410896226BC')
        ->and($everifyGateway->calls[0]['payref'])->toBe('362744610305233')
        ->and($everifyGateway->calls[0]['exam_type'])->toBe('SSCEInt')
        ->and((float) $user->wallet()->first()->fresh()->balance)->toBe(75.0)
        ->and($request->status)->toBe('completed')
        ->and($request->response_data['result_source'])->toBe('neco-everify');
});

it('keeps the selected NECO e-Verify error when the standard NECO fallback also fails', function () {
    $user = createResultApiUser(100);
    createResultService('neco-everify-result-fetch', 25);

    $everifyGateway = new class implements ResultInterface
    {
        public array $calls = [];

        public function formFields(): array
        {
            return [
                ['name' => 'token', 'label' => 'Verification Token / RRR', 'type' => 'text', 'required' => true],
                ['name' => 'examno', 'label' => 'Examination Number', 'type' => 'text', 'required' => true],
                ['name' => 'exam_year', 'label' => 'Examination Year', 'type' => 'select', 'required' => true],
                ['name' => 'exam_type', 'label' => 'Examination Type', 'type' => 'select', 'required' => true],
            ];
        }

        public function fetchResult(array $params): string
        {
            $this->calls[] = $params;

            return '{"status":"error"}';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'error',
                'code' => 'INVALID_EVERIFY_TOKEN',
                'message' => 'Invalid token or token has not been verified!',
            ];
        }
    };

    $standardGateway = new class implements ResultInterface
    {
        public array $calls = [];

        public function formFields(): array
        {
            return [];
        }

        public function fetchResult(array $params): string
        {
            $this->calls[] = $params;

            return '{"status":"error"}';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'error',
                'code' => 'INVALID_PIN',
                'message' => 'Invalid NECO result checker token.',
            ];
        }
    };

    app()->instance(NecoEVerify::class, $everifyGateway);
    app()->instance(NECOResult::class, $standardGateway);

    $result = app(ResultVerificationEngine::class)->verify($user, 'neco-everify', [
        'token' => '362744610305233',
        'examno' => '2410896226BC',
        'exam_year' => '2024',
        'exam_type' => 'SSCEInt',
    ]);

    $request = VerificationRequest::first();

    expect($result->success)->toBeFalse()
        ->and($result->errorCode)->toBe('INVALID_EVERIFY_TOKEN')
        ->and($result->errorMessage)->toBe('Invalid token or token has not been verified!')
        ->and($everifyGateway->calls)->toHaveCount(1)
        ->and($standardGateway->calls)->toHaveCount(1)
        ->and($standardGateway->calls[0]['reg_no'])->toBe('2410896226BC')
        ->and($standardGateway->calls[0]['exam_type'])->toBe('ssce_int')
        ->and($request->status)->toBe('failed')
        ->and($request->error_message)->toBe('Invalid token or token has not been verified!');
});

it('does not try NECO e-Verify fallback for non-SSCE standard NECO exam types', function () {
    $user = createResultApiUser(100);
    createResultService('neco-result-fetch', 25);

    $standardGateway = new class implements ResultInterface
    {
        public array $calls = [];

        public function formFields(): array
        {
            return [
                ['name' => 'exam_year', 'label' => 'Examination Year', 'type' => 'select', 'required' => true],
                ['name' => 'exam_type', 'label' => 'Examination Type', 'type' => 'select', 'required' => true],
                ['name' => 'reg_no', 'label' => 'Examination Number', 'type' => 'text', 'required' => true],
                ['name' => 'token', 'label' => 'Result Checker Token', 'type' => 'text', 'required' => true],
            ];
        }

        public function fetchResult(array $params): string
        {
            $this->calls[] = $params;

            return '{"status":"error"}';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'error',
                'code' => 'RESULT_NOT_FOUND',
                'message' => 'No subject results were found. Please verify your details.',
            ];
        }
    };

    $everifyGateway = new class implements ResultInterface
    {
        public array $calls = [];

        public function formFields(): array
        {
            return [];
        }

        public function fetchResult(array $params): string
        {
            $this->calls[] = $params;

            return '{"status":"200"}';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'success',
                'candidate' => ['candidate_name' => 'Should Not Be Used'],
                'subjects' => [['subject' => 'English Language', 'grade' => 'A1', 'score' => null]],
                'overall' => null,
            ];
        }
    };

    app()->instance(NECOResult::class, $standardGateway);
    app()->instance(NecoEVerify::class, $everifyGateway);

    $result = app(ResultVerificationEngine::class)->verify($user, 'neco', [
        'token' => '362744610305233',
        'reg_no' => '2410896226BC',
        'exam_year' => '2024',
        'exam_type' => 'bece',
    ]);

    expect($result->success)->toBeFalse()
        ->and($result->errorCode)->toBe('RESULT_NOT_FOUND')
        ->and($standardGateway->calls)->toHaveCount(1)
        ->and($everifyGateway->calls)->toHaveCount(0);
});

it('keeps NECO year options aligned with the outside gateway', function () {
    $necoYears = collect(app(NECOResult::class)->formFields())
        ->firstWhere('name', 'exam_year')['options'];

    $everifyYears = collect(app(NecoEVerify::class)->formFields())
        ->firstWhere('name', 'exam_year')['options'];

    expect($necoYears)->toContain(['value' => '1980', 'label' => '1980'])
        ->and($everifyYears)->toContain(['value' => '1980', 'label' => '1980']);
});

it('defines NABTEB eWorld form fields from the live checker flow', function () {
    $fields = collect(app(NabtebResult::class)->formFields())->keyBy('name');

    expect($fields)->toHaveKeys([
        'candid',
        'examtype',
        'examyear',
        'serial',
        'pin',
    ])
        ->and($fields['examtype']['options'])->toContain(['value' => '01', 'label' => 'MAY/JUN'])
        ->and($fields['examtype']['options'])->toContain(['value' => '07', 'label' => 'Common Entrance'])
        ->and($fields['examyear']['options'][0])->toBe(['value' => date('Y'), 'label' => date('Y')])
        ->and($fields['serial']['required'])->toBeTrue()
        ->and($fields['pin']['required'])->toBeTrue();
});

it('parses NABTEB html result into candidate and result payloads', function () {
    $html = <<<'HTML'
<!doctype html>
<html>
<body>
    <table>
        <tr><td>Candidate Name</td><td>JOHN NABTEB</td></tr>
        <tr><td>Candidate Number</td><td>38001178</td></tr>
        <tr><td>Exam Type</td><td>MAY/JUN</td></tr>
        <tr><td>Exam Year</td><td>2024</td></tr>
        <tr><td>Centre Name</td><td>FEDERAL TECHNICAL COLLEGE</td></tr>
    </table>
    <table>
        <tr><th>Subject</th><th>Grade</th><th>Remark</th></tr>
        <tr><td>ENGLISH LANGUAGE</td><td>B3</td><td>GOOD</td></tr>
        <tr><td>MATHEMATICS</td><td>A1</td><td>EXCELLENT</td></tr>
    </table>
</body>
</html>
HTML;

    $parsed = app(NabtebResult::class)->parseResult($html);

    expect($parsed['status'])->toBe('success')
        ->and($parsed['candidate']['name'])->toBe('JOHN NABTEB')
        ->and($parsed['candidate']['exam_number'])->toBe('38001178')
        ->and($parsed['result']['board'])->toBe('NABTEB')
        ->and($parsed['result']['subjects'])->toHaveCount(2)
        ->and($parsed['result']['subjects'][1])->toMatchArray([
            'subject' => 'MATHEMATICS',
            'grade' => 'A1',
            'remark' => 'EXCELLENT',
        ]);
});

it('parses NABTEB eWorld result pages that use pass grade codes', function () {
    $html = <<<'HTML'
<!doctype html>
<html>
<body>
    <table>
        <tr><td>NABTEBeWorld NABTEB - Results Disclaimer : The results given below are correct at the time of release of the results. The Board and its agents accept no responsibility thereafter for errors or omissions caused as a result of their transmission via the Internet.</td></tr>
        <tr><td>NABTEB - Results</td></tr>
        <tr><td>Disclaimer : The results given below are correct at the time of release of the results. The Board and its agents accept no responsibility thereafter for errors or omissions caused as a result of their transmission via the Internet.</td></tr>
        <tr><td>Candidate's Details</td></tr>
        <tr><td>Candidate Number</td><td>13123006</td></tr>
        <tr><td>Candidate Name</td><td>TEST NABTEB CANDIDATE</td></tr>
        <tr><td>Type of Examination</td><td>NOVEMBER/DECEMBER, 2021</td></tr>
        <tr><td>Trade Name</td><td>GENERAL EDUCATION</td></tr>
        <tr><td>Examination Centre</td><td>TEST CENTRE</td></tr>
        <tr><td>Card Details</td></tr>
        <tr><td>Card use</td><td>4 of 5</td></tr>
        <tr><td>Results</td></tr>
        <tr><td>TRADE RELATED</td></tr>
        <tr><td>COMMERCE</td><td>P7</td></tr>
        <tr><td>GOVERNMENT</td><td>P7</td></tr>
        <tr><td>GENERAL EDUCATION</td></tr>
        <tr><td>ENGLISH LANGUAGE</td><td>C4</td></tr>
        <tr><td>MATHEMATICS</td><td>A1</td></tr>
        <tr><td>ECONOMICS</td><td>C5</td></tr>
        <tr><td>LITERATURE-IN-ENGLISH</td><td>C5</td></tr>
        <tr><td>INFORMATION AND COMMUNICATIONS TECHNOLOGY</td><td>C4</td></tr>
    </table>
</body>
</html>
HTML;

    $parsed = app(NabtebResult::class)->parseResult($html);

    expect($parsed['status'])->toBe('success')
        ->and($parsed['candidate']['name'])->toBe('TEST NABTEB CANDIDATE')
        ->and($parsed['candidate']['exam_number'])->toBe('13123006')
        ->and($parsed['candidate']['exam_year'])->toBe('2021')
        ->and($parsed['candidate']['exam_type'])->toBe('NOVEMBER/DECEMBER, 2021')
        ->and($parsed['result']['subjects'])->toHaveCount(7)
        ->and($parsed['result']['subjects'][0])->toMatchArray([
            'subject' => 'COMMERCE',
            'grade' => 'P7',
        ]);
});

it('parses NABTEB A2 and A3 grades returned by the live result table', function () {
    $html = <<<'HTML'
    <html><body><table>
        <tr><th>Candidate Number</th><td>31293094</td></tr>
        <tr><th>Candidate Name</th><td>AKINRINOLA AKEEM KEHINDE</td></tr>
        <tr><th>OFFICE PRACTICE</th><td>A2</td></tr>
        <tr><th>MATHEMATICS</th><td>A3</td></tr>
        <tr><th>AGRICULTURAL SCIENCE</th><td>A2</td></tr>
    </table></body></html>
    HTML;

    $parsed = app(NabtebResult::class)->parseResult($html);

    expect($parsed['status'])->toBe('success')
        ->and($parsed['subjects'])->toBe([
            ['subject' => 'OFFICE PRACTICE', 'grade' => 'A2', 'remark' => null, 'score' => null],
            ['subject' => 'MATHEMATICS', 'grade' => 'A3', 'remark' => null, 'score' => null],
            ['subject' => 'AGRICULTURAL SCIENCE', 'grade' => 'A2', 'remark' => null, 'score' => null],
        ]);
});

it('maps NABTEB html error responses into structured errors', function () {
    $parsed = app(NabtebResult::class)->parseResult('<html><head><title>Length Required</title></head><body><h2>Length Required</h2><p>HTTP Error 411. The request must be chunked or have a content length.</p></body></html>');

    expect($parsed['status'])->toBe('error')
        ->and($parsed['code'])->toBe('UNKNOWN_ERROR')
        ->and($parsed['message'])->toBe('Length Required');
});

it('charges NABTEB fetch separately and returns candidate plus result data', function () {
    $user = createResultApiUser(100);
    createResultService('nabteb-result-form', 4);
    $fetchService = createResultService('nabteb-result-fetch', 35);

    CustomerServicePricing::create([
        'user_id' => $user->id,
        'verification_service_id' => $fetchService->id,
        'price' => 21,
        'is_active' => true,
    ]);

    app()->instance(NabtebResult::class, new class extends NabtebResult
    {
        public function fetchResult(array $params): string
        {
            return '<html>NABTEB result</html>';
        }

        public function parseResult(string $html): array
        {
            return [
                'status' => 'success',
                'candidate' => [
                    'name' => 'NABTEB Candidate',
                    'exam_number' => '38001178',
                ],
                'result' => [
                    'board' => 'NABTEB',
                    'subjects' => [
                        ['subject' => 'COMMERCE', 'grade' => 'B3', 'remark' => 'GOOD', 'score' => 'GOOD'],
                    ],
                ],
                'subjects' => [
                    ['subject' => 'COMMERCE', 'grade' => 'B3', 'remark' => 'GOOD', 'score' => 'GOOD'],
                ],
                'overall' => null,
            ];
        }
    });

    $apiKey = ApiKey::generate($user->id, 'Production', 'live');

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$apiKey->getBearerToken(),
    ])->postJson('/api/v1/results/nabteb/fetch', [
        'candid' => '38001178',
        'examtype' => '01',
        'examyear' => '2024',
        'serial' => 'N123456789',
        'pin' => '012345678912',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('data.board', 'NABTEB')
        ->assertJsonPath('data.candidate.name', 'NABTEB Candidate')
        ->assertJsonPath('data.result.board', 'NABTEB')
        ->assertJsonPath('data.result.subjects.0.subject', 'COMMERCE');

    expect((float) $user->wallet()->first()->fresh()->balance)->toBe(79.0);

    $request = VerificationRequest::where('verification_service_id', $fetchService->id)->first();
    expect($request)->not->toBeNull()
        ->and((float) $request->amount_charged)->toBe(21.0)
        ->and($request->search_parameter)->toBe('38001178')
        ->and($request->request_data['parameters']['pin'])->toBe('012345678912')
        ->and($request->request_data['parameters']['serial'])->toBe('N123456789')
        ->and($request->request_data['customer_parameters']['pin'])->toBe('***REDACTED***')
        ->and($request->request_data['customer_parameters']['serial'])->toBe('***REDACTED***');
});
