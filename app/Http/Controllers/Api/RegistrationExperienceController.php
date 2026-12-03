<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RegistrationGuestSession;
use App\Models\RegistrationVideoSetting;
use App\Services\MuxService;
use App\Services\RegistrationWfaBridge;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class RegistrationExperienceController extends Controller
{
    private const PASSCODE_RULES = ['required', 'string', 'regex:/^[0-9]{6}$/'];
    private const REFERENCE_RULES = ['sometimes', 'required', 'string', 'max:1024'];

    public function __construct(private RegistrationWfaBridge $bridge)
    {
    }

    public function me(Request $request): JsonResponse
    {
        return $this->progress($this->visit($request));
    }

    public function profile(Request $request): JsonResponse
    {
        $data = $request->validate(RegistrationAppController::profileRules($request));
        $visit = $this->visit($request);
        $visit->application->update($data);
        return $this->progress($visit);
    }

    public function unlock(Request $request): JsonResponse
    {
        $data = $request->validate(['passcode' => self::PASSCODE_RULES, 'registration_reference' => self::REFERENCE_RULES]);
        $visit = $this->visit($request);
        if (!$visit) {
            if (isset($data['registration_reference'])) {
                return $this->withReferenceVisit($data['registration_reference'], function (RegistrationGuestSession $visit) use ($data) {
                    return $this->linkStaff($visit, $data['passcode']) ?? response()->json([
                        'requires_passcode' => false,
                        'access_expires_at' => $visit->access_expires_at->setTimezone('Asia/Kolkata')->toIso8601String(),
                    ]);
                });
            }

            $access = $this->bridge->verifyPasscode($data['passcode']);
            return $access?->successful()
                ? response()->json(['requires_passcode' => false, 'access_expires_at' => $access->json('access_expires_at')])
                : $this->bridgeError($access);
        }

        return DB::transaction(function () use ($visit, $data) {
            $visit = RegistrationGuestSession::lockForUpdate()->findOrFail($visit->id);
            if (!$visit->usable()) {
                return $this->error('UNAUTHENTICATED', 'Start a new registration visit.', 401);
            }
            if (!$this->profileComplete($visit)) {
                return $this->error('PROFILE_REQUIRED', 'Complete your profile first.', 403);
            }
            return $this->linkStaff($visit, $data['passcode']) ?? $this->progress($visit);
        });
    }

    public function video(Request $request): JsonResponse
    {
        $visit = $this->visit($request);
        if ($visit) {
            if ($error = $this->checkVisit($visit)) {
                return $error;
            }
            $access = $this->bridge->access($visit);
        } else {
            $data = validator(['passcode' => $request->header('X-Staff-Passcode')], [
                'passcode' => self::PASSCODE_RULES,
            ])->validate();
            $access = $this->bridge->verifyPasscode($data['passcode']);
        }
        if (!$access?->successful()) {
            return $this->bridgeError($access);
        }

        $video = RegistrationVideoSetting::find(1)?->video;
        if (!$video?->registration_only || !$video->isReady() || !$video->mux_playback_id) {
            return $this->error('VIDEO_UNAVAILABLE', 'The Experience Centre video is not ready.', 404);
        }
        $deadline = CarbonImmutable::parse($access->json('access_expires_at'));
        $expires = min($deadline, now()->toImmutable()->addMinutes(30));
        if ($visit) {
            $expires = min($expires, $visit->access_expires_at, $visit->expires_at);
        }
        if ($expires->lte(now())) {
            return $this->error('PASSCODE_REQUIRED', 'Enter today’s staff passcode.', 403);
        }
        if (!config('services.mux.signing_key_id') || !config('services.mux.signing_private_key')) {
            return $this->error('VIDEO_UNAVAILABLE', 'The Experience Centre video is unavailable.', 503);
        }
        $signed = app(MuxService::class)->generatePlaybackToken($video->mux_playback_id, $expires);

        return response()->json(['data' => [
            'title' => $video->title,
            'playback_url' => 'https://stream.mux.com/'.rawurlencode($video->mux_playback_id).'.m3u8?token='.rawurlencode($signed['token']),
            'expires_at' => $expires->toIso8601String(),
        ]]);
    }

    public function documents(Request $request): JsonResponse
    {
        $visit = $this->visit($request);
        if ($visit && ($error = $this->checkVisit($visit))) {
            return $error;
        }

        $key = RegistrationAppController::requestKey($request);
        $data = $request->validate([
            'passcode' => $visit ? ['prohibited'] : self::PASSCODE_RULES,
            'registration_reference' => self::REFERENCE_RULES,
            'full_name' => [$visit ? 'required_with:mobile' : 'required', 'string', 'max:255'],
            'mobile' => [$visit ? 'required_with:full_name' : 'required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'hr' => ['nullable', 'string', 'max:255'],
            'identity_type' => ['required', 'in:aadhaar,driving_licence,voter_id'],
            'front_image' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'back_image' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'owner_id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'registration_id' => ['prohibited'],
        ]);

        $fields = [
            'name' => $data['full_name'] ?? $visit?->application->name,
            'mobile' => $data['mobile'] ?? $visit?->application->mobile,
            ...(isset($data['email']) ? ['email' => $data['email']] : []),
            ...(isset($data['hr']) ? ['hr' => $data['hr']] : []),
            'identity_type' => $data['identity_type'],
        ];
        $files = ['front_image' => $data['front_image'], 'back_image' => $data['back_image']];

        if (!$visit && isset($data['registration_reference'])) {
            return $this->withReferenceVisit($data['registration_reference'], function (RegistrationGuestSession $visit) use ($data, $key, $fields, $files) {
                return $this->linkStaff($visit, $data['passcode']) ?? $this->submitDocuments(
                    $visit, $data['passcode'], $key, $fields, $files
                );
            });
        }

        return $this->submitDocuments($visit, $data['passcode'] ?? null, $key, $fields, $files);
    }

    private function submitDocuments(?RegistrationGuestSession $visit, ?string $passcode, string $key, array $fields, array $files): JsonResponse
    {
        $result = $visit
            ? $this->bridge->upload($visit, $key, $fields, $files)
            : $this->bridge->uploadWithPasscode($passcode, $key, $fields, $files);
        if (!$result?->successful()) {
            return $this->bridgeError($result);
        }
        if ($visit) {
            $visit->update(['documents_submitted_at' => $visit->documents_submitted_at ?? now()]);
        }

        return response()->json([
            'message' => 'Documents submitted successfully.',
            'data' => ['id' => $result->json('document_id'), 'registration_id' => $visit?->registration_application_id],
        ], $result->status());
    }

    private function linkStaff(RegistrationGuestSession $visit, string $passcode): ?JsonResponse
    {
        $result = $this->bridge->unlock($visit, $passcode);
        if (!$result?->successful()) {
            return $this->bridgeError($result);
        }
        $visit->update([
            'wfa_owner_id' => $result->json('owner_id'),
            'wfa_owner_name' => $result->json('owner_name'),
            'wfa_grant_token' => $result->json('grant_token'),
            'access_expires_at' => CarbonImmutable::parse($result->json('access_expires_at'))->setTimezone(config('app.timezone')),
            'unlocked_at' => $visit->unlocked_at ?? now(),
        ]);

        return null;
    }

    private function withReferenceVisit(string $reference, callable $action): JsonResponse
    {
        try {
            $value = Crypt::decryptString($reference);
        } catch (DecryptException) {
            $value = '';
        }
        $prefix = 'registration-reference:';
        $id = str_starts_with($value, $prefix) ? substr($value, strlen($prefix)) : '';

        return DB::transaction(function () use ($id, $action) {
            $visit = Str::isUuid($id) ? RegistrationGuestSession::lockForUpdate()->find($id) : null;

            return $visit?->usable()
                ? $action($visit)
                : $this->error('INVALID_REGISTRATION_REFERENCE', 'Start a new registration to continue.', 422);
        });
    }

    public function logout(Request $request): JsonResponse
    {
        $this->visit($request)->update(['revoked_at' => now(), 'wfa_grant_token' => null]);
        return response()->json(['message' => 'Registration session ended.']);
    }

    private function visit(Request $request): ?RegistrationGuestSession
    {
        return $request->attributes->get('registration_guest');
    }

    private function profileComplete(RegistrationGuestSession $visit): bool
    {
        $record = $visit->application;
        return $record->state_id && $record->district_id && $record->language_id;
    }

    private function checkVisit(RegistrationGuestSession $visit): ?JsonResponse
    {
        if (!$this->profileComplete($visit)) {
            return $this->error('PROFILE_REQUIRED', 'Complete your profile first.', 403);
        }
        if (!$visit->wfa_grant_token || !$visit->access_expires_at?->gt(now())) {
            return $this->error('PASSCODE_REQUIRED', 'Enter today’s staff passcode.', 403);
        }
        return null;
    }

    private function progress(RegistrationGuestSession $visit): JsonResponse
    {
        return response()->json([
            'data' => $visit->application->load(RegistrationAppController::RELATIONS),
            'profile_complete' => $this->profileComplete($visit),
            'requires_passcode' => !$visit->wfa_grant_token || !$visit->access_expires_at?->gt(now()),
            'access_expires_at' => $visit->access_expires_at?->setTimezone('Asia/Kolkata')->toIso8601String(),
            'documents_submitted' => (bool) $visit->documents_submitted_at,
        ]);
    }

    private function bridgeError(?Response $result): JsonResponse
    {
        $code = $result?->json('code');
        return match ($code) {
            'INVALID_PASSCODE' => $this->error($code, 'Invalid or expired passcode.', 422),
            'OWNER_MISMATCH' => $this->error($code, 'Use the staff member already linked to this visit.', 409),
            'REQUEST_KEY_CONFLICT' => $this->error($code, 'Use a new key for a different upload.', 409),
            'DOCUMENT_REMOVED' => $this->error($code, 'This submission was removed by WFA staff.', 410),
            'PASSCODE_REQUIRED' => $this->error($code, 'Enter today’s staff passcode.', 403),
            default => $result?->status() === 422 && is_array($result->json('errors'))
                ? $this->error('UPLOAD_REJECTED', 'Work From Anywhere could not accept the supplied images.', 422)
                : $this->error('WFA_UNAVAILABLE', 'Work From Anywhere is temporarily unavailable. Please retry.', 503),
        };
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['code' => $code, 'message' => $message], $status);
    }
}
