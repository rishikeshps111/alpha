@extends('admin.layouts.app')
@section('content')
<div class="pagetitle"><h1>365 Days and Experience</h1></div>
<section class="section dashboard section-top-padding"><div class="main-table-container">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <p>Configure ten Yes/No questions for each Day. Questions 1–7 determine experience status; any Yes in questions 8–10 completes the Day. Day 365 restarts at Day 1, retaining experience.</p>
    <a href="{{ route('admin.daily-levels.attempts') }}" class="btn btn-primary mb-3">View Attempt History</a> <a href="{{ route('admin.daily-levels.reports') }}" class="btn btn-secondary mb-3">Weekly and Overall Reports</a>
    @if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <a class="btn btn-secondary mb-3" href="{{ route('admin.daily-levels.import.template') }}">Download Day Import Sample</a>
    <a class="btn btn-secondary mb-3" href="{{ route('admin.daily-levels.import.template', ['format' => 'checklist']) }}">Download Checklist Sample</a>
    <details class="border rounded p-3 mb-3">
        <summary class="fw-bold">Instructions</summary>
        <div class="mt-3">
            <p>Download a sample workbook above, replace its demo questions with your questions, and save it as an Excel .xlsx file. Both samples include a separate Instructions sheet for reference. The maximum upload size is 4 MB.</p>
            <h6>Choose the correct sample</h6>
            <ul>
                <li><strong>Day Import Sample:</strong> use this when different Days need different questions. Each row represents one Day. The sample contains two demo rows, for Days 1 and 2, with Draft status.</li>
                <li><strong>Checklist Sample:</strong> use this when the same ten questions should be copied to one Day or a range of Days. It contains ten numbered question rows.</li>
                <li>Edit the first worksheet only. The importer reads the first worksheet; the Instructions sheet is not imported.</li>
                <li>Keep the sample column headings unchanged. Do not add extra columns or merge cells.</li>
            </ul>
            <h6>Day Import Sample columns</h6>
            <ul>
                <li><strong>day_number:</strong> enter a whole number from 1 to 365. Each Day may appear only once in the file.</li>
                <li><strong>question_1 through question_10:</strong> enter all ten questions for every listed Day. Each question must contain text and may have up to 1,000 characters.</li>
                <li><strong>status:</strong> enter Published to make the Day available, or Draft to keep it unavailable. Leave status blank to preserve that Day's current status.</li>
                <li>Remove unused demo rows before importing. Only the Days listed in the workbook are updated; unlisted Days remain unchanged.</li>
                <li>The First Day, Last Day and Status controls under Daily Checklist format options do not apply to this row-per-Day format.</li>
            </ul>
            <h6>Checklist Sample columns and options</h6>
            <ul>
                <li>Keep these four headings: No., Daily Checklist, Completed (Yes/No), and Remarks.</li>
                <li>Number the ten questions from 1 to 10, without missing or repeated numbers. Enter the question text in Daily Checklist.</li>
                <li>Completed (Yes/No) and Remarks are ignored. This import configures questions; it does not import users' answers.</li>
                <li>Expand Daily Checklist format options below and choose First Day and Last Day, both between 1 and 365. Last Day must be equal to or greater than First Day.</li>
                <li>For Day 1 only, set both First Day and Last Day to 1. For Days 2 through 5, set First Day to 2 and Last Day to 5.</li>
                <li>Choose Published, Draft, or Keep each Day's status. The default range is Day 1 only and the default status preserves the existing status.</li>
                <li>The same ten questions will replace the configured questions on every Day in the selected range.</li>
            </ul>
            <h6>Preview and confirm</h6>
            <ol>
                <li>Choose your .xlsx file and, for a checklist, set the range and status options.</li>
                <li>Click Import and Preview. Uploading the file does not save changes.</li>
                <li>If validation fails, correct the reported rows and upload again. No Days are updated when validation fails.</li>
                <li>Review every Day, question and status in the preview. Click Confirm Import only when the preview is correct.</li>
                <li>Complete confirmation within 30 minutes. If the preview expires or a Day is edited after preview, upload again to obtain a fresh preview.</li>
            </ol>
            <h6>Scoring and existing history</h6>
            <p>Questions 1–7 determine experience: 0–4 Yes answers = Low Tracking, 5–6 = Moderate, and 7 = High. Any Yes answer in questions 8–10 completes the Day. These rules do not change when importing questions.</p>
            <p>Importing replaces the selected Days' question configuration for future attempts. Existing user attempts, recorded answers, experience and reports are preserved. Published Days require all ten questions. Crown Attendance uses the configured opening time in IST.</p>
        </div>
    </details>
    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.daily-levels.import.preview') }}" class="mb-3">@csrf
    <label for="day-import">Import Day Questions (.xlsx; max 4 MB)</label>
    <input id="day-import" type="file" name="file" accept=".xlsx" required>
    <details class="my-2"><summary>Daily Checklist format options</summary>
        <p>For a sheet with No., Daily Checklist, Completed (Yes/No), and Remarks columns, import the ten question texts into the selected Days. Completed answers and Remarks are ignored. The preview requires confirmation before saving.</p>
        <label>First Day <input type="number" name="checklist_start_day" min="1" max="365" value="{{ old('checklist_start_day', 1) }}"></label>
        <label>Last Day <input type="number" name="checklist_end_day" min="1" max="365" value="{{ old('checklist_end_day', 1) }}"></label>
        <label>Status <select name="checklist_status"><option value="">Keep each Day's status</option><option value="Published" @selected(old('checklist_status') === 'Published')>Published</option><option value="Draft" @selected(old('checklist_status') === 'Draft')>Draft</option></select></label>
    </details>
    <button class="btn btn-primary" type="submit">Import and Preview</button></form>
    <table class="table table-striped"><thead><tr><th>Day</th><th>Questions</th><th>Completion</th><th>Status</th><th>Action</th></tr></thead><tbody>
    @foreach($levels as $level)<tr><td>{{ $level->number }}</td><td>{{ count($level->questions ?? []) }} / 10</td><td>Any Yes in Q8–10</td><td>{{ $level->is_active ? 'Published' : 'Draft' }}</td><td><a class="btn btn-sm btn-primary" href="{{ route('admin.daily-levels.edit', $level) }}">Edit</a></td></tr>@endforeach
    </tbody></table>{{ $levels->links('pagination::bootstrap-5') }}
</div></section>
@endsection
