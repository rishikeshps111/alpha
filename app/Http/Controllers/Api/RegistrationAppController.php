<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RegistrationGuestSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\RegistrationDistrict;
use App\Models\RegistrationLanguage;
use App\Models\RegistrationState;
use App\Services\RegistrationApplicationAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationAppController extends Controller
{
    public const RELATIONS = ['state:id,name', 'district:id,name,state_id', 'language:id,code,name', 'userGroup:id,name'];

    public function store(Request $request, RegistrationApplicationAssignmentService $assignmentService): JsonResponse
    {
        $includeProfile = $request->hasAny(['state_id', 'district_id', 'language_id']);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'mobile' => ['required', 'string', 'max:20'],
            ...($includeProfile ? self::profileRules($request) : []),
        ]);

        $legacy = $includeProfile && !$request->hasHeader('Idempotency-Key');
        $keyHash = hash('sha256', $legacy ? (string) Str::uuid() : self::requestKey($request));
        $fingerprint = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        try {
            [$visit, $created] = DB::transaction(function () use ($keyHash, $fingerprint, $data, $assignmentService) {
                $previous = RegistrationGuestSession::where('request_key_hash', $keyHash)->first();
                if ($previous) {
                    return [$previous, false];
                }
                $application = $assignmentService->create($data);
                $token = Str::random(64);

                return [RegistrationGuestSession::create([
                    'registration_application_id' => $application->id,
                    'request_key_hash' => $keyHash,
                    'fingerprint' => $fingerprint,
                    'token_hash' => hash('sha256', $token),
                    'token' => $token,
                    'expires_at' => now()->addDays(7),
                ]), true];
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            $visit = RegistrationGuestSession::where('request_key_hash', $keyHash)->first();
            if (!$visit) {
                throw $error;
            }
            $created = false;
        }

        if (!hash_equals($visit->fingerprint, $fingerprint) || !$visit->usable()) {
            return response()->json(['code' => 'REQUEST_KEY_CONFLICT', 'message' => 'Use a new key to start a different visit.'], 409);
        }
        $application = $visit->application->load(self::RELATIONS);
        $result = [
            'message' => 'Registration submitted successfully.',
            'data' => $application,
            'registration_reference' => Crypt::encryptString('registration-reference:'.$visit->id),
        ];

        return response()->json($legacy ? $result : $result + [
            'visit_token' => $visit->token,
            'token' => $visit->token,
            'token_type' => 'Bearer',
            'token_expires_at' => $visit->expires_at->toIso8601String(),
            'profile_complete' => (bool) ($application->state_id && $application->district_id && $application->language_id),
        ], $created ? 201 : 200)->header('Cache-Control', 'private, no-store');
    }

    public static function requestKey(Request $request): string
    {
        return strtolower(validator(
            ['idempotency_key' => $request->header('Idempotency-Key')],
            ['idempotency_key' => ['required', 'uuid:4']],
        )->validate()['idempotency_key']);
    }

    public static function profileRules(Request $request): array
    {
        return [
            'state_id' => ['required', 'integer', 'exists:registration_states,id'],
            'district_id' => ['required', 'integer', Rule::exists('registration_districts', 'id')->where('state_id', $request->integer('state_id'))],
            'language_id' => ['required', 'integer', 'exists:registration_languages,id'],
        ];
    }

    public function states(): JsonResponse
    {
        return response()->json(['data' => RegistrationState::query()->orderBy('name')->get(['id', 'name'])]);
    }

    public function districts(RegistrationState $state): JsonResponse
    {
        return response()->json(['data' => $state->districts()->orderBy('name')->get(['id', 'state_id', 'name'])]);
    }

    public function languages(): JsonResponse
    {
        return response()->json(['data' => RegistrationLanguage::query()
            ->orderByRaw("CASE WHEN LOWER(name) = 'tamil' OR LOWER(code) = 'ta' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get(['id', 'code', 'name'])]);
    }
}
