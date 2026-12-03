<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use RuntimeException;
class QuizHistoryRecalculator
{
    public function run(string $backupFile): array
    {
        $directory=realpath(dirname($backupFile)); $root=realpath(base_path());
        if(!$directory||!$root||str_starts_with($directory.DIRECTORY_SEPARATOR,$root.DIRECTORY_SEPARATOR)) throw new RuntimeException('Backup directory must exist outside the application.');
        return DB::transaction(function()use($backupFile){
            $rows=DB::table('daily_level_attempts')->orderBy('id')->lockForUpdate()->get();
            $handle=fopen($backupFile,'x'); if(!$handle)throw new RuntimeException('Cannot create exclusive backup.');
            chmod($backupFile,0600);
            try{$json=json_encode($rows,JSON_THROW_ON_ERROR);if(fwrite($handle,$json)!==strlen($json))throw new RuntimeException('Incomplete backup.');}finally{fclose($handle);}
            $updated=0;$unchanged=0;$skipped=[];
            foreach($rows as $row){
                try{$answers=json_decode($row->answers,true,512,JSON_THROW_ON_ERROR);if(!is_array($answers))throw new \InvalidArgumentException();$data=app(QuizScoringService::class)->grade($answers);}catch(\JsonException|\InvalidArgumentException $e){$skipped[]=$row->id;continue;}
                $changed=false;foreach($data as $key=>$value)if((string)$row->$key!==(string)(is_bool($value)?(int)$value:$value))$changed=true;
                if($changed){DB::table('daily_level_attempts')->where('id',$row->id)->update($data);$updated++;}else $unchanged++;
            }
            return ['total'=>$rows->count(),'updated'=>$updated,'unchanged'=>$unchanged,'skipped_count'=>count($skipped),'skipped_attempt_ids'=>$skipped,'backup'=>$backupFile];
        });
    }
}
