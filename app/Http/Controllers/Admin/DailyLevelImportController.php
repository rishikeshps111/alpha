<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\DailyLevel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
class DailyLevelImportController extends Controller
{
    public function template(Request $request)
    {
        $request->validate(['format' => 'nullable|in:days,checklist']);
        $book = new Spreadsheet();
        $questions = [
            'Did you post today’s product WhatsApp status?',
            'Did you complete today’s learning feedback report?',
            'Did you attend the 10 AM session and submit feedback?',
            'Did you conduct or participate in a team discussion or conference call?',
            'Did you complete the 8 PM feedback today?',
            'Did you submit today’s daily report?',
            'Did you submit today’s attendance?',
            'Did you register any new ID today?',
            'Did you activate any new ID today?',
            'Did you activate any Income ID today?',
        ];
        $sheet = $book->getActiveSheet();
        $checklist = $request->query('format') === 'checklist';
        $sheet->setTitle($checklist ? 'Daily Checklist' : 'Day Questions');
        if ($checklist) {
            $rows = [['No.', 'Daily Checklist', 'Completed (Yes/No)', 'Remarks']];
            foreach ($questions as $index => $question) $rows[] = [$index + 1, $question, null, null];
            $sheet->fromArray($rows);
            foreach (['A'=>10, 'B'=>75, 'C'=>25, 'D'=>40] as $column=>$width) $sheet->getColumnDimension($column)->setWidth($width);
        } else {
            $sheet->fromArray([
                array_merge(['day_number'], array_map(fn($n) => 'question_'.$n, range(1,10)), ['status']),
                array_merge([1], $questions, ['Draft']),
                array_merge([2], $questions, ['Draft']),
            ]);
            $sheet->getColumnDimension('A')->setWidth(14);
            foreach (range('B', 'K') as $column) $sheet->getColumnDimension($column)->setWidth(35);
            $sheet->getColumnDimension('L')->setWidth(18);
        }
        $lastColumn = $checklist ? 'D' : 'L';
        $sheet->getStyle('A1:'.$lastColumn.'1')->getFont()->setBold(true);
        $sheet->getStyle('A1:'.$lastColumn.'1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFDCEAF7');
        $sheet->getStyle($sheet->calculateWorksheetDimension())->getAlignment()->setWrapText(true)->setVertical('top');
        $sheet->getDefaultRowDimension()->setRowHeight($checklist ? 40 : 100);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->freezePane('B2');
        $instructions = $book->createSheet()->setTitle('Instructions');
        $instructions->fromArray([
            ['How to import Day questions'],
            ['Edit the first sheet and keep its column headings unchanged. Only question text is imported, not completed answers or remarks.'],
            [$checklist ? 'The first sheet contains ten example questions numbered 1 through 10. Choose the First Day, Last Day and status on the import page.' : 'Each example row configures the Day in day_number. Replace or remove demo rows so only your intended Days remain.'],
            ['Use exactly ten nonempty questions, each with at most 1000 characters. Day numbers must be 1 through 365.'],
            ['Draft hides a Day. Published makes a Day available during the attendance window. Blank status keeps its current status.'],
            [$checklist ? 'The page initially keeps each Day’s status. Choose Published if needed. Review the preview and click Confirm Import to save.' : 'The demo Day rows are Draft. Review the preview and click Confirm Import to save.'],
            ['Questions 1 to 7 determine experience. Any Yes in questions 8 to 10 completes the Day. Existing user attempts and reports retain their recorded questions.'],
        ]);
        $instructions->getColumnDimension('A')->setWidth(110);
        $instructions->getStyle('A1:A7')->getAlignment()->setWrapText(true)->setVertical('top');
        $instructions->getDefaultRowDimension()->setRowHeight(45);
        $instructions->getStyle('A1')->getFont()->setBold(true);
        $book->setActiveSheetIndex(0);
        return response()->streamDownload(function () use ($book) { (new Writer($book))->save('php://output'); }, $checklist ? 'Alpha-Daily-Checklist-Sample.xlsx' : 'Alpha-Day-Questions.xlsx', ['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
    public function preview(Request $request)
    {
        $request->validate(['file'=>'required|file|mimes:xlsx|max:4096']);
        $request->session()->forget('daily_import');
        $reader = new Xlsx(); $reader->setReadDataOnly(true);
        try {
            $book=$reader->load($request->file('file')->getRealPath());
            $sheet=$book->getSheet(0);
            if ($sheet->getHighestDataRow()>366 || !in_array($sheet->getHighestDataColumn(), ['D', 'L'], true)) {
                return back()->withErrors(['file'=>'Use the 12-column Day template or the four-column Daily Checklist with ten questions.']);
            }
            $rows=$sheet->toArray(null,false,false,false);
        } catch (\Throwable $e) { return back()->withErrors(['file'=>'The Excel file could not be read. Use the supplied .xlsx template.']); }
        $expected=array_merge(['day_number'],array_map(fn($n)=>'question_'.$n,range(1,10)),['status']);
        if (($rows[0] ?? []) === ['No.', 'Daily Checklist', 'Completed (Yes/No)', 'Remarks']) {
            $rows = $this->expandChecklist($rows, $request, $expected);
        }
        if (array_map(fn($v)=>trim((string)$v),array_shift($rows)??[])!==$expected) return back()->withErrors(['file'=>'Column headings must match the downloaded template.']);
        $errors=[]; $seen=[]; $pending=[];
        foreach ($rows as $index=>$cells) {
            if (!array_filter($cells,fn($v)=>trim((string)$v)!=='')) continue;
            $row=array_combine($expected,array_map(fn($v)=>trim((string)$v),$cells));
            $rules=['day_number'=>'required|integer|between:1,365','status'=>'nullable|in:Draft,Published'];
            foreach (range(1,10) as $n) $rules['question_'.$n]='required|string|max:1000';
            $validator=Validator::make($row,$rules);
            foreach ($validator->errors()->all() as $error) $errors[]='Row '.($index+2).': '.$error;
            if ($validator->fails()) continue;
            $day=(int)$row['day_number'];
            if (isset($seen[$day])) { $errors[]='Row '.($index+2).': Duplicate Day '.$day; continue; }
            $seen[$day]=true;
            $level=DailyLevel::where('number',$day)->first();
            if (!$level) { $errors[]='Row '.($index+2).': Day does not exist.'; continue; }
            $pending[]=['day'=>$day,'questions'=>array_map(fn($n)=>['text'=>$row['question_'.$n],'correct_answer'=>true],range(1,10)), 'status'=>$row['status'], 'before'=>hash('sha256',json_encode([$level->questions,$level->is_active]))];
        }
        if (!$pending && !$errors) $errors[]='The file contains no Day rows.';
        if ($errors) return back()->withErrors($errors);
        $token=bin2hex(random_bytes(24));
        $request->session()->put('daily_import',['token'=>$token,'expires'=>time()+1800,'rows'=>$pending]);
        return view('admin.daily-levels.import-preview',['rows'=>$pending,'token'=>$token]);
    }

    private function expandChecklist(array $rows, Request $request, array $headings): array
    {
        $request->validate([
            'checklist_start_day' => 'nullable|integer|between:1,365',
            'checklist_end_day' => 'nullable|integer|between:1,365|gte:checklist_start_day',
            'checklist_status' => 'nullable|in:Draft,Published',
        ]);
        $questions = [];
        $errors = [];
        foreach (array_slice($rows, 1) as $index => $row) {
            if (!array_filter($row, fn ($value) => trim((string) $value) !== '')) continue;
            $number = filter_var($row[0], FILTER_VALIDATE_INT);
            $text = trim((string) ($row[1] ?? ''));
            if ($number === false || $number < 1 || $number > 10) {
                $errors[] = 'Row '.($index + 2).': No. must be a question number from 1 to 10.';
            } elseif (isset($questions[$number])) {
                $errors[] = 'Row '.($index + 2).': Duplicate question number '.$number.'.';
            } elseif ($text === '' || mb_strlen($text) > 1000) {
                $errors[] = 'Row '.($index + 2).': Question text must contain 1 to 1000 characters.';
            } else {
                $questions[$number] = $text;
            }
        }
        if (count($questions) !== 10) $errors[] = 'The Daily Checklist must contain questions numbered 1 through 10 exactly once.';
        if ($errors) throw \Illuminate\Validation\ValidationException::withMessages(['file' => $errors]);
        ksort($questions);
        $start = (int) ($request->input('checklist_start_day') ?: 1);
        $end = (int) ($request->input('checklist_end_day') ?: $start);
        if ($start > $end) throw \Illuminate\Validation\ValidationException::withMessages(['checklist_end_day' => 'The last Day must be greater than or equal to the first Day.']);
        $expanded = [$headings];
        foreach (range($start, $end) as $day) {
            $expanded[] = array_merge([$day], array_values($questions), [(string) $request->input('checklist_status', '')]);
        }
        return $expanded;
    }
    public function confirm(Request $request)
    {
        $request->validate(['token'=>'required|string']);
        $pending=$request->session()->get('daily_import');
        abort_unless($pending && $pending['expires']>=time() && hash_equals($pending['token'],$request->token),419,'Import preview expired. Upload the file again.');
        DB::transaction(function () use ($pending) {
            foreach ($pending['rows'] as $row) {
                $level=DailyLevel::where('number',$row['day'])->lockForUpdate()->firstOrFail();
                abort_unless(hash('sha256',json_encode([$level->questions,$level->is_active]))===$row['before'],409,'A Day changed after preview. Upload the file again.');
                $data=['questions'=>$row['questions']];
                if ($row['status']!=='') $data['is_active']=$row['status']==='Published';
                $level->update($data);
            }
        });
        $request->session()->forget('daily_import');
        return redirect()->route('admin.daily-levels.index')->with('success',count($pending['rows']).' Days imported successfully.');
    }
}
