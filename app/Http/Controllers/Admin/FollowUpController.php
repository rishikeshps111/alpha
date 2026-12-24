<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FollowUpAdmin;
use App\Models\FollowUpFile;
use App\Models\FollowUpPasscode;
use App\Models\SkillLevel;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FollowUpController extends Controller
{
    public function admins(Request $request)
    {
        if ($request->ajax()) {
            return datatables()->eloquent(FollowUpAdmin::query()->with('user')->select('follow_up_admins.*'))
                ->addIndexColumn()
                ->addColumn('user_name', fn (FollowUpAdmin $admin) => e($admin->user?->name ?? 'Deleted user'))
                ->addColumn('distributor_id', fn (FollowUpAdmin $admin) => e($admin->user?->distributor_id ?? ''))
                ->editColumn('passcode', fn (FollowUpAdmin $admin) => e($admin->passcode))
                ->addColumn('action', fn (FollowUpAdmin $admin) => '<div class="action-btns"><button class="btn-edit follow-up-admin-edit" type="button" data-id="'.$admin->id.'" title="Edit" aria-label="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button class="btn-delete follow-up-admin-delete" type="button" data-id="'.$admin->id.'" title="Delete" aria-label="Delete"><i class="fa-solid fa-trash"></i></button><form action="'.route('admin.follow-up.admins.enter', $admin).'" method="POST" class="d-inline"><input type="hidden" name="_token" value="'.csrf_token().'"><button class="btn btn-sm btn-success text-white" type="submit" title="Get In"><i class="fa-solid fa-right-to-bracket"></i> Get In</button></form></div>')
                ->rawColumns(['action'])->toJson();
        }
        return view('admin.follow-up.admins');
    }

    public function searchUsers(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $users = User::query()->whereNotNull('distributor_id')->where('distributor_id', '!=', '')
            ->whereHas('skillLevel', fn ($query) => $query->where('code', 'DM'))
            ->when($term !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->where('name', 'like', '%'.$term.'%')->orWhere('distributor_id', 'like', '%'.$term.'%')))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'distributor_id']);
        return response()->json(['results' => $users->map(fn (User $user) => [
            'id' => $user->id, 'text' => $user->name.' ('.$user->distributor_id.')',
            'name' => $user->name, 'distributor_id' => $user->distributor_id,
        ])->all()]);
    }

    public function storeAdmin(Request $request)
    {
        $data = $this->adminData($request);
        try {
            $admin = FollowUpAdmin::create($data);
        } catch (UniqueConstraintViolationException $e) {
            $this->throwAdminUniqueError($data);
        }
        return response()->json(['message' => 'Follow Up admin added.', 'data' => $this->adminResponse($admin)], 201);
    }

    public function showAdmin(FollowUpAdmin $admin)
    {
        return response()->json(['data' => $this->adminResponse($admin)]);
    }

    public function updateAdmin(Request $request, FollowUpAdmin $admin)
    {
        $data = $this->adminData($request, $admin);
        try {
            $admin->update($data);
        } catch (UniqueConstraintViolationException $e) {
            $this->throwAdminUniqueError($data, $admin);
        }
        return response()->json(['message' => 'Follow Up admin updated.', 'data' => $this->adminResponse($admin)]);
    }

    public function destroyAdmin(FollowUpAdmin $admin)
    {
        $admin->delete();
        return response()->json(['message' => 'Follow Up admin deleted.']);
    }

    public function enterAdmin(Request $request, FollowUpAdmin $admin)
    {
        abort_unless($admin->user()->exists(), 404);
        Auth::guard('follow_up_admin')->login($admin);
        $request->session()->regenerate();
        $request->session()->put('follow_up_impersonator', Auth::guard('admin')->id());
        return redirect()->route('follow-up.hrs.index');
    }

    public function files(Request $request)
    {
        if ($request->ajax()) {
            return datatables()->eloquent(FollowUpFile::query()->select('follow_up_files.*'))
                ->addIndexColumn()
                ->addColumn('file_name', fn (FollowUpFile $file) => $this->fileNameWithIcon($file))
                ->editColumn('file_date', fn (FollowUpFile $file) => $file->file_date->format('d-m-Y'))
                ->editColumn('title', fn (FollowUpFile $file) => e($file->title))
                ->addColumn('action', fn (FollowUpFile $file) => '<div class="action-btns"><a class="btn-view follow-up-file-view" href="'.route('admin.follow-up.files.view', $file).'" data-pdf="'.($file->mime_type === 'application/pdf' ? '1' : '0').'" data-name="'.e($file->original_filename).'" title="View" aria-label="View"><i class="fa-solid fa-eye"></i></a><button class="btn-delete follow-up-file-delete" type="button" data-id="'.$file->id.'" title="Delete" aria-label="Delete"><i class="fa-solid fa-trash"></i></button></div>')
                ->rawColumns(['file_name', 'action'])->toJson();
        }
        return view('admin.follow-up.files');
    }

    public function storeFile(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'file_date' => ['required', 'date_format:Y-m-d'],
            'title' => ['required', 'string', 'max:255'],
        ]);
        $upload = $request->file('file');
        $path = $upload->store('follow-up/files', 'local');
        if (! $path) throw ValidationException::withMessages(['file' => 'Unable to save the uploaded file.']);
        try {
            $file = FollowUpFile::create([
                'title' => $data['title'], 'file_date' => $data['file_date'], 'file_path' => $path,
                'original_filename' => basename($upload->getClientOriginalName()), 'mime_type' => $upload->getMimeType(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        return response()->json(['message' => 'File uploaded.', 'data' => ['id' => $file->id]], 201);
    }

    public function viewFile(Request $request, FollowUpFile $file)
    {
        abort_unless(Storage::disk('local')->exists($file->file_path), 404);
        $name = basename($file->original_filename);
        return $file->mime_type === 'application/pdf' && ! $request->boolean('download')
            ? Storage::disk('local')->response($file->file_path, $name, [], 'inline')
            : Storage::disk('local')->download($file->file_path, $name);
    }

    public function destroyFile(FollowUpFile $file)
    {
        $path = $file->file_path;
        $file->delete();
        Storage::disk('local')->delete($path);
        return response()->json(['message' => 'File deleted.']);
    }

    public function passcode()
    {
        return view('admin.follow-up.passcode', ['passcode' => FollowUpPasscode::where('key', 'shared')->first()?->passcode]);
    }

    public function savePasscode(Request $request)
    {
        $data = $request->validate(['passcode' => ['required', 'string', 'max:255']]);
        FollowUpPasscode::updateOrCreate(['key' => 'shared'], ['passcode' => $data['passcode']]);
        return response()->json(['message' => 'Passcode saved.']);
    }

    private function adminData(Request $request, ?FollowUpAdmin $admin = null): array
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNotNull('distributor_id')->where('distributor_id', '!=', '')
                ->where(fn ($query) => $query->whereIn('skill_level_id', SkillLevel::query()->where('code', 'DM')->select('id'))), Rule::unique('follow_up_admins', 'user_id')->ignore($admin?->id)],
            'passcode' => ['required', 'string', 'max:255'],
        ]);
        if (FollowUpAdmin::query()->where('passcode_hash', FollowUpAdmin::passcodeHash($data['passcode']))
            ->when($admin, fn ($query) => $query->whereKeyNot($admin->id))->exists()) {
            throw ValidationException::withMessages(['passcode' => 'This passcode is already in use.']);
        }
        return $data;
    }

    private function throwAdminUniqueError(array $data, ?FollowUpAdmin $admin = null): never
    {
        if (FollowUpAdmin::query()->where('passcode_hash', FollowUpAdmin::passcodeHash($data['passcode']))
            ->when($admin, fn ($query) => $query->whereKeyNot($admin->id))->exists()) {
            throw ValidationException::withMessages(['passcode' => 'This passcode is already in use.']);
        }
        throw ValidationException::withMessages(['user_id' => 'This user is already a Follow Up admin.']);
    }

    private function adminResponse(FollowUpAdmin $admin): array
    {
        $admin->load('user');
        return ['id' => $admin->id, 'user_id' => $admin->user_id,
            'user_name' => $admin->user?->name, 'distributor_id' => $admin->user?->distributor_id,
            'passcode' => $admin->passcode];
    }

    private function fileNameWithIcon(FollowUpFile $file): string
    {
        [$icon, $color] = match (strtolower(pathinfo($file->original_filename, PATHINFO_EXTENSION))) {
            'pdf' => ['fa-file-pdf', 'text-danger'],
            'doc', 'docx' => ['fa-file-word', 'text-primary'],
            'xls', 'xlsx' => ['fa-file-excel', 'text-success'],
            default => ['fa-file', 'text-secondary'],
        };

        return '<i class="fa-solid '.$icon.' '.$color.' me-2" aria-hidden="true"></i>'.e($file->original_filename);
    }
}
