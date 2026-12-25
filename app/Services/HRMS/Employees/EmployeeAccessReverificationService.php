<?php
namespace App\Services\HRMS\Employees;

use App\Models\HRMS\HRMSBaseModel;
use App\Services\HRMS\Authorization\FactorApiV1Client;

/** Guided Identity & Access V2 — strictly read-only Factor decisions. PHP 7.4. */
class EmployeeAccessReverificationService extends HRMSBaseModel
{
    public function inspect($brandId, int $employeeId, int $actorHrmsId = 0): array
    {
        $digital=new EmployeeDigitalAccessService();
        $employee=$digital->employee($brandId,$employeeId);
        if (!$employee) { throw new \InvalidArgumentException('Employee not found in this company.'); }
        $factorId=(int)($employee['factor_user_id']??0);
        $branch=\App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id']??'');
        $brand=\App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $linked=$factorId>0 && !empty($employee['factor_verified_at']);
        $identity=$linked;
        $identityState=$linked?'checking':'not_linked';
        $identityUnavailable=false;
        $gridId=null;
        if ($linked) {
            $proof=(new FactorApiV1Client())->identity($factorId);
            $identityUnavailable=empty($proof['ok']);
            $identity=!empty($proof['verified']);
            if ($identity && (int)($proof['factor_user_id']??0)===$factorId) $gridId=$proof['grid_id']??null;
            $identityState=$identityUnavailable?'unavailable':($identity?'active':'inactive');
        }
        $active=strtolower((string)($employee['status']??''))==='active';
        $localEnabled=(int)($employee['can_login']??0)===1;
        $status=$digital->status($brandId,$employeeId);
        $level=(string)($status['access_level']??'employee');
        $expectedRole = in_array($level, array('hr', 'manager', 'employee'), true) ? $level : 'employee';
        $roleRow=$this->fetchOne("SELECT ur.id FROM hrms_user_roles ur JOIN hrms_roles r ON r.id=ur.role_id WHERE ur.brand_id=? AND ur.user_id=? AND ur.status='active' AND ur.is_primary=1 AND r.status='active' AND r.role_key=? LIMIT 1",
            array($brandId,$employeeId,$expectedRole));
        $localRoleGood=!empty($roleRow['id']);
        $checks=array();
        $checks[]=array('code'=>'identity','label'=>'Factor identity linked',
            'state'=>$identity?'ok':($identityUnavailable?'unavailable':'issue'),
            'detail'=>$identity?'Linked account is active in Factor.':($identityUnavailable
                ?'Factor identity verification is unavailable.':($linked
                    ?'The linked Factor account is no longer active.':'Link an E-Factor account first.')));
        $membershipState=$identity?'unknown':'not_checked';
        $grantState='not_checked';
        $reason='IDENTITY_NOT_LINKED';
        $factorAllowed=false;
        $unavailable=$identityUnavailable;
        if ($identity && $branch!=='' && $brand!=='') {
            $client=new FactorApiV1Client();
            $member=$client->membership($factorId,$brand);
            if (empty($member['ok'])) {
                $reason=(string)($member['reason_code']??'');
                if ($reason==='FACTOR_UNAVAILABLE') {
                    $unavailable=true;
                    $membershipState='unavailable';
                } else {
                    $membershipState=(string)($member['message']??'')==='Membership not found.'?'missing':'revoked';
                    $reason=$membershipState==='missing'?'MEMBERSHIP_REQUIRED':'MEMBERSHIP_REVIEW_REQUIRED';
                }
            } else {
                $membershipState='active';
                $modules=(array)($member['modules']??array());
                $grantState=in_array('hrms',$modules,true)?'assigned':'missing';
                $scope=$client->membershipBranchStatus($factorId,$brand,$branch);
                if (empty($scope['allowed'])) {
                    $reason=(string)($scope['reason_code']??'BRANCH_ACCESS_DENIED');
                    if ($reason==='FACTOR_UNAVAILABLE') $unavailable=true;
                } else {
                    $decision=$client->authorize($factorId,$brand,$branch,'hrms');
                    $factorAllowed=!empty($decision['allowed']);
                    $reason=(string)($decision['reason_code']??($factorAllowed?'ACCESS_GRANTED':'AUTHORIZATION_FAILED'));
                    if ($reason==='FACTOR_UNAVAILABLE') $unavailable=true;
                    if ($factorAllowed) $grantState='active';
                    if ($reason==='MODULE_REVOKED_OVERLAY') $grantState='revoked';
                }
            }
        } elseif ($identity) { $reason='INVALID_BRANCH_SCOPE'; }
        elseif ($identityUnavailable) { $reason='FACTOR_UNAVAILABLE'; }
        elseif ($linked) { $reason='FACTOR_ACCOUNT_INVALID'; }
        $checks[]=array('code'=>'membership','label'=>'Company membership',
            'state'=>$unavailable?'unavailable':($membershipState==='active'?'ok':'issue'),
            'detail'=>$membershipState==='active'?'Active membership.':($membershipState==='missing'?'Owner approval required.':($unavailable?'Factor verification is unavailable.':'Membership needs review.')));
        $checks[]=array('code'=>'module','label'=>'HRMS module access',
            'state'=>$unavailable?'unavailable':($factorAllowed?'ok':'issue'),
            'detail'=>$factorAllowed?'HRMS authorized by Factor.':($grantState==='missing'?'HRMS assignment needs approval.':$reason));
        $checks[]=array('code'=>'login','label'=>'Local HRMS login',
            'state'=>$localEnabled?'ok':'issue',
            'detail'=>$localEnabled?'Local login enabled.':'Local login disabled.');
        $actorCanOnboard=false;
        if ($membershipState==='missing' && $actorHrmsId>0) {
            $actorRow=$this->fetchOne('SELECT factor_user_id, user_type FROM hrms_users WHERE id=? AND brand_id=? LIMIT 1',
                array($actorHrmsId,$brandId));
            $actorFactorId=(int)($actorRow['factor_user_id']??0);
            if ($actorFactorId>0) {
                $localAdmin=(new EmployeeBranchAuthorizationService())->isLocalHrmsAdministrator($actorHrmsId,$brandId,$actorRow);
                $actorCanOnboard=(new FactorApiV1Client())->mayOnboardMembership($actorFactorId,$brand,$branch,'hrms',array(
                    'module_admin_local'=>$localAdmin,
                    'hrms_admin_local'=>$localAdmin,
                ));
            }
        }
        $centralReviewNeeded=in_array($reason,array('BRANCH_ACCESS_DENIED','FACTOR_ACCOUNT_INVALID',
            'SUBSCRIPTION_INACTIVE','SUBSCRIPTION_EXPIRED','MODULE_REVOKED_OVERLAY',
            'MEMBERSHIP_SUSPENDED','MEMBERSHIP_REMOVED','MODULE_CATALOGUE_INACTIVE'),true);
        $canEnable=$identity && $active && !$unavailable && !$centralReviewNeeded
            && !in_array($membershipState,array('revoked','unavailable'),true)
            && $grantState!=='revoked' && $branch!==''
            && ($membershipState!=='missing'||$actorCanOnboard);
        $verified=$identity && $active && $factorAllowed && $localEnabled && $localRoleGood;
        return array(
            'state'=>$unavailable?'unavailable':($verified?'verified':($localEnabled?'central_blocked':'setup_required')),
            'identity_verified'=>$identity, 'identity_linked'=>$linked,
            'identity_account_state'=>$identityState,
            'grid_id'=>$gridId,
            'membership_state'=>$membershipState, 'grant_state'=>$grantState,
            'factor_allowed'=>$factorAllowed,'factor_reason_code'=>$reason,
            'local_login_enabled'=>$localEnabled,'login_enabled'=>$verified,
            'access_level'=>$level,'local_role_valid'=>$localRoleGood,'can_enable'=>$canEnable,
            'can_disable'=>$localEnabled,
            'needs_membership_approval'=>$membershipState==='missing' && $actorCanOnboard,
            'needs_grant_approval'=>($membershipState==='active' && !$factorAllowed
                && $reason==='MODULE_NOT_ASSIGNED'),
            'can_restore'=>false,'can_reapply'=>false,'can_repair'=>false,'scope_conflict'=>false,
            'checks'=>$checks,'requires_owner_approval'=>$membershipState==='missing' && !$actorCanOnboard,
            'actor_can_onboard'=>$actorCanOnboard, 'central_review_required'=>$centralReviewNeeded,
            'employee_active'=>$active,
        );
    }
}
