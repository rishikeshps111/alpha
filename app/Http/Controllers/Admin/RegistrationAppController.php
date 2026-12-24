<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RegistrationApplication;
use App\Models\RegistrationDistrict;
use App\Models\RegistrationGuestSession;
use App\Models\RegistrationLanguage;
use App\Models\Role;
use App\Models\RegistrationShareLink;
use App\Models\RegistrationState;
use App\Models\RegistrationUserGroup;
use App\Services\RegistrationApplicationAssignmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationAppController extends Controller
{
    public function index(Request $request)
    {
        $canShare = (int) $request->user('admin')?->role_id === Role::PRIMARY_ROLE_ID;
        return view('admin.registration-app.index', [
            'canShare' => $canShare,
            'shareLinks' => $canShare ? RegistrationShareLink::with('userGroup')->latest('id')->get() : null,
            'userGroups' => RegistrationUserGroup::query()->orderBy('sort_order')->get(['id', 'name']),
            'registrationVideos' => \App\Models\MuxVideo::where('registration_only', true)->latest('id')->get(),
            'activeVideo' => \App\Models\RegistrationVideoSetting::find(1)?->video,
        ]);
    }

    public function data(Request $request)
    {
        $canDelete = (int) $request->user('admin')?->role_id === Role::PRIMARY_ROLE_ID;
        $query = RegistrationApplication::with(['state:id,name', 'district:id,name', 'language:id,name', 'userGroup:id,name'])
            ->with('guestSession:id,registration_application_id,wfa_owner_name,unlocked_at')
            ->select('registration_applications.*');

        if (!$request->filled('order')) {
            $query->latest()->orderByDesc('id');
        }

        if ($request->filled('user_group_id')) {
            $query->where('registration_user_group_id', $request->integer('user_group_id'));
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [$request->start_date . ' 00:00:00', $request->end_date . ' 23:59:59']);
        }

        return datatables()->eloquent($query)
            ->orderColumn('created_at', 'registration_applications.created_at $1, registration_applications.id $1')
            ->addIndexColumn()
            ->addColumn('select_row', fn ($row) => '<input type="checkbox" class="registration-select" value="' . $row->id . '">')
            ->addColumn('state_name', fn ($row) => $row->state?->name ?? '-')
            ->addColumn('district_name', fn ($row) => $row->district?->name ?? '-')
            ->addColumn('language_name', fn ($row) => $row->language?->name ?? '-')
            ->addColumn('user_group_name', fn ($row) => $row->userGroup?->name ?? '-')
            ->addColumn('wfa_staff', fn ($row) => $row->guestSession?->wfa_owner_name ?? '-')
            ->addColumn('passcode_used_at', fn ($row) => $row->guestSession?->unlocked_at?->setTimezone('Asia/Kolkata')->format('d M Y H:i') ?? '-')
            ->addColumn('action', fn ($row) => '<button type="button" class="btn btn-success btn-sm whatsapp-share" data-url="' . route('admin.registration-app.whatsapp-share', $row) . '" data-mobile="' . e($row->mobile) . '" title="Open WhatsApp"><i class="fa-brands fa-whatsapp"></i></button>' . ($canDelete ? ' <button type="button" class="btn btn-danger btn-sm registration-delete" data-id="' . $row->id . '" data-url="' . route('admin.registration-app.destroy', $row) . '" title="Delete registration" aria-label="Delete registration"><i class="fa-solid fa-trash"></i></button>' : ''))
            ->editColumn('created_at', fn ($row) => optional($row->created_at)->format('d M Y H:i'))
            ->rawColumns(['select_row', 'action'])
            ->toJson();
    }

    public function create()
    {
        return view('admin.registration-app.create', [
            'states' => RegistrationState::orderBy('name')->get(),
            'languages' => RegistrationLanguage::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, RegistrationApplicationAssignmentService $assignmentService)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'mobile' => ['required', 'string', 'max:20'],
            'state_id' => ['required', 'exists:registration_states,id'],
            'district_id' => ['required', 'exists:registration_districts,id'],
            'language_id' => ['required', 'exists:registration_languages,id'],
        ]);
        abort_unless(RegistrationDistrict::whereKey($data['district_id'])->where('state_id', $data['state_id'])->exists(), 422, 'District does not belong to state.');
        $assignmentService->create($data);
        return redirect()->route('admin.registration-app.index')->with('success', 'Registration added successfully.');
    }

    public function districts(RegistrationState $state)
    {
        return response()->json($state->districts()->orderBy('name')->get(['id', 'name']));
    }

    public function markWhatsappShared(RegistrationApplication $registrationApplication)
    {
        if (! $registrationApplication->whatsapp_shared_at) {
            $registrationApplication->update(['whatsapp_shared_at' => now()]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Registration marked as shared on WhatsApp.',
            'shared_at' => $registrationApplication->whatsapp_shared_at?->toDateTimeString(),
        ]);
    }

    public function destroy(Request $request, RegistrationApplication $registrationApplication)
    {
        abort_unless((int) $request->user('admin')?->role_id === Role::PRIMARY_ROLE_ID, 403);

        DB::transaction(function () use ($registrationApplication): void {
            RegistrationGuestSession::where('registration_application_id', $registrationApplication->id)->delete();
            $registrationApplication->delete();
        });

        return response()->json(['message' => 'Registration deleted successfully.']);
    }

    public function export()
    {
        $rows = RegistrationApplication::with(['state', 'district', 'language', 'userGroup'])->latest()->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Mobile', 'State', 'District', 'Language', 'User Group', 'Registered At']);
            foreach ($rows as $row) {
                fputcsv($out, [$row->name, $row->mobile, $row->state?->name, $row->district?->name, $row->language?->name, $row->userGroup?->name, optional($row->created_at)->format('Y-m-d H:i:s')]);
            }
            fclose($out);
        }, 'registration-applications.csv', ['Content-Type' => 'text/csv']);
    }

    public function selectedExport(Request $request)
    {
        if ($request->input('format') === 'pdf' && $request->has('selected_ids')) {
            $request->validate(['selected_ids' => ['required', 'string', 'json']]);
            $request->merge(['ids' => json_decode($request->input('selected_ids'), true)]);
        }
        $data = $request->validate(['ids' => ['required', 'array', 'list', 'min:1'], 'ids.*' => ['required', 'integer', 'min:1'], 'format' => ['required', 'in:csv,xlsx,pdf']]);
        $query = RegistrationApplication::with(['state', 'district', 'language', 'userGroup'])->whereKey($data['ids']);
        if ($data['format'] === 'pdf') {
            $rows = $query->with('guestSession')->latest()->orderByDesc('id')->get();
            $this->validateExportRows($data['ids'], $rows->count());
            return Pdf::loadView('admin.registration-app.selected-pdf', compact('rows'))
                ->setPaper('a4', 'landscape')
                ->stream('selected-registrations.pdf', ['Attachment' => false])
                ->header('Cache-Control', 'private, no-store');
        }

        $rows = $query->get();
        $this->validateExportRows($data['ids'], $rows->count());
        RegistrationApplication::whereIn('id', $rows->pluck('id'))->whereNull('whatsapp_shared_at')->update(['whatsapp_shared_at' => now()]);
        return response()->streamDownload(function () use ($rows) { $out = fopen('php://output', 'w'); fputcsv($out, ['Name','Mobile','State','District','Language','User Group','Registered At']); foreach ($rows as $row) fputcsv($out, [$row->name,$row->mobile,$row->state?->name,$row->district?->name,$row->language?->name,$row->userGroup?->name,optional($row->created_at)->format('Y-m-d H:i:s')]); fclose($out); }, 'registration-applications.' . ($data['format'] === 'xlsx' ? 'xls' : 'csv'), ['Content-Type' => $data['format'] === 'xlsx' ? 'application/vnd.ms-excel' : 'text/csv']);
    }

    private function validateExportRows(array $ids, int $count): void
    {
        if (count(array_unique(array_map('intval', $ids))) !== $count) {
            throw ValidationException::withMessages(['ids' => 'One or more selected registrations no longer exist. Refresh the list and select them again.']);
        }
    }
}
