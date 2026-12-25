<?php
namespace App\Services\HRMS\RecruitmentV2;

/** Canonical Recruitment V2 workflow. UI labels may change; stage meaning remains governed. */
class RecruitmentStageService
{
    public static function canonicalStages(): array
    {
        return array(
            array('key'=>'new','type'=>'new','label'=>'New','sort'=>10),
            array('key'=>'review','type'=>'review','label'=>'Review','sort'=>20),
            array('key'=>'interview','type'=>'interview','label'=>'Interview','sort'=>30),
            array('key'=>'decision','type'=>'decision','label'=>'Decision','sort'=>40),
            array('key'=>'offer','type'=>'offer','label'=>'Offer','sort'=>50),
            array('key'=>'joining','type'=>'joining','label'=>'Joining','sort'=>60),
        );
    }

    public static function allowedStageKeys(): array
    {
        return array('new','review','interview','decision','offer','joining','hired','closed');
    }

    public static function normalizeStage($stage): string
    {
        $stage=strtolower(trim((string)$stage));
        return in_array($stage,self::allowedStageKeys(),true)?$stage:'new';
    }

    /** Generic stage movement is intentionally conservative. Offer/joining are workflow actions. */
    public static function canManualMove(string $from,string $to): bool
    {
        $from=self::normalizeStage($from);$to=self::normalizeStage($to);
        $map=array(
            'new'=>array('review','closed'),
            'review'=>array('new','closed'),
            'interview'=>array('review','closed'),
            'decision'=>array('interview','closed'),
            'offer'=>array('decision','closed'),
            'joining'=>array(),
        );
        return isset($map[$from]) && in_array($to,$map[$from],true);
    }

    public static function humanStatus($status): string
    {
        $map=array(
            'draft'=>'Draft','submitted'=>'Awaiting Approval','approved'=>'Approved','returned'=>'Returned','rejected'=>'Rejected','cancelled'=>'Cancelled','converted_to_job'=>'Job Open',
            'open'=>'Open','paused'=>'Paused','closed'=>'Closed','new'=>'New','review'=>'Review','interview'=>'Interview','decision'=>'Decision','offer'=>'Offer','joining'=>'Joining','hired'=>'Hired','active'=>'Active','ready'=>'Ready',
            'scheduled'=>'Scheduled','completed'=>'Completed','cancelled_interview'=>'Cancelled','pending_approval'=>'Awaiting Approval','sent'=>'Sent','accepted'=>'Accepted','declined'=>'Declined',
            'selected'=>'Selected','hold'=>'On Hold','waiting'=>'Waiting','eligible'=>'Eligible','approved_reward'=>'Approved','payroll_queued'=>'Payroll Queued','paid'=>'Paid',
        );
        return isset($map[$status])?$map[$status]:ucwords(str_replace('_',' ',(string)$status));
    }

    public static function nextAction(array $app): array
    {
        $stage=(string)($app['stage_key'] ?? 'new');
        if((string)($app['status'] ?? 'active')!=='active') return array('key'=>'closed','label'=>'Application closed','detail'=>(string)($app['closed_reason'] ?? 'No further action.'));
        if($stage==='new') return array('key'=>'review','label'=>'Review application','detail'=>'Complete recruiter screening and decide whether to progress.');
        if($stage==='review') return array('key'=>'interview','label'=>'Schedule interview','detail'=>'Complete screening, then schedule the appropriate interview round.');
        if($stage==='interview') return array('key'=>'scorecards','label'=>'Complete interview & scorecards','detail'=>'Collect required panel feedback before final decision.');
        if($stage==='decision') return array('key'=>'decision','label'=>'Make final decision','detail'=>'Select, place on hold, or reject based on submitted evaluations.');
        if($stage==='offer') return array('key'=>'offer','label'=>'Complete offer workflow','detail'=>'Draft, approve, send and record the candidate response.');
        if($stage==='joining') return array('key'=>'joining','label'=>'Complete joining readiness','detail'=>'Finish onboarding tasks and verify eFactor identity before Employee Master handoff.');
        return array('key'=>$stage,'label'=>self::humanStatus($stage),'detail'=>'Continue the current recruitment workflow.');
    }
}
