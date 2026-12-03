<?php
namespace App\Services;
use InvalidArgumentException;
class QuizScoringService
{
    public function grade(array $answers): array
    {
        if(count($answers)!==10) throw new InvalidArgumentException('Exactly ten answers are required.');
        $byId=[];
        foreach($answers as $answer){
            $id=$answer['question_id']??null; $value=$answer['answer']??null;
            if(!is_numeric($id)||(string)(int)$id!==(string)$id||(int)$id<1||(int)$id>10||isset($byId[(int)$id])||!in_array($value,[true,false,0,1,'0','1'],true)) throw new InvalidArgumentException('Invalid or duplicate answer.');
            $byId[(int)$id]=(bool)$value;
        }
        $experience=count(array_filter(array_intersect_key($byId,array_flip(range(1,7)))));
        return ['score'=>count(array_filter($byId)),'experience_score'=>$experience,'experience_status'=>$experience===7?'High':($experience>=5?'Moderate':'Low Tracking'),'passed'=>$byId[8]||$byId[9]||$byId[10],'scoring_version'=>2];
    }
}
