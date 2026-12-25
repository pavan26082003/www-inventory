<?php
namespace App\Models\Inventory;

use RuntimeException;

/** Unified damage register; supplier holding is not owned stock until supplementary acceptance. */
class InventoryDamageRecoveryModel extends InventoryStockControlModel
{
    private function tenant(array $context): array
    {
        $brand=$this->scopeBrand($context); $branch=$this->requireFactorBranch($context['branch_id']??'');
        $user=(int)($context['user_id']??0);
        if ($this->brandMissing($brand)||empty($context['can_access'])||$user<=0) throw new RuntimeException('Verified Inventory branch access is required.');
        return [$brand,$branch,$user];
    }
    private function allowed(array $context, string $permission): bool
    {
        $p=(array)($context['permissions']??[]); return in_array('inventory.*',$p,true)||in_array($permission,$p,true);
    }
    private function manager(array $context): void
    {
        $this->tenant($context);
        if (!$this->allowed($context,'inventory.stock.approve_adjustment')) throw new RuntimeException('Recovery manager approval is required.');
    }
    private function warehouse(array $context,int $id): array
    {
        list($brand,$branch)=$this->tenant($context);
        $w=$this->fetchOne("SELECT * FROM inventory_warehouses WHERE id=? AND brand_id=? AND branch_id=? AND status='active' FOR UPDATE",[$id,$brand,$branch]);
        if (!$w) throw new RuntimeException('Warehouse is not active in this branch.');
        return $w;
    }
    private function location(array $w,int $id): array
    {
        $l=$this->fetchOne("SELECT * FROM inventory_warehouse_locations WHERE id=? AND brand_id=? AND branch_id=? AND warehouse_id=? AND status='active' AND is_stock_holding=1 FOR UPDATE",[$id,$w['brand_id'],$w['branch_id'],$w['id']]);
        if (!$l) throw new RuntimeException('Stock location is unavailable.');
        return $l;
    }
    private function usable(array $l): bool
    {
        return !empty($l['is_pickable']) && empty($l['is_quarantine']) && empty($l['is_qc_hold']) && empty($l['is_receiving_staging']) && empty($l['is_outbound_staging']) && !in_array($l['location_type'],['employee_custody','repair_hold','qc_hold','quarantine'],true) && !InventoryWarehouseSystemLocationService::isSystemRecoveryCode((string)($l['location_code']??''));
    }
    private function balance(array $w,int $id): array
    {
        $b=$this->fetchOne("SELECT * FROM inventory_stock_balances WHERE id=? AND brand_id=? AND branch_id=? AND warehouse_id=? AND status='active' FOR UPDATE",[$id,$w['brand_id'],$w['branch_id'],$w['id']]);
        if (!$b) throw new RuntimeException('Stock balance no longer exists.'); return $b;
    }
    private function quantity($value): float
    {
        if (!is_numeric($value)||!is_finite((float)$value)||($q=round((float)$value,4))<=0||$q>999999999) throw new RuntimeException('Enter a valid positive quantity.');
        return $q;
    }
    private function reason($value): string
    {
        $s=trim((string)$value); if ($s===''||strlen($s)>500) throw new RuntimeException('Enter a reason (up to 500 characters).'); return $s;
    }
    private function put(string $table,array $data,array $where): void
    {
        if (!$this->updateRows($table,$data,$where)) throw new RuntimeException('Unable to save '.$table.'.');
    }
    private function add(string $table,array $data): int
    {
        $id=$this->insertRow($table,$data); if ($id<=0) throw new RuntimeException('Unable to record '.$table.'.'); return $id;
    }
    /** Internal posting only, caller owns transaction and locks warehouse. */
    private function transfer(array $context,array $w,array $b,int $to,float $qty,float $release,int $case,string $action,string $note): array
    {
        list($brand,$branch,$user)=$this->tenant($context); $now=$this->now();
        $src=$this->location($w,(int)$b['location_id']); $dest=$to?$this->location($w,$to):[];
        $from=(int)$src['id']; $serial=(int)($b['serial_id']??0); $batch=(int)($b['batch_id']??0); $item=(int)$b['item_id'];
        if ($action==='quarantine'&&!$this->usable($src)) throw new RuntimeException('Source is not usable stock.');
        if ($from===$to||$qty<=0||($serial&&abs($qty-1)>0.00001)) throw new RuntimeException('Invalid recovery movement quantity/location.');
        $old=(float)$b['quantity_on_hand']; $res=(float)$b['reserved_quantity'];
        $left=round($old-$qty,4); $newRes=round($res-$release,4);
        if ($release<0||$release>$qty||$newRes<0||$left<$newRes||$left<0) throw new RuntimeException('Stock is insufficient or reserved by another task.');
        $cost=(float)$b['average_cost'];
        $itemRow=$this->fetchOne('SELECT id,unit_id,item_type,is_stockable,status,batch_tracking_enabled,serial_tracking_enabled FROM inventory_items WHERE id=? AND brand_id=?',[$item,$brand]);
        (new InventoryItemMasterPolicy())->assertStockOperationAllowed($itemRow,'damage_recovery');
        if ((!empty($itemRow['serial_tracking_enabled'])&&!$serial)||(!empty($itemRow['batch_tracking_enabled'])&&!$batch)) throw new RuntimeException('The stock identity is incomplete. Reconcile tracking details before recovery.');
        $this->validateBatchIdentity($brand,$item,$batch);
        if ($serial) {
            $s=$this->fetchOne('SELECT * FROM inventory_serial_numbers WHERE id=? AND brand_id=? AND item_id=? FOR UPDATE',[$serial,$brand,$item]);
            if (!$s||(int)$s['location_id']!==$from||(int)$s['warehouse_id']!==(int)$w['id']||abs($old-1)>0.00001) throw new RuntimeException('Serial identity or location has changed.');
        }
        if ($dest && $this->usable($dest)) $this->assertBatchNotExpiredForIssue($brand,$item,$batch);
        $vid=$this->add('inventory_stock_vouchers',['brand_id'=>$brand,'branch_id'=>$branch,'voucher_no'=>$this->generateStockVoucherNo('DMG'),'voucher_type'=>$to?'transfer':'adjustment','voucher_date'=>$this->today(),'source_module'=>'inventory','reference_type'=>'damage_recovery','reference_id'=>$case,'from_warehouse_id'=>$w['id'],'to_warehouse_id'=>$to?$w['id']:null,'approval_status'=>'approved','status'=>'posted','remarks'=>$action.': '.$note,'created_by_user_id'=>$user,'approved_by_user_id'=>$user,'approved_at'=>$now,'posted_by_user_id'=>$user,'posted_at'=>$now,'created_at'=>$now]);
        $common=['brand_id'=>$brand,'item_id'=>$item,'batch_id'=>$batch?:null,'serial_id'=>$serial?:null];
        $vi=$this->add('inventory_stock_voucher_items',$common+['unit_id'=>$itemRow['unit_id']??null,'voucher_id'=>$vid,'from_location_id'=>$from,'to_location_id'=>$to?:null,'quantity'=>$qty,'unit_cost'=>$cost,'total_value'=>$qty*$cost,'remarks'=>$action.': '.$note,'created_at'=>$now]);
        $this->put('inventory_stock_balances',['quantity_on_hand'=>$left,'reserved_quantity'=>$newRes,'available_quantity'=>$this->usable($src)?$left-$newRes:0,'total_value'=>$left*$cost,'last_movement_at'=>$now,'updated_at'=>$now],['id'=>$b['id']]);
        $base=$common+['branch_id'=>$branch,'warehouse_id'=>$w['id'],'voucher_id'=>$vid,'voucher_item_id'=>$vi,'movement_date'=>$now,'source_module'=>'inventory','reference_type'=>'damage_recovery','reference_id'=>$case,'unit_cost'=>$cost,'total_value'=>$qty*$cost,'remarks'=>$action.': '.$note,'created_by_user_id'=>$user,'created_at'=>$now];
        $this->add('inventory_stock_ledger',$base+['location_id'=>$from,'movement_type'=>$to?'transfer_out':'adjustment_out','quantity_in'=>0,'quantity_out'=>$qty,'balance_after'=>$left]);
        $destId=0;
        if ($to) {
            $d=$this->findStockBalanceForUpdate($brand,$branch,(int)$w['id'],$to,$item,$batch,$serial);
            if ($this->usable($dest)) $this->assertNoPendingAuditDamage((int)($d['id']??0));
            $prior=(float)($d['quantity_on_hand']??0); $dr=(float)($d['reserved_quantity']??0);
            if ($serial&&$prior>0.00001) throw new RuntimeException('Duplicate serial stock at destination.');
            $new=round($prior+$qty,4); $avg=round(($prior*(float)($d['average_cost']??0)+$qty*$cost)/$new,4);
            $values=['quantity_on_hand'=>$new,'available_quantity'=>$this->usable($dest)?$new-$dr:0,'average_cost'=>$avg,'total_value'=>$new*$avg,'last_movement_at'=>$now,'updated_at'=>$now];
            if ($d) { $destId=(int)$d['id']; $this->put('inventory_stock_balances',$values,['id'=>$destId]); }
            else $destId=$this->add('inventory_stock_balances',$common+$values+['branch_id'=>$branch,'warehouse_id'=>$w['id'],'location_id'=>$to,'reserved_quantity'=>0,'status'=>'active','created_at'=>$now]);
            $this->add('inventory_stock_ledger',$base+['location_id'=>$to,'movement_type'=>'transfer_in','quantity_in'=>$qty,'quantity_out'=>0,'balance_after'=>$new]);
        }
        if ($serial) $this->put('inventory_serial_numbers',['warehouse_id'=>$to?$w['id']:null,'location_id'=>$to?:null,'current_status'=>$to?($this->usable($dest)?'in_stock':'quarantined'):'scrapped','updated_at'=>$now],['id'=>$serial,'brand_id'=>$brand]);
        $this->add('inventory_damage_events',['brand_id'=>$brand,'branch_id'=>$branch,'damage_id'=>$case,'action'=>$action,'quantity'=>$qty,'voucher_id'=>$vid,'note'=>$note,'actor_user_id'=>$user,'created_at'=>$now]);
        return ['balance_id'=>$destId,'voucher_id'=>$vid];
    }
    /** Called ONLY by Outwards/Stock Audit model after source authorization; shares its mysqli transaction. */
    public function captureInTransaction(array $context,array $spec): int
    {
        list($brand,$branch,$user)=$this->tenant($context); $source=(string)$spec['source_type'];
        if (!in_array($source,['outwards','stock_audit'],true)) throw new RuntimeException('Unsupported damage source.');
        if (!$this->allowed($context,$source==='outwards'?'inventory.outwards.execute':'inventory.stock.approve_adjustment')) throw new RuntimeException('Damage reporting is not authorized.');
        $key=(string)$spec['capture_key']; $q=$this->quantity($spec['quantity']); $reason=$this->reason($spec['reason']);
        if (!preg_match('/^[A-Za-z0-9_-]{8,80}$/',$key)) throw new RuntimeException('Invalid capture key.');
        $w=$this->warehouse($context,(int)$spec['warehouse_id']);
        $prior=$this->fetchOne('SELECT * FROM inventory_damage_cases WHERE brand_id=? AND branch_id=? AND capture_key=? FOR UPDATE',[$brand,$branch,$key]);
        if ($prior) {
            if ($prior['source_type']!==$source||(int)$prior['source_line_id']!==(int)$spec['source_line_id']||(int)$prior['source_balance_id']!==(int)$spec['balance_id']||abs((float)$prior['quantity']-$q)>0.00001||$prior['reason']!==$reason) throw new RuntimeException('Capture key was already used for a different damage report.');
            return (int)$prior['id'];
        }
        $b=$this->balance($w,(int)$spec['balance_id']); if ($source==='outwards') $this->assertNoPendingAuditDamage((int)$b['id']); $loc=$this->location($w,(int)$b['location_id']);
        if (!$this->usable($loc)) throw new RuntimeException('Damage must originate from a normal stock location.');
        $ids=(new InventoryWarehouseSystemLocationService($this->db))->ensureRestrictedInTransaction($w,$user);
        $case=$this->add('inventory_damage_cases',['brand_id'=>$brand,'branch_id'=>$branch,'warehouse_id'=>$w['id'],'item_id'=>$b['item_id'],'source_type'=>$source,'source_id'=>$spec['source_id'],'source_line_id'=>$spec['source_line_id'],'source_balance_id'=>$b['id'],'original_location_id'=>$b['location_id'],'batch_id'=>$b['batch_id'],'serial_id'=>$b['serial_id'],'quantity'=>$q,'remaining_qty'=>$q,'status'=>'quarantine','capture_key'=>$key,'reason'=>$reason,'created_by_user_id'=>$user,'created_at'=>$this->now()]);
        $result=$this->transfer($context,$w,$b,$ids['quarantine_location_id'],$q,(float)($spec['release_reserved']??0),$case,'quarantine',$reason);
        $this->put('inventory_damage_cases',['current_balance_id'=>$result['balance_id'],'quarantine_voucher_id'=>$result['voucher_id']],['id'=>$case]);
        return $case;
    }
    /** One active recovery task per case. Unselected and failed units remain in quarantine. */
    private function taskQuantity(array $c): float
    {
        return (float)($c['active_qty'] ?? (in_array($c['status'],['repair','qc_pending','qc_review'],true)?$c['remaining_qty']:0));
    }
    private function taskSelection(array $c,array $payload): float
    {
        $q=$this->quantity($payload['recovery_qty']??$c['remaining_qty']);
        if ($q>(float)$c['remaining_qty']||(!empty($c['serial_id'])&&$q!==1.0)) throw new RuntimeException('Recovery quantity exceeds the available damaged stock.');
        return $q;
    }
    private function passedQuantity($raw,float $max,array $c): float
    {
        if (!is_numeric($raw)||!is_finite((float)$raw)) throw new RuntimeException('Enter a valid quantity.');
        $q=round((float)$raw,4);
        if ($q<0||$q>$max||(!empty($c['serial_id'])&&!in_array($q,[0.0,1.0],true))) throw new RuntimeException('Quantity exceeds the authorized recovery quantity.');
        return $q;
    }
    private function eventNote(string $note): string
    {
        return preg_match('/^.{0,500}/us',$note,$m)?$m[0]:substr($note,0,500);
    }
    private function taskEvent(array $context,int $id,string $action,float $qty,string $note): void
    {
        list($brand,$branch,$user)=$this->tenant($context);
        $this->add('inventory_damage_events',['brand_id'=>$brand,'branch_id'=>$branch,'damage_id'=>$id,'action'=>$action,'quantity'=>$qty,'note'=>$this->eventNote($note),'actor_user_id'=>$user,'created_at'=>$this->now()]);
    }
    private function taskReset(): array
    {
        return ['active_qty'=>null,'repair_pass_qty'=>null,'claimed_by_user_id'=>null,'quarantine_balance_id'=>null,'task_note'=>null];
    }
    private function assertClaim(array $c,int $user): void
    {
        if ((int)($c['claimed_by_user_id']??0)!==$user) throw new RuntimeException('Claim this recovery task before submitting your work.');
    }
    public function register(array $context): array
    {
        list($brand,$branch,$user)=$this->tenant($context);
        $manager=$this->allowed($context,'inventory.stock.approve_adjustment');
        $qc=$this->allowed($context,'inventory.qc.inspect'); $repair=$this->allowed($context,'inventory.recovery.repair');
        if (!$manager&&!$qc&&!$repair) throw new RuntimeException('Damage register access is required.');
        $cases=$this->fetchAll("SELECT c.*,i.item_name,i.item_code,w.warehouse_name,l.location_name,s.serial_no,COALESCE(o.outward_no,CONCAT(c.source_type,' #',c.source_id)) AS source_ref FROM inventory_damage_cases c JOIN inventory_items i ON i.id=c.item_id AND i.brand_id=c.brand_id JOIN inventory_warehouses w ON w.id=c.warehouse_id AND w.brand_id=c.brand_id AND w.branch_id=c.branch_id LEFT JOIN inventory_stock_balances b ON b.id=c.current_balance_id AND b.brand_id=c.brand_id AND b.branch_id=c.branch_id LEFT JOIN inventory_warehouse_locations l ON l.id=b.location_id LEFT JOIN inventory_serial_numbers s ON s.id=c.serial_id LEFT JOIN inventory_outward_issues o ON c.source_type='outwards' AND o.id=c.source_id AND o.brand_id=c.brand_id AND o.branch_id=c.branch_id WHERE c.brand_id=? AND c.branch_id=? AND c.source_type<>'inward_reject' ORDER BY c.id DESC",[$brand,$branch]);
        foreach ($cases as &$c) { $c['case_key']='owned-'.$c['id']; $c['ownership']='owned'; }
        unset($c);
        $rejects=$this->fetchAll("SELECT g.*,r.receipt_no AS source_ref,r.status AS receipt_status,r.work_state AS receipt_state,r.warehouse_id,w.warehouse_name,i.item_name,i.item_code,l.location_name,c.id AS case_id,c.status AS recovery_status,c.remaining_qty AS recovery_remaining,c.recovered_qty AS recovery_recovered,c.revision AS recovery_revision,c.qc_pass_qty,c.active_qty,c.repair_pass_qty,c.claimed_by_user_id,c.task_note FROM inventory_inward_rejected_goods g JOIN inventory_inward_receipts r ON r.id=g.receipt_id AND r.brand_id=g.brand_id AND r.branch_id=g.branch_id JOIN inventory_warehouses w ON w.id=r.warehouse_id AND w.brand_id=g.brand_id AND w.branch_id=g.branch_id JOIN inventory_items i ON i.id=g.item_id AND i.brand_id=g.brand_id LEFT JOIN inventory_warehouse_locations l ON l.id=g.holding_location_id AND l.brand_id=g.brand_id AND l.branch_id=g.branch_id LEFT JOIN inventory_damage_cases c ON c.brand_id=g.brand_id AND c.branch_id=g.branch_id AND c.capture_key=CONCAT('inward-reject-',g.id) AND c.source_type='inward_reject' WHERE g.brand_id=? AND g.branch_id=? ORDER BY g.id DESC",[$brand,$branch]);
        foreach ($rejects as $g) {
            // Inspectors only see supplier cases already handed to recovery, not unrelated receipt rejects.
            if (!$manager&&empty($g['case_id'])) continue;
            $closed=in_array($g['disposition'],['returned','disposed','recovered'],true);
            $cases[]=['id'=>$g['case_id'],'reject_id'=>$g['id'],'case_key'=>'reject-'.$g['id'],'ownership'=>'unaccepted','source_type'=>'inward_reject','source_id'=>$g['receipt_id'],'source_ref'=>$g['source_ref'],'item_name'=>$g['item_name'],'item_code'=>$g['item_code'],'warehouse_id'=>$g['warehouse_id'],'warehouse_name'=>$g['warehouse_name'],'location_name'=>$closed?'Resolved':$g['location_name'],'quantity'=>$g['quantity'],'remaining_qty'=>$g['recovery_remaining']??($closed?0:$g['quantity']),'recovered_qty'=>$g['recovery_recovered']??0,'written_off_qty'=>0,'status'=>$g['recovery_status']??($closed?$g['disposition']:($g['disposition']==='hold'?'quarantine':$g['disposition'])),'revision'=>$g['recovery_revision']??0,'qc_pass_qty'=>$g['qc_pass_qty'],'active_qty'=>$g['active_qty'],'repair_pass_qty'=>$g['repair_pass_qty'],'claimed_by_user_id'=>$g['claimed_by_user_id'],'task_note'=>$g['task_note'],'reason'=>$g['reason_note']?:$g['reason_code'],'instructions'=>$g['disposition_note'],'placed_at'=>$g['placed_at'],'created_at'=>$g['created_at'],'eligible'=>!in_array($g['reason_code'],['wrong_item','legacy_unverified'],true)&&$g['receipt_status']==='posted'&&$g['receipt_state']==='completed'&&!empty($g['placed_at'])&&in_array($g['disposition'],['hold','recovery_active'],true)];
        }
        // Scope work to unclaimed tasks, the current claimant, QC queues and the actor's own history.
        $worked=[]; $finished=[]; $submitted=[]; $closedTasks=[];
        $events=$this->fetchAll("SELECT damage_id,action,actor_user_id,id FROM inventory_damage_events WHERE brand_id=? AND branch_id=? AND action IN ('complete_repair','qc','task_closed') ORDER BY id",[$brand,$branch]);
        foreach ($events as $ev) {
            $id=(int)$ev['damage_id'];
            if ($ev['action']==='task_closed') { $closedTasks[$id]=true; if (!empty($submitted[$id])) $finished[$id]=true; unset($submitted[$id]); }
            elseif ((int)$ev['actor_user_id']===$user) { $worked[$id]=true; $submitted[$id]=true; }
        }
        $visible=[];
        foreach ($cases as $case) {
            $id=(int)($case['id']??0); $claim=(int)($case['claimed_by_user_id']??0);
            $case['active_qty']=$this->taskQuantity($case);
            $case['quarantine_qty']=in_array($case['status'],['repair','qc_pending','qc_review'],true)?round((float)$case['remaining_qty']-($case['status']==='repair'?$case['active_qty']:(float)($case['repair_pass_qty']??$case['active_qty'])),4):(float)$case['remaining_qty'];
            $case['claimed_by_me']=$claim===$user;
            $case['worked_by_me']=!empty($worked[$id]);
            $case['has_completed_task']=!empty($closedTasks[$id]);
            $case['completed_by_me']=!empty($finished[$id])||(!empty($worked[$id])&&in_array($case['status'],['recovered','written_off','returned','disposed'],true));
            $case['submitted_by_me']=!empty($submitted[$id])&&in_array($case['status'],['qc_pending','qc_review'],true);
            $eligible=$case['ownership']!=='unaccepted'||!empty($case['eligible']);
            $actionable=$eligible&&(($repair&&$case['status']==='repair'&&(!$claim||$claim===$user))||($qc&&$case['status']==='qc_pending'));
            if ($manager||$actionable||$case['claimed_by_me']||$case['worked_by_me']) $visible[]=$case;
        }
        $cases=$visible;
        usort($cases,static function($a,$b){return strcmp((string)$b['created_at'],(string)$a['created_at']);});
        return ['cases'=>$cases,'manager'=>$manager,'supplier_manager'=>$manager&&$this->allowed($context,'inventory.inwards.manage'),'qc'=>$qc,'repair'=>$repair];
    }
    public function history(array $context,string $key): array
    {
        $register=$this->register($context); list($brand,$branch)=$this->tenant($context);
        foreach ($register['cases'] as $c) if ($c['case_key']===$key) {
            $events=[];
            if (!empty($c['id'])) $events=$this->fetchAll('SELECT e.*,v.voucher_no FROM inventory_damage_events e LEFT JOIN inventory_stock_vouchers v ON v.id=e.voucher_id AND v.brand_id=e.brand_id AND v.branch_id=e.branch_id WHERE e.brand_id=? AND e.branch_id=? AND e.damage_id=? ORDER BY e.id DESC',[$brand,$branch,$c['id']]);
            if ($c['ownership']==='unaccepted') {
                $original=$this->fetchAll('SELECT action,details AS note,actor_user_id,created_at FROM inventory_inward_rejected_events WHERE brand_id=? AND branch_id=? AND rejected_goods_id=? ORDER BY id DESC',[$brand,$branch,$c['reject_id']]);
                $cost=$this->fetchOne("SELECT SUM(quantity_in) AS qty,COUNT(DISTINCT unit_cost) AS cost_count,SUM(quantity_in*unit_cost)/NULLIF(SUM(quantity_in),0) AS cost FROM inventory_stock_ledger WHERE brand_id=? AND branch_id=? AND warehouse_id=? AND item_id=(SELECT item_id FROM inventory_inward_rejected_goods WHERE id=? AND brand_id=? AND branch_id=?) AND reference_type='inventory_inward' AND reference_id=? AND movement_type='stock_in'",[$brand,$branch,$c['warehouse_id'],$c['reject_id'],$brand,$branch,$c['source_id']]);
                if ($register['supplier_manager']) $c['receipt_unit_cost']=$cost['cost']??null;
                $events=array_merge($events,$original); usort($events,static function($a,$b){return strcmp((string)$b['created_at'],(string)$a['created_at']);});
            }
            if ($register['manager'] && in_array($c['status'],['qc_pending','qc_review'],true)) {
                $bins=$this->fetchAll("SELECT * FROM inventory_warehouse_locations WHERE brand_id=? AND branch_id=? AND warehouse_id=? AND status='active' AND is_stock_holding=1 AND is_putaway_enabled=1 ORDER BY location_name,id",[$brand,$branch,$c['warehouse_id']]);
                $c['destinations']=[]; foreach ($bins as $bin) if ($this->usable($bin)) $c['destinations'][]=['id'=>$bin['id'],'name'=>$bin['location_name'],'code'=>$bin['location_code']];
            }
            return ['case'=>$c,'events'=>$events];
        }
        throw new RuntimeException('Damage case not found in your authorized scope.');
    }
    /** A posted Inwards rejection is not company stock. Hold movements are physical records only. */
    private function supplierTransition(array $context,array $payload): array
    {
        list($brand,$branch,$user)=$this->tenant($context);
        $reject=(int)($payload['reject_id']??0); $action=(string)($payload['action']??''); $note=$this->reason($payload['note']??'');
        $manager=$this->allowed($context,'inventory.stock.approve_adjustment');
        if (in_array($action,['start_repair','send_qc','complete_repair','release'],true)&&empty($payload['placement_confirmed'])) throw new RuntimeException('Confirm physical placement before saving.');
        if (in_array($action,['claim','release_claim','complete_repair'],true)) { if (!$manager&&!$this->allowed($context,'inventory.recovery.repair')) throw new RuntimeException('Repair permission is required.'); }
        elseif ($action==='qc') { if (!$manager&&!$this->allowed($context,'inventory.qc.inspect')) throw new RuntimeException('QC permission is required.'); }
        else { $this->manager($context); if (!$this->allowed($context,'inventory.inwards.manage')) throw new RuntimeException('Inwards manager permission is also required for supplier goods.'); }
        $pre=$this->fetchOne('SELECT receipt_id FROM inventory_inward_rejected_goods WHERE id=? AND brand_id=? AND branch_id=?',[$reject,$brand,$branch]);
        if (!$pre) throw new RuntimeException('Rejected goods not found in this branch.');
        $lock='inventory-inwards-'.(int)$pre['receipt_id'];
        if ((int)($this->fetchOne('SELECT GET_LOCK(?,8) AS acquired',[$lock])['acquired']??0)!==1) throw new RuntimeException('Receipt is being updated. Retry.');
        try {
            $this->beginTransaction();
            try {
                $r=$this->fetchOne('SELECT * FROM inventory_inward_receipts WHERE id=? AND brand_id=? AND branch_id=? FOR UPDATE',[$pre['receipt_id'],$brand,$branch]);
                $g=$this->fetchOne('SELECT * FROM inventory_inward_rejected_goods WHERE id=? AND receipt_id=? AND brand_id=? AND branch_id=? FOR UPDATE',[$reject,$pre['receipt_id'],$brand,$branch]);
                if (!$r||!$g||$r['status']!=='posted'||$r['work_state']!=='completed'||empty($g['placed_at'])) throw new RuntimeException('Complete the original receipt and confirm physical placement first.');
                $w=$this->warehouse($context,(int)$r['warehouse_id']);
                $line=$this->fetchOne('SELECT * FROM inventory_inward_receipt_lines WHERE id=? AND receipt_id=? AND brand_id=? AND branch_id=? FOR UPDATE',[$g['line_id'],$r['id'],$brand,$branch]);
                if (!$line||(int)$line['item_id']!==(int)$g['item_id']||(float)$g['quantity']>(float)$line['rejected_qty']||(float)$line['accepted_qty']+(float)$line['rejected_qty']>(float)$line['received_qty']+0.00001) throw new RuntimeException('Rejected receipt quantity or identity has changed.');
                $documented=$this->fetchOne('SELECT SUM(quantity) AS qty FROM inventory_inward_rejected_goods WHERE brand_id=? AND branch_id=? AND receipt_id=? AND line_id=?',[$brand,$branch,$r['id'],$g['line_id']]);
                if ((float)($documented['qty']??0)>(float)$line['rejected_qty']+0.00001) throw new RuntimeException('Documented rejected quantities exceed the original receipt.');
                if (in_array($g['reason_code'],['wrong_item','legacy_unverified'],true)) throw new RuntimeException('Resolve incorrect or unverified item identity in Inwards before recovery.');
                $key='inward-reject-'.$reject;
                $c=$this->fetchOne('SELECT * FROM inventory_damage_cases WHERE brand_id=? AND branch_id=? AND capture_key=? FOR UPDATE',[$brand,$branch,$key]);
                $now=$this->now(); $ids=(new InventoryWarehouseSystemLocationService($this->db))->ensureRestrictedInTransaction($w,$user);
                $holding=$this->location($w,(int)$g['holding_location_id']);
                if (!isset($payload['revision'])||!is_numeric($payload['revision'])||(int)$payload['revision']!==(int)($c['revision']??0)) throw new RuntimeException('Record has changed. Refresh before retrying.');
                if (!$c) {
                    if (!$manager||!$this->allowed($context,'inventory.inwards.manage')||$g['disposition']!=='hold'||!in_array($action,['start_repair','send_qc'],true)||(!empty($holding['is_pickable'])||(empty($holding['is_quarantine'])&&empty($holding['is_qc_hold'])))) throw new RuntimeException('Only placed, approved hold records can enter recovery.');
                    $id=$this->add('inventory_damage_cases',['brand_id'=>$brand,'branch_id'=>$branch,'warehouse_id'=>$w['id'],'item_id'=>$g['item_id'],'source_type'=>'inward_reject','source_id'=>$r['id'],'source_line_id'=>$g['line_id'],'source_balance_id'=>0,'original_location_id'=>(int)($line['location_id']??0),'quantity'=>$g['quantity'],'remaining_qty'=>$g['quantity'],'status'=>'quarantine','capture_key'=>$key,'reason'=>$g['reason_note']?:$g['reason_code'],'created_by_user_id'=>$user,'created_at'=>$now]);
                    $c=['id'=>$id,'status'=>'quarantine','remaining_qty'=>$g['quantity'],'recovered_qty'=>0,'revision'=>0];
                    $this->put('inventory_inward_rejected_goods',['disposition'=>'recovery_active','updated_at'=>$now],['id'=>$reject,'brand_id'=>$brand,'branch_id'=>$branch]);
                    $this->add('inventory_damage_events',['brand_id'=>$brand,'branch_id'=>$branch,'damage_id'=>$id,'action'=>'supplier_hold','quantity'=>$g['quantity'],'note'=>'Original physical hold: '.$holding['location_name'],'actor_user_id'=>$user,'created_at'=>$now]);
                } elseif ($g['disposition']!=='recovery_active'||$c['source_type']!=='inward_reject'||(int)$c['source_id']!==(int)$r['id']||(int)$c['item_id']!==(int)$g['item_id']) throw new RuntimeException('Supplier recovery is closed or source changed.');
                $id=(int)$c['id']; $total=(float)$c['remaining_qty']; $state=$c['status']; $qty=$state==='quarantine'?$total:$this->taskQuantity($c); $eventQty=$qty; $voucher=null; $patch=[]; $to=0;
                if ($qty<=0||$qty>$total) throw new RuntimeException('Recovery is closed or quantity is inconsistent.');
                if ($c['revision']>0) {
                    $expected=$state==='repair'?$ids['repair_location_id']:($state==='quarantine'||($state==='qc_review'&&isset($c['repair_pass_qty'])&&(float)$c['repair_pass_qty']===0.0)?$ids['quarantine_location_id']:$ids['qc_location_id']);
                    if ((int)$holding['id']!==$expected) throw new RuntimeException('Physical hold location has changed.');
                }
                if ($action==='start_repair'&&$state==='quarantine') { $eventQty=$this->taskSelection($c,$payload); if ($total>$eventQty) $this->taskEvent($context,$id,'quarantine_hold',$total-$eventQty,'Unselected units confirmed in default quarantine.'); $to=$ids['repair_location_id']; $patch=$this->taskReset(); $patch=array_replace($patch,['status'=>'repair','active_qty'=>$eventQty,'task_note'=>$note,'qc_pass_qty'=>null]); }
                elseif ($action==='send_qc'&&$state==='quarantine') { $eventQty=$this->taskSelection($c,$payload); if ($total>$eventQty) $this->taskEvent($context,$id,'quarantine_hold',$total-$eventQty,'Unselected units confirmed in default quarantine.'); $to=$ids['qc_location_id']; $patch=array_replace($this->taskReset(),['status'=>'qc_pending','active_qty'=>$eventQty,'task_note'=>$note,'repair_pass_qty'=>$eventQty]); }
                elseif ($action==='claim'&&$state==='repair') { if (!empty($c['claimed_by_user_id'])) throw new RuntimeException('This recovery task is already claimed.'); $patch=['claimed_by_user_id'=>$user]; }
                elseif ($action==='release_claim'&&$state==='repair') { if (empty($c['claimed_by_user_id'])||(!$manager&&(int)$c['claimed_by_user_id']!==$user)) throw new RuntimeException('Only the claimant or manager can release this task.'); $patch=['claimed_by_user_id'=>null]; }
                elseif ($action==='complete_repair'&&$state==='repair') {
                    $this->assertClaim($c,$user); $repaired=$this->passedQuantity($payload['repaired_qty']??null,$qty,$c);
                    $to=$repaired>0?$ids['qc_location_id']:$ids['quarantine_location_id'];
                    $patch=['status'=>$repaired>0?'qc_pending':'qc_review','repair_pass_qty'=>$repaired,'qc_pass_qty'=>$repaired>0?null:0];
                    if ($qty>$repaired) $this->taskEvent($context,$id,'repair_failed',$qty-$repaired,'Returned to physical quarantine. '.$note);
                }
                elseif ($action==='qc'&&$state==='qc_pending') {
                    $raw=$payload['passed_qty']??null; if (!is_numeric($raw)||!is_finite((float)$raw)) throw new RuntimeException('Enter passed quantity.');
                    $passed=$this->passedQuantity($raw,(float)($c['repair_pass_qty']??$qty),$c);
                    $patch=['status'=>'qc_review','qc_pass_qty'=>$passed]; $eventQty=$passed;
                } elseif ($action==='release'&&in_array($state,['qc_pending','qc_review'],true)) {
                    $qcQty=(float)($c['repair_pass_qty']??$qty); $passed=$state==='qc_pending'?$this->passedQuantity($payload['passed_qty']??null,$qcQty,$c):$this->passedQuantity($c['qc_pass_qty'],$qcQty,$c); $failed=round($total-$passed,4); if ($state==='qc_pending') $this->taskEvent($context,$id,'qc',$passed,$note); if ($failed<0) throw new RuntimeException('Invalid QC result.');
                    if ($passed>0) {
                        if (empty($payload['acceptance_confirmed'])) throw new RuntimeException('Confirm formal acceptance and authority to add supplier goods into company stock.');
                        $item=$this->fetchOne('SELECT id,unit_id,item_type,is_stockable,status,standard_cost,batch_tracking_enabled,serial_tracking_enabled FROM inventory_items WHERE id=? AND brand_id=? FOR UPDATE',[$g['item_id'],$brand]);
                        (new InventoryItemMasterPolicy())->assertStockOperationAllowed($item,'stock_in');
                        if (!empty($item['batch_tracking_enabled'])||!empty($item['serial_tracking_enabled'])) throw new RuntimeException('Tracked supplier recovery needs a linked batch/serial receiving workflow. No stock posted.');
                        if ($this->fetchOne("SELECT id FROM inventory_identifiers WHERE brand_id=? AND entity_type='item' AND entity_id=? AND status='active' AND identifier_kind IN ('barcode','qr') LIMIT 1",[$brand,$g['item_id']])) throw new RuntimeException('Supplier recovery for coded items needs identifier verification. No stock posted.');
                        $dest=$this->location($w,(int)($payload['destination_id']??$line['location_id'])); if (!$this->usable($dest)||empty($dest['is_putaway_enabled'])) throw new RuntimeException('Choose an active usable putaway bin.');
                        $cost=$this->fetchOne("SELECT SUM(quantity_in) AS qty,COUNT(DISTINCT unit_cost) AS cost_count,SUM(quantity_in*unit_cost)/NULLIF(SUM(quantity_in),0) AS cost FROM inventory_stock_ledger WHERE brand_id=? AND branch_id=? AND warehouse_id=? AND item_id=? AND reference_type='inventory_inward' AND reference_id=? AND movement_type='stock_in'",[$brand,$branch,$w['id'],$g['item_id'],$r['id']]);
                        if ((float)($cost['qty']??0)<=0||!isset($cost['cost'])||(float)$cost['cost']<0||(int)($cost['cost_count']??0)!==1) throw new RuntimeException('Original accepted stock cost is unavailable. Formal cost review is required before acceptance.');
                        if ((float)$cost['cost']===0.0&&(float)$item['standard_cost']>0) throw new RuntimeException('Original receipt has zero cost but the current item cost differs. Resolve the cost basis before acceptance.');
                        $result=$this->postStockMovement($context,['item_id'=>(int)$g['item_id'],'warehouse_id'=>(int)$w['id'],'location_id'=>(int)$dest['id'],'quantity'=>$passed,'unit_cost'=>(float)$cost['cost'],'reference_type'=>'damage_recovery','reference_id'=>$id,'remarks'=>'Supplementary acceptance of '.$r['receipt_no'].' reject #'.$reject.': '.$note],'stock_in',false);
                        $voucher=(int)($result['voucher_id']??0); if (!$voucher||abs((float)$result['quantity']-$passed)>0.00001) throw new RuntimeException('Supplementary acceptance did not post the expected stock quantity.');
                    }
                    $to=$failed>0?$ids['quarantine_location_id']:0;
                    $patch=array_replace($this->taskReset(),['status'=>$failed>0?'quarantine':'recovered','remaining_qty'=>$failed,'recovered_qty'=>round((float)$c['recovered_qty']+$passed,4),'qc_pass_qty'=>null]); $eventQty=$passed;
                    $this->taskEvent($context,$id,'task_closed',$qty,'Recovery task reviewed; accepted '.$passed.'. '.$note);
                    if (!$failed) $this->put('inventory_inward_rejected_goods',['disposition'=>'recovered','resolution_note'=>$note,'resolved_by_user_id'=>$user,'resolved_at'=>$now,'updated_at'=>$now],['id'=>$reject,'brand_id'=>$brand,'branch_id'=>$branch]);
                    if ($qcQty>$passed) $this->add('inventory_damage_events',['brand_id'=>$brand,'branch_id'=>$branch,'damage_id'=>$id,'action'=>'qc_failed','quantity'=>$qcQty-$passed,'note'=>$this->eventNote('Returned to physical quarantine; not owned stock. '.$note),'actor_user_id'=>$user,'created_at'=>$now]);
                } else throw new RuntimeException('Action is not valid for this supplier recovery stage.');
                if ($to) $this->put('inventory_inward_rejected_goods',['holding_location_id'=>$to,'updated_at'=>$now],['id'=>$reject,'brand_id'=>$brand,'branch_id'=>$branch]);
                $this->add('inventory_damage_events',['brand_id'=>$brand,'branch_id'=>$branch,'damage_id'=>$id,'action'=>$action==='release'?'supplier_acceptance':$action,'quantity'=>$eventQty,'voucher_id'=>$voucher,'note'=>$note,'actor_user_id'=>$user,'created_at'=>$now]);
                $this->put('inventory_damage_cases',$patch+['revision'=>(int)$c['revision']+1,'updated_at'=>$now],['id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch]);
                $this->commit();
            } catch (\Throwable $e) { $this->rollback(); throw $e; }
        } finally { $this->fetchOne('SELECT RELEASE_LOCK(?) AS released',[$lock]); }
        return $this->register($context);
    }
    public function transition(array $context,array $payload): array
    {
        if (!empty($payload['reject_id'])) return $this->supplierTransition($context,$payload);
        list($brand,$branch,$user)=$this->tenant($context); $id=(int)($payload['damage_id']??0); $action=(string)($payload['action']??''); $note=$this->reason($payload['note']??'');
        if (in_array($action,['start_repair','send_qc','complete_repair','release'],true)&&empty($payload['placement_confirmed'])) throw new RuntimeException('Confirm physical placement before saving.');
        if (in_array($action,['claim','release_claim','complete_repair'],true)) { if (!$this->allowed($context,'inventory.recovery.repair')&&!$this->allowed($context,'inventory.stock.approve_adjustment')) throw new RuntimeException('Repair permission is required.'); }
        elseif ($action==='qc') { if (!$this->allowed($context,'inventory.qc.inspect')&&!$this->allowed($context,'inventory.stock.approve_adjustment')) throw new RuntimeException('QC permission is required.'); }
        else $this->manager($context);
        $this->beginTransaction();
        try {
            $pre=$this->fetchOne('SELECT warehouse_id FROM inventory_damage_cases WHERE id=? AND brand_id=? AND branch_id=? AND source_type<>\'inward_reject\'',[$id,$brand,$branch]); if (!$pre) throw new RuntimeException('Damage record not found.');
            $w=$this->warehouse($context,(int)$pre['warehouse_id']);
            $c=$this->fetchOne('SELECT * FROM inventory_damage_cases WHERE id=? AND brand_id=? AND branch_id=? FOR UPDATE',[$id,$brand,$branch]);
            if (!$c) throw new RuntimeException('Damage record not found.');
            $state=$c['status']; $total=(float)$c['remaining_qty']; $qty=$state==='quarantine'?$total:$this->taskQuantity($c); $now=$this->now();
            if (!isset($payload['revision'])||!is_numeric($payload['revision'])||(int)$payload['revision']!==(int)$c['revision']) throw new RuntimeException('This recovery record has changed. Refresh before retrying.');
            if ($qty<=0||$qty>$total) throw new RuntimeException('This damage record is closed or quantity is inconsistent.');
            $ids=(new InventoryWarehouseSystemLocationService($this->db))->ensureRestrictedInTransaction($w,$user);
            $b=$this->balance($w,(int)$c['current_balance_id']);
            if ((int)$b['item_id']!==(int)$c['item_id']||(int)$b['batch_id']!==(int)$c['batch_id']||(int)$b['serial_id']!==(int)$c['serial_id']) throw new RuntimeException('Damage stock identity changed.');
            $sourceExpected=$state==='quarantine'||($state==='qc_review'&&isset($c['repair_pass_qty'])&&(float)$c['repair_pass_qty']===0.0)?$ids['quarantine_location_id']:($state==='repair'?$ids['repair_location_id']:$ids['qc_location_id']);
            if ((int)$b['location_id']!==$sourceExpected) throw new RuntimeException('Damage stock location changed. Review before posting.');
            $patch=[]; $to=0; $move=$qty;
            if (in_array($action,['start_repair','send_qc'],true)&&$state==='quarantine') {
                $move=$this->taskSelection($c,$payload); $to=$action==='start_repair'?$ids['repair_location_id']:$ids['qc_location_id'];
                $patch=array_replace($this->taskReset(),['status'=>$action==='start_repair'?'repair':'qc_pending','qc_pass_qty'=>null,'active_qty'=>$move,'task_note'=>$note,'repair_pass_qty'=>$action==='send_qc'?$move:null,'quarantine_balance_id'=>$move<$total?(int)$b['id']:null]);
            } elseif ($action==='claim'&&$state==='repair') {
                if (!empty($c['claimed_by_user_id'])) throw new RuntimeException('This recovery task is already claimed.');
                $patch=['claimed_by_user_id'=>$user]; $move=0; $this->taskEvent($context,$id,'claim',$qty,$note);
            } elseif ($action==='release_claim'&&$state==='repair') {
                if (empty($c['claimed_by_user_id'])||(!$this->allowed($context,'inventory.stock.approve_adjustment')&&(int)$c['claimed_by_user_id']!==$user)) throw new RuntimeException('Only the claimant or manager can release this task.');
                $patch=['claimed_by_user_id'=>null]; $move=0; $this->taskEvent($context,$id,'release_claim',$qty,$note);
            } elseif ($action==='complete_repair'&&$state==='repair') {
                $this->assertClaim($c,$user); $repaired=$this->passedQuantity($payload['repaired_qty']??null,$qty,$c);
                $failed=round($qty-$repaired,4); $hold=(int)($c['quarantine_balance_id']??0);
                if ($failed>0) { $r=$this->transfer($context,$w,$b,$ids['quarantine_location_id'],$failed,0,$id,'repair_failed',$note); $hold=$r['balance_id']; }
                $current=$hold;
                if ($repaired>0) { $b=$this->balance($w,(int)$c['current_balance_id']); $r=$this->transfer($context,$w,$b,$ids['qc_location_id'],$repaired,0,$id,'repair_to_qc',$note); $current=$r['balance_id']; }
                $patch=['status'=>$repaired>0?'qc_pending':'qc_review','repair_pass_qty'=>$repaired,'qc_pass_qty'=>$repaired>0?null:0,'current_balance_id'=>$current,'quarantine_balance_id'=>$hold?:null];
                $this->taskEvent($context,$id,'complete_repair',$qty,$note); $move=0;
            } elseif ($action==='qc'&&$state==='qc_pending') {
                $passed=$this->passedQuantity($payload['passed_qty']??null,(float)($c['repair_pass_qty']??$qty),$c);
                $patch=['status'=>'qc_review','qc_pass_qty'=>$passed];
                $this->taskEvent($context,$id,'qc',$passed,$note); $move=0;
            } elseif ($action==='release'&&in_array($state,['qc_pending','qc_review'],true)) {
                $qcQty=(float)($c['repair_pass_qty']??$qty); $passed=$state==='qc_pending'?$this->passedQuantity($payload['passed_qty']??null,$qcQty,$c):$this->passedQuantity($c['qc_pass_qty'],$qcQty,$c);
                if ($state==='qc_pending') $this->taskEvent($context,$id,'qc',$passed,$note);
                $qcFailed=round($qcQty-$passed,4); $remaining=round($total-$passed,4); $remainingBalance=(int)($c['quarantine_balance_id']??0);
                if ($passed>0) {
                    $dest=$this->location($w,(int)($payload['destination_id']??$c['original_location_id']));
                    if (!$this->usable($dest)||empty($dest['is_putaway_enabled'])) throw new RuntimeException('Choose an active usable putaway bin.');
                    $this->transfer($context,$w,$b,(int)$dest['id'],$passed,0,$id,'recovered',$note);
                }
                if ($qcFailed>0) { $b=$this->balance($w,(int)$c['current_balance_id']); $r=$this->transfer($context,$w,$b,$ids['quarantine_location_id'],$qcFailed,0,$id,'qc_failed',$note); $remainingBalance=$r['balance_id']; }
                if ($remaining>0&&!$remainingBalance) throw new RuntimeException('Remaining quarantine stock location is missing.');
                $patch=array_replace($this->taskReset(),['status'=>$remaining>0?'quarantine':'recovered','remaining_qty'=>$remaining,'recovered_qty'=>round((float)$c['recovered_qty']+$passed,4),'current_balance_id'=>$remainingBalance?:null,'qc_pass_qty'=>null]); $move=0;
                $this->taskEvent($context,$id,'task_closed',$qty,'Recovery task reviewed; accepted '.$passed.'. '.$note);
            } elseif ($action==='writeoff'&&$state==='quarantine') {
                if (empty($payload['disposal_confirmed'])) throw new RuntimeException('Confirm authorized physical disposal before posting write-off.');
                $patch=['status'=>'written_off','remaining_qty'=>0,'written_off_qty'=>round((float)$c['written_off_qty']+$qty,4),'current_balance_id'=>null];
            } else throw new RuntimeException('Action is not valid for the current recovery status. Refresh the register.');
            if ($move>0) { $r=$this->transfer($context,$w,$b,$to,$move,0,$id,$action,$note); if ($to) $patch['current_balance_id']=$r['balance_id']; }
            $this->put('inventory_damage_cases',$patch+['updated_at'=>$now,'revision'=>(int)$c['revision']+1],['id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch]);
            $this->commit();
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
        return $this->register($context);
    }
}
