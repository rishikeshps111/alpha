<?php

namespace App\Http\Controllers\FollowUp;

use App\Http\Controllers\Controller;
use App\Models\FollowUpHrLine;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HrLineController extends Controller
{
    public function index()
    {
        $lines = FollowUpHrLine::query()->where('follow_up_hr_id', Auth::guard('follow_up_hr')->id())
            ->orderBy('id')->get();

        return view('follow-up.hr.line-settings', compact('lines'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedLine($request);
        try {
            FollowUpHrLine::create(['follow_up_hr_id' => Auth::guard('follow_up_hr')->id(), ...$data]);
        } catch (UniqueConstraintViolationException $exception) {
            $this->duplicateName();
        }

        return redirect()->route('follow-up.hr.lines.index')->with('success', 'Line added.');
    }

    public function update(Request $request, FollowUpHrLine $line)
    {
        $this->authorizeLine($line);
        $data = $this->validatedLine($request, $line);
        try {
            $line->update($data);
        } catch (UniqueConstraintViolationException $exception) {
            $this->duplicateName();
        }

        return redirect()->route('follow-up.hr.lines.index')->with('success', 'Line updated.');
    }

    public function destroy(FollowUpHrLine $line)
    {
        $this->authorizeLine($line);
        DB::transaction(function () use ($line): void {
            if ($record = $line->teamPv) {
                $record->members()->delete();
                $record->delete();
            }
            $line->delete();
        });

        return redirect()->route('follow-up.hr.lines.index')->with('success', 'Line deleted.');
    }

    private function authorizeLine(FollowUpHrLine $line): void
    {
        abort_unless($line->follow_up_hr_id === Auth::guard('follow_up_hr')->id(), 404);
    }

    private function validatedLine(Request $request, ?FollowUpHrLine $line = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(['Active', 'Inactive'])],
        ]);
        $data['name'] = trim($data['name']);
        $data['name_key'] = FollowUpHrLine::nameKey($data['name']);
        $data['status'] = $data['status'] ?? 'Active';
        if (FollowUpHrLine::query()->where('follow_up_hr_id', Auth::guard('follow_up_hr')->id())
            ->where('name_key', $data['name_key'])
            ->when($line, fn ($query) => $query->whereKeyNot($line->id))->exists()) {
            $this->duplicateName();
        }

        return $data;
    }

    private function duplicateName(): never
    {
        throw ValidationException::withMessages(['name' => 'This line name is already in use.']);
    }
}
