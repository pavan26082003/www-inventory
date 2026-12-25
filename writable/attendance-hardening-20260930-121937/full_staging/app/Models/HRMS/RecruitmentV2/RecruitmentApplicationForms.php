<?php
namespace App\Models\HRMS\RecruitmentV2;

/** Selected/default forms are consumed by applications, with an immutable answer snapshot. */
trait RecruitmentApplicationForms
{
    public function applicationFormForJob(int $brandId, array $job): array
    {
        $id=(int)($job['application_form_id']??0);
        $form=$id>0?$this->fetchOne('SELECT id,name,schema_json FROM hrms_rec_v2_application_forms WHERE brand_id=? AND id=? AND is_active=1',array($brandId,$id)):$this->fetchOne('SELECT id,name,schema_json FROM hrms_rec_v2_application_forms WHERE brand_id=? AND is_default=1 AND is_active=1 ORDER BY id DESC LIMIT 1',array($brandId));
        if (!$form && $id>0) { throw new \InvalidArgumentException('The job application form is unavailable. Please contact the recruitment team.'); }
        if (!$form) { return array('id'=>null,'name'=>'Standard application','fields'=>array()); }
        $schema=$this->decodeJson((string)$form['schema_json'],array());$fields=array();
        foreach ((array)($schema['fields']??array()) as $index=>$field) {
            $field['key']='q'.$index;
            $fields[]=$field;
        }
        return array('id'=>(int)$form['id'],'name'=>$form['name'],'fields'=>$fields);
    }

    private function applicationAnswerSnapshot(int $brandId, array $job, array $data, bool $required): array
    {
        $form=$this->applicationFormForJob($brandId,$job);$posted=$data['answers']??array();
        if (!is_array($posted)) { throw new \InvalidArgumentException('Application answers are invalid.'); }
        $answers=array();
        foreach ($form['fields'] as $field) {
            $key=$field['key'];$value=$posted[$key]??'';
            if (!is_scalar($value)) { throw new \InvalidArgumentException('Enter a single answer for '.$field['label'].'.'); }
            $value=trim((string)$value);$type=$field['type']??'text';
            if ($required && !empty($field['required']) && $value==='') { throw new \InvalidArgumentException('Please answer: '.$field['label']); }
            if (strlen($value)>5000) { throw new \InvalidArgumentException('Answer is too long: '.$field['label']); }
            if ($value!=='' && $type==='number' && !is_numeric($value)) { throw new \InvalidArgumentException('Enter a number for '.$field['label']); }
            if ($value!=='' && $type==='yes_no' && !in_array($value,array('yes','no'),true)) { throw new \InvalidArgumentException('Choose Yes or No for '.$field['label']); }
            if ($value!=='' && $type==='select' && !in_array($value,(array)($field['options']??array()),true)) { throw new \InvalidArgumentException('Choose an available option for '.$field['label']); }
            $answers[$key]=$value;
        }
        return array('form'=>$form,'answers'=>$answers,'submitted_at'=>$this->now());
    }
}
