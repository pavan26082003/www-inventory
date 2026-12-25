<?php
$j = json_decode(file_get_contents(__DIR__ . '/assignment-146-fixture.json'), true);
$lines = ["section_name\tsection_id\tqid\ttext\ttype\taudience\trequired\temp_ans\temp_rating\tmgr_ans\tmgr_rating\tevidence"];
foreach (array_merge($j['self_questions_detail']??[], $j['manager_questions_detail']??[]) as $q) {
  $lines[] = implode("\t", [
    $q['section_name']??'',
    $q['section_id']===null?'null':$q['section_id'],
    $q['question_id']??'',
    substr(str_replace(["\n","\t"],' ',$q['question_text']??''),0,60),
    $q['question_type']??'',
    $q['audience']??'',
    $q['is_required']??'',
    !empty($q['has_answer'])?'yes':'no',
    $q['rating']===null?'':$q['rating'],
    '',
    '',
    $q['evidence']??0
  ]);
}
// manager detail has different shape maybe
file_put_contents(__DIR__.'/question-contract.tsv', implode("\n",$lines)."\n");
echo "wrote question-contract.tsv\n";
echo "A self_answered=".$j['self_answered']."/".$j['self_questions']."\n";
echo "B manager=".$j['manager_answered']."/".$j['manager_questions']."\n";
