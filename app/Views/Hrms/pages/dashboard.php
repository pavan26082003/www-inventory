<?php
/** Unified dashboard. Authorization and totals come from HRMSDashboardModel. */
$d = is_array($dashboard_data ?? null) ? $dashboard_data : [];
$e = static function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$money = static function ($v) {
    if (!is_numeric($v)) return '—';
    $n = (float)$v;
    $parts = explode('.', number_format(abs($n), 2, '.', ''));
    $digits = $parts[0];
    if (strlen($digits) > 3) {
        $tail = substr($digits, -3);
        $head = substr($digits, 0, -3);
        $head = preg_replace('/\B(?=(\d{2})+$)/', ',', $head);
        $digits = $head . ',' . $tail;
    }
    return ($n < 0 ? '−' : '') . '₹' . $digits . '.' . $parts[1];
};
$monthLabel = static function ($v) {
    $v=(string)$v;
    if (preg_match('/^\d{4}-\d{2}(?:-\d{2})?$/D',$v)) {
        $dt=\DateTimeImmutable::createFromFormat('!Y-m-d',substr($v,0,7).'-01');
        if ($dt && $dt->format('Y-m')===substr($v,0,7)) return $dt->format('M Y');
    }
    return $v!==''?$v:'—';
};
$label = static function ($v) { return ucwords(str_replace('_', ' ', (string) $v)); };
$fmt = static function ($v) {
    if ($v === null || $v === '') return '—';
    $m = max(0, (int) $v);
    return intdiv($m, 60) . 'h ' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) . 'm';
};
$role = (string) ($d['audience'] ?? 'employee');
$personal = $role === 'employee';
$period = (string) ($d['period'] ?? 'today');
$scopes = ['admin' => 'Company', 'hr' => 'HR operations', 'hod' => 'Department', 'manager' => 'Direct reports', 'employee' => 'Personal'];
$actions = [];
foreach ($d['quick_actions'] ?? [] as $a) $actions[$a['route']] = $a;
// Charts use only authorized aggregates supplied by the model. No synthetic series.
$donut = static function (array $items, string $center = 'Recorded') use ($e) {
    $items=array_values(array_filter($items,static function($i){return (int)($i['value']??0)>0;}));
    $total=array_sum(array_column($items,'value'));
    if ($total<=0) { echo '<p class="ud-empty">No recorded distribution available.</p>'; return; }
    $offset=0; $circ=2*M_PI*43;
    echo '<div class="ud-donut-layout"><svg class="ud-donut" viewBox="0 0 120 120" role="img" aria-label="'.$e($center.': '.$total).'"><circle cx="60" cy="60" r="43" class="ud-ring-base" fill="none" stroke-width="13"/>';
    foreach ($items as $item) {
        $len=$circ*(int)$item['value']/$total;
        echo '<circle cx="60" cy="60" r="43" class="ud-ring is-'.$e($item['tone']??'purple').'" fill="none" stroke-width="13" stroke-dasharray="'.$e($len).' '.$e($circ).'" stroke-dashoffset="'.$e(-$offset).'" transform="rotate(-90 60 60)"><title>'.$e($item['label'].': '.$item['value']).'</title></circle>';
        $offset+=$len;
    }
    echo '<text x="60" y="58" class="ud-ring-number" text-anchor="middle">'.$e($total).'</text><text x="60" y="73" class="ud-ring-label" text-anchor="middle">'.$e($center).'</text></svg><div class="ud-legend ud-donut-legend">';
    foreach ($items as $item) echo '<div><i class="is-'.$e($item['tone']??'purple').'"></i><span>'.$e($item['label']).'</span><b>'.$e($item['value']).'</b></div>';
    echo '</div></div>';
};
$chart = static function (array $items, bool $stacked = false) use ($e) {
    if (!$items) { echo '<p class="ud-empty">No recorded distribution available.</p>'; return; }
    if ($stacked) {
        echo '<div class="ud-segments" aria-hidden="true">';
        foreach ($items as $item) if ((int)$item['value']>0) echo '<i class="is-' . $e($item['tone'] ?? 'purple') . '" style="flex-grow:' . $e((int)$item['value']) . '"></i>';
        echo '</div><div class="ud-legend">';
        foreach ($items as $item) echo '<div><i class="is-' . $e($item['tone'] ?? 'purple') . '"></i><span>' . $e($item['label']) . '</span><b>' . $e($item['value']) . '</b><small>' . $e($item['percent']) . '%</small></div>';
        echo '</div>'; return;
    }
    $max=max(1,max(array_map(static function($i){return (int)($i['value']??0);},$items)));
    echo '<div class="ud-dist">';
    foreach ($items as $item) {
        echo '<div class="ud-dist-row"><span>' . $e($item['label']) . '</span><b>' . $e($item['value']) . '</b></div>';
        echo '<div class="ud-dist-track"><i class="is-' . $e($item['tone'] ?? 'purple') . '" style="width:' . $e(max(0,min(100,100*(int)$item['value']/$max))) . '%"></i></div>';
    }
    echo '</div>';
};
$trend = static function (array $rows) use ($e) {
    $points=[];
    foreach ($rows as $row) {
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d',(string)($row['date']??''),new \DateTimeZone('UTC'));
        if (!$date || !isset($row['value']) || !is_numeric($row['value'])) continue;
        $points[]=['day'=>(int)($date->getTimestamp()/86400),'label'=>$date->format('d M'),'value'=>max(0,min(100,(float)$row['value'])),'marked'=>$row['marked']??null];
    }
    if (!$points) { echo '<p class="ud-empty">No recorded attendance trend for this period.</p>'; return; }
    usort($points,static function($a,$b){return $a['day']<=>$b['day'];});
    $first=$points[0]['day']; $last=$points[count($points)-1]['day']; $span=max(1,$last-$first);
    echo '<div class="ud-trend"><svg viewBox="0 0 420 176" role="img" aria-label="Recorded attendance score by date, from zero to one hundred percent">';
    foreach ([0,25,50,75,100] as $n) { $y=140-$n*1.2; echo '<line x1="37" x2="410" y1="'.$y.'" y2="'.$y.'" class="ud-gridline"/><text x="30" y="'.($y+3).'" text-anchor="end" class="ud-axis">'.$n.'%</text>'; }
    $prev=null;
    foreach ($points as $i=>$pt) {
        $x=count($points)===1?223:42+($pt['day']-$first)/$span*360; $y=140-$pt['value']*1.2;
        if ($prev && $pt['day']===$prev[2]+1) echo '<line x1="'.$prev[0].'" y1="'.$prev[1].'" x2="'.$x.'" y2="'.$y.'" class="ud-trend-line"/>';
        echo '<circle cx="'.$x.'" cy="'.$y.'" r="3.5" class="ud-trend-point"><title>'.$e($pt['label'].': '.$pt['value'].'%'.($pt['marked']!==null?' · '.$pt['marked'].' recorded rows':'')).'</title></circle>';
        if ($i===0 || $i===count($points)-1 || ($i%max(1,(int)ceil(count($points)/4))===0 && $i<count($points)-1 && $last-$pt['day']>=max(1,$span/7))) echo '<text x="'.$x.'" y="160" text-anchor="'.($i===0&&count($points)>1?'start':($i===count($points)-1&&count($points)>1?'end':'middle')).'" class="ud-axis">'.$e($pt['label']).'</text>';
        $prev=[$x,$y,$pt['day']];
    }
    echo '</svg><details class="ud-chart-values"><summary>Recorded values</summary><div class="ud-values">';
    foreach ($points as $pt) echo '<span>'.$e($pt['label']).' <b>'.$e($pt['value']).'%</b></span>';
    echo '</div></details></div>';
};
$stats = static function (array $items) use ($e) {
    echo '<div class="ud-stats">';
    foreach ($items as $item) {
        if ($item[1] === null || $item[1] === '') continue;
        echo '<div class="ud-stat"><span>' . $e($item[0]) . '</span><strong class="' . $e($item[2] ?? '') . '">' . $e($item[1]) . '</strong></div>';
    }
    echo '</div>';
};
$table = static function (array $headers, array $rows) use ($e) {
    if (!$rows) return;
    echo '<table class="ud-table"><thead><tr>';
    foreach ($headers as $h) echo '<th scope="col">' . $e($h) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $i=>$v) echo '<td data-label="' . $e($headers[$i] ?? '') . '">' . $e($v) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
};
$waiting = static function ($created) {
    $t = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', substr((string) $created, 0, 19), new \DateTimeZone('Asia/Kolkata'));
    if (!$t) return '';
    $mins = max(0, (int) floor(((new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->getTimestamp() - $t->getTimestamp()) / 60));
    if ($mins < 60) return $mins . 'm waiting';
    if ($mins < 1440) return intdiv($mins, 60) . 'h waiting';
    return intdiv($mins, 1440) . 'd waiting';
};
$sections = [];
$put = static function ($key, $title, $note, $icon, $html, $wide = false, $compact = false) use (&$sections, $e) {
    if (trim($html) === '') return;
    $sections[$key] = '<article data-ud-section="'.$e($key).'" class="ud-card' . ($wide ? ' ud-wide' : '') . ($compact ? ' ud-compact' : '') . '"><header class="ud-card-head"><span class="ud-icon"><i data-lucide="' . $e($icon) . '"></i></span><div><h2>' . $e($title) . '</h2>' . ($note !== '' ? '<p>' . $e($note) . '</p>' : '') . '</div></header><div class="ud-card-body">' . $html . '</div></article>';
};

ob_start();
$mine = $d['attendance']['my_today'] ?? null;
if ($personal) {
    if (!$mine) echo '<p class="ud-empty">No processed attendance record for today. Missing rows are not treated as absence.</p>';
    else {
        $required = (int) ($mine['required_minutes'] ?? 0);
        $done = (int) ($mine['work_minutes'] ?? 0);
        $open = (string) ($mine['session_open'] ?? '') === 'true' || (!empty($mine['check_in_at']) && empty($mine['check_out_at']));
        echo '<div class="ud-feature"><div><small>Completed working time</small><b>' . $e($fmt($done)) . '</b></div><span class="ud-chip">' . $e($label($mine['status'] ?? 'pending')) . '</span></div>';
        $stats([['First in', !empty($mine['check_in_at']) ? date('h:i A', strtotime($mine['check_in_at'])) : '—'], ['Last out', !empty($mine['check_out_at']) ? date('h:i A', strtotime($mine['check_out_at'])) : '—'], ['Break', $fmt($mine['break_minutes'] ?? 0)], ['Full-day requirement', $required > 0 ? $fmt($required) : 'Not on this record']]);
        if ($open) echo '<p class="ud-empty">This session is still open. Elapsed time is not shown because the attendance record has not finalized completed hours.</p>';
        elseif ($required > $done) echo '<p class="ud-muted">Remaining against the recorded requirement: ' . $e($fmt($required - $done)) . '.</p>';
    }
    echo '<div class="hrms-sa-slot" data-hrms-sa-slot>';
    echo '<p class="ud-muted" data-hrms-sa-status>Checking self-attendance eligibility…</p>';
    echo '<div class="er-attendance" data-er-self-attendance hidden>';
    echo '<div><div class="er-attendance-title">Today\'s self attendance</div>';
    echo '<div class="er-attendance-copy" data-er-attendance-message>Checking eligibility…</div>';
    echo '<div class="er-attendance-meta"><span class="er-chip" data-er-attendance-mode>Checking</span><span class="er-chip" data-er-attendance-proof>Checking</span><span class="er-chip" data-er-attendance-status>Processed record above</span><span class="er-chip" data-er-attendance-review>Review</span></div>';
    echo '<div class="er-attendance-times"><div class="er-attendance-time"><span>Self check in</span><strong data-er-attendance-in>Not recorded</strong></div><div class="er-attendance-time"><span>Self check out</span><strong data-er-attendance-out>Not recorded</strong></div></div><p class="ud-muted" data-er-attendance-session-summary hidden></p>';
    echo '</div><button type="button" class="er-btn is-primary" data-er-attendance-open disabled hidden><span>Checking…</span></button></div></div>';
}
$personalHtml = ob_get_clean();
if ($personal) $put('personal', "Today's attendance", 'Personal · processed attendance', 'calendar-check', $personalHtml, true);

ob_start();
$att = $d['attendance']['today_counts'] ?? null;
if ($att) {
    $recorded = (int)($att['total_marked'] ?? 0);
    if ($recorded === 0 && empty($d['charts']['attendance'])) {
        echo '<p class="ud-empty">No processed attendance distribution for today. Missing records are not treated as absence.</p>';
        $stats([['Checked in now',$att['checked_in']??null],['Active without row today',$att['not_recorded']??null],['Late arrivals',$att['late_count']??null]]);
    } else {
    $stats([
        ['Full day', (int) $att['full_day_count'], 'ud-green'],
        ['Half day', (int) $att['half_day_count'], 'ud-amber'],
        ['Absent', (int) $att['absent_count'], 'ud-red'],
        ['On leave', (int) $att['leave_count']],
        ['Week off', (int) ($att['week_off_count'] ?? 0)],
        ['Holiday', (int) ($att['holiday_count'] ?? 0)],
        ['Missed punch', (int) ($att['missed_count'] ?? 0), 'ud-amber'],
        ['Pending status', (int) ($att['pending_count'] ?? 0), 'ud-amber'],
        ['Checked in now', (int) ($att['checked_in'] ?? 0)],
        ['Active without row today', $att['not_recorded'] ?? null, 'ud-amber'],
        ['Avg. completed time', $fmt($att['avg_work_minutes'] ?? null)],
        ['Recorded break', $fmt($att['break_minutes'] ?? 0)],
        ['Late arrivals', (int) ($att['late_count'] ?? 0), 'ud-amber'],
    ]);
    echo '<div class="ud-subhead">Today’s recorded status mix · ' . $e($d['today_label'] ?? '') . '</div>';
    $donut($d['charts']['attendance'] ?? [], 'Recorded');
    }
    if (!empty($d['corrections']['total'])) echo '<p class="ud-muted">' . $e((int) $d['corrections']['total']) . ' attendance corrections are awaiting approval.</p>';
    if (empty($d['charts']['trend'])) echo '<p class="ud-muted">No recorded trend · '.$e($d['attendance']['trend_label']??'selected period').'.</p>';
    if ($period !== 'today' && isset($d['attendance']['period_counts'])) {
        $pc=$d['attendance']['period_counts'];
        echo '<div class="ud-subhead">Selected period · employee-days (' . $e($d['range_label'] ?? '') . ')</div>';
        $stats([['Recorded rows',$pc['total_marked']],['Full day',$pc['full_day_count']],['Half day',$pc['half_day_count']],['Absent',$pc['absent_count']],['Pending',$pc['pending_count']],['On leave',$pc['leave_count']],['Week off',$pc['week_off_count']],['Holiday',$pc['holiday_count']],['Missed punch',$pc['missed_count']]]);
    }
    if (isset($actions['daily-attendance'])) echo '<a class="ud-link" href="#daily-attendance">Daily attendance <i data-lucide="arrow-up-right"></i></a>';
    if (isset($actions['attendance-workbench'])) echo '<a class="ud-link" href="#attendance-workbench">Attendance workbench <i data-lucide="arrow-up-right"></i></a>';
}
$attHtml = ob_get_clean();
if ($att && !$personal) {
    $put('attendance', 'Attendance', 'Today’s snapshot · selected-period totals below when applicable', 'calendar-days', $attHtml, false, $recorded===0 && $period==='today');
    if (!empty($d['charts']['trend'])) {
        ob_start(); $trend($d['charts']['trend']);
        echo '<p class="ud-muted">Score uses full day = 1 and half day = 0.5, divided by recorded rows. Dates without records remain gaps.</p>';
        $put('attendance-trend','Attendance trend',$d['attendance']['trend_label']??'Selected period','chart-no-axes-combined',ob_get_clean());
    }
}

ob_start();
$wf = $d['workforce'] ?? null;
if ($wf) {
    $stats([
        ['Total', (int) $wf['total']],
        ['Active', (int) $wf['active'], 'ud-green'],
        ['Inactive', (int) $wf['inactive']],
        ['Other statuses', (int)$wf['total'] >= (int)$wf['active']+(int)$wf['inactive'] ? (int)$wf['total']-(int)$wf['active']-(int)$wf['inactive'] : null],
    ]);
    echo '<div class="ud-subhead">Active employment types</div>';
    $donut($d['charts']['workforce'] ?? [], 'Types');
    if (isset($actions['employee-list'])) echo '<a class="ud-link" href="#employee-list">Employee directory <i data-lucide="arrow-up-right"></i></a>';
}
$wfHtml = ob_get_clean();
if ($wf) $put('workforce', 'Workforce composition', 'Current headcount and active employment types', 'users-round', $wfHtml);
ob_start();
if ($wf) {
    $stats([['Under probation',$wf['probation']??null],['Onboarding',$wf['onboarding']??null],['Serving notice',$wf['notice']??null,'ud-amber'],['Joined in period',$wf['joined']??null,'ud-green'],['Exited in period',$wf['exited']??null]]);
    foreach ($d['lifecycle']['upcoming'] ?? [] as $row) echo '<div class="ud-row"><div><strong>' . $e($row['name']) . '</strong><small>Probation ends</small></div><span>' . $e($row['due']) . '</span></div>';
    foreach ($d['branches_workforce'] ?? [] as $row) echo '<div class="ud-row"><div><strong>' . $e($row['name']) . '</strong><small>' . $e($row['active']) . ' active</small></div><span>' . $e($row['total']) . '</span></div>';
    if (isset($actions['employee-list'])) echo '<a class="ud-link" href="#employee-list">Employee directory <i data-lucide="arrow-up-right"></i></a>';
}
$lifeHtml = ob_get_clean();
if ($wf) $put('lifecycle', 'Employee lifecycle & movement', 'Joiners and exits · ' . ($d['range_label'] ?? 'this period'), 'user-round-check', $lifeHtml);

ob_start();
if (!empty($d['departments'])) {
    $first=$d['departments'][0];
    $headers=['Department','Total','Active'];
    $hasAttendance=array_key_exists('recorded',$first);
    $hasKra=isset($d['availability']['department_kra']) && $d['availability']['department_kra']==='available';
    $hasRequests=isset($d['availability']['department_requests']) && $d['availability']['department_requests']==='available';
    if ($hasAttendance) $headers=array_merge($headers,['Full day','Half day','Leave','Active without row']);
    if ($hasKra) $headers[]='KRAs';
    if ($hasRequests) $headers[]='Requests';
    $rows=[];
    foreach ($d['departments'] as $dept) {
        $row=[$dept['name'],$dept['total'],$dept['active']];
        if ($hasAttendance) $row=array_merge($row,[$dept['present'],$dept['half_day'],$dept['on_leave'],$dept['pending']]);
        if ($hasKra) $row[]=($dept['kra_done']??0).' / '.($dept['kra_total']??0);
        if ($hasRequests) $row[]=$dept['pending_requests']??0;
        $rows[]=$row;
    }
    $chart(array_map(static function($dept){return ['label'=>$dept['name'],'value'=>(int)$dept['active'],'tone'=>'purple'];},$d['departments']));
    $deptChartHtml=ob_get_clean();
    $put('department-chart','Department strength','Active headcount · displayed departments','building-2',$deptChartHtml);
    ob_start();
    $table($headers,$rows);
    if (isset($actions['employee-list'])) echo '<a class="ud-link" href="#employee-list">Employee directory <i data-lucide="arrow-up-right"></i></a>';
}
$deptHtml = ob_get_clean();
if ($deptHtml !== '') $put('departments', 'Departments', 'Current headcount · attendance where authorized · up to 8 departments', 'building-2', $deptHtml, true);

ob_start();
if (!empty($d['team'])) {
    echo '<p class="ud-muted">' . $e(count($d['team'])) . ' shown' . (isset($d['team_total']) ? ' of ' . $e($d['team_total']) . ' active members' : ' in this preview') . '</p>';
    $hasAttendance=array_key_exists('attendance_status',$d['team'][0]);
    $headers=['Employee','Designation'];
    if ($hasAttendance) $headers=array_merge($headers,['Attendance','Working time']);
    $rows=[];
    foreach ($d['team'] as $member) {
        $row=[$member['name'],trim(($member['designation']??'').' · '.($member['employee_code']??''),' ·')];
        if ($hasAttendance) $row=array_merge($row,[($member['attendance_status']??'')!==''?$label($member['attendance_status']):'Not recorded',$fmt($member['work_minutes']??null)]);
        $rows[]=$row;
    }
    $table($headers,$rows);
    if (isset($actions['employee-list'])) echo '<a class="ud-link" href="#employee-list">Employee directory <i data-lucide="arrow-up-right"></i></a>';
}
$teamHtml = ob_get_clean();
if ($teamHtml !== '') $put('team', $role === 'hod' ? 'Department members' : 'My team', 'Authorized reporting scope · today', 'network', $teamHtml, true);

ob_start();
$requestChartHtml = '';
if (isset($d['requests'])) {
    if (!(int) $d['requests']['pending_total'] && empty($d['requests']['recent'])) echo '<p class="ud-empty">No pending requests in this scope.</p>';
    else {
        $types=$d['requests']['by_type']??[]; if ($types) {
            $tones=['purple','green','amber','blue','slate']; $items=[];
            foreach ($types as $idx=>$row) $items[]=['label'=>$label($row['request_type']),'value'=>(int)$row['total'],'tone'=>$tones[$idx%count($tones)]];
            ob_start(); $donut($items,'Pending');
            $requestChartHtml=ob_get_clean();
        }
        $requestRows=[];
        foreach ($d['requests']['recent'] ?? [] as $row) {
            $meta = trim($waiting($row['created_at'] ?? '') . (($row['from_date'] ?? '') !== '' ? ' · from ' . $row['from_date'] : ''), ' ·');
            $requestRows[]=[($row['title']??'') ?: $label($row['request_type']),$row['requester']??'—',$label($row['request_type']),$meta,$label($row['status'])];
        }
        if ($requestChartHtml !== '') {
            echo '<div class="ud-request-layout"><div class="ud-request-chart"><div class="ud-subhead">Pending requests by type</div>'.$requestChartHtml.'</div><div class="ud-request-queue">';
        }
        if ($requestRows) {
            echo '<div class="ud-subhead">Pending request queue</div>';
            $table(['Request','Requester','Type','Waiting / from','Status'],$requestRows);
        } else echo '<p class="ud-muted">No request details in this preview.</p>';
        if ($requestChartHtml !== '') echo '</div></div>';
    }
    if (isset($actions['requests'])) echo '<a class="ud-link" href="#requests">Open requests <i data-lucide="arrow-up-right"></i></a>';
}
$reqHtml = ob_get_clean();
if (isset($d['requests'])) $put('requests', $personal ? 'My requests' : 'Requests & approvals', 'Pending items assigned in this scope', 'inbox', $reqHtml, true, !(int)$d['requests']['pending_total'] && empty($d['requests']['recent']));

ob_start();
if (isset($d['performance']['kra_total'])) {
    $p = $d['performance'];
    $total = (int) $p['kra_total'];
    $done = (int) $p['kra_completed'];
    $pct = $total > 0 ? (int) round(100 * $done / $total) : 0;
    echo '<div class="ud-objective-layout"><div class="ud-detail-main">';
    $stats([['Objectives', $total], ['Completed', $done, 'ud-green'], ['In progress', (int) ($p['kra_progress'] ?? 0)], ['Not started', (int) ($p['kra_not_started'] ?? 0)], ['Overdue', (int) ($p['kra_overdue'] ?? 0), 'ud-amber'], ['Completion', $pct . '%']]);
    echo '<p class="ud-muted">Overdue objectives may overlap with other statuses.</p>';
    echo '</div><div class="ud-detail-side">';
    $donut($d['charts']['performance'] ?? [], 'Objectives');
    echo '</div></div>';
    $route=$personal?'performance-objectives':'performance-team';
    if (isset($actions[$route])) echo '<a class="ud-link" href="#'.$e($route).'">'.$e($actions[$route]['label']).' <i data-lucide="arrow-up-right"></i></a>';
    $perfSummary=ob_get_clean();
    $put('performance', $personal ? 'My performance' : 'Objective distribution', 'Recorded objectives', 'target', $perfSummary);
    ob_start();
    if (($d['availability']['department_kra']??'')==='available') { $items=[]; foreach ($d['departments']??[] as $dept) if ((int)($dept['kra_total']??0)>0) $items[]=['label'=>$dept['name'],'value'=>(int)$dept['kra_done'],'total'=>(int)$dept['kra_total']]; if ($items) { foreach ($items as $item) { $percent=max(0,min(100,100*$item['value']/$item['total'])); echo '<div class="ud-dist-row"><span>'.$e($item['label']).'</span><b>'.$e($item['value'].' / '.$item['total']).'</b></div><div class="ud-progress"><span style="width:'.$e($percent).'%"></span></div>'; } } }
    $depPerf=ob_get_clean();
    $put('department-performance','Department performance','Objective completion · displayed departments','chart-bar', $depPerf);
    ob_start();
    if (isset($p['kpi'])) {
        $kt=(int)($p['kpi']['total']??0); $kv=(int)($p['kpi']['verified']??0);
        echo '<div class="ud-feature"><div><small>KPIs verified</small><b>'.$e($kv.' / '.$kt).'</b></div></div>';
        if ($kt>0 && $kv>=0 && $kv<=$kt) { $kp=round(100*$kv/$kt,1); echo '<div class="ud-progress"><span style="width:'.$e($kp).'%"></span></div><p class="ud-muted">'.$e($kp).'% verified</p>'; }
        $put('kpi-verification','KPI verification','Recorded KPI entries','clipboard-check',ob_get_clean());
        ob_start();
    }
    foreach ($p['active_kras'] ?? [] as $row) echo '<div class="ud-row"><div><strong>' . $e($row['title']) . '</strong><small>' . $e($label($row['status'])) . '</small></div><span>' . $e($row['progress']) . '%</span></div>';

}
$perfHtml = ob_get_clean();
if (trim($perfHtml)!=='') $put('performance-details', $personal ? 'My objectives' : 'Objective details', 'Open performance workspace', 'target', $perfHtml, false, empty($p['active_kras']));

ob_start();
if (!empty($d['recruitment'])) {
    $r = $d['recruitment'];
    $x = $d['recruitment_extra'] ?? [];
    $hasPipeline = ($d['availability']['recruitment_pipeline'] ?? '') === 'available';
    if ($hasPipeline) echo '<div class="ud-detail-layout"><div class="ud-detail-main">';
    $stats([['Open', (int) ($r['open_jobs'] ?? 0)], ['Draft', (int) ($r['draft_jobs'] ?? 0)], ['Paused', (int) ($r['paused_jobs'] ?? 0)], ['Closed', (int) ($r['closed_jobs'] ?? 0)], ['Positions filled', isset($x['filled']) ? (int)$x['filled'] : null], ['Interviews scheduled', isset($x['interviews']) ? (int)$x['interviews'] : null], ['Offers sent', isset($x['offers_sent']) ? (int)$x['offers_sent'] : null], ['Offers accepted', isset($x['offers_accepted']) ? (int)$x['offers_accepted'] : null]]);
    if ($hasPipeline) { echo '</div><div class="ud-detail-side"><div class="ud-subhead">Application stages for open jobs</div>'; $chart($d['charts']['recruitment'] ?? []); echo '</div></div>'; }
    foreach ($x['joining'] ?? [] as $row) echo '<div class="ud-row"><div><strong>' . $e($row['job_title']) . '</strong><small>Accepted offer joining date</small></div><span>' . $e($row['joining_date']) . '</span></div>';
    if (isset($actions['recruitment-hiring-jobs'])) echo '<a class="ud-link" href="#recruitment-hiring-jobs">Recruitment <i data-lucide="arrow-up-right"></i></a>';
}
$recHtml = ob_get_clean();
if (!empty($d['recruitment'])) $put('recruitment', 'Recruitment', 'Jobs in authorized branches', 'briefcase-business', $recHtml);

ob_start();
if (!empty($d['payroll_org']['current'])) {
    $run = $d['payroll_org']['current'];
    $latest = $d['payroll_org']['latest_completed'] ?? null;
    ob_start();
    echo '<div class="ud-pay-hero"><div><small>Payroll period</small><strong>'.$e($monthLabel($run['payroll_month']??'')).'</strong></div><div><small>Net payable</small><b>'.$e($money($run['net_payable_total']??null)).'</b></div></div>';
    $stats([['Employees',$run['total_employees']??null],['Overtime',$money($run['overtime_total']??null)],['Pending approvals',$d['payroll_org']['pending_approvals']??null,'ud-amber']]);
    echo '<div class="ud-pay-status-list">';
    foreach (['Run status'=>'status','Approval'=>'approval_status','Payment'=>'payment_status'] as $caption=>$key) {
        if (!isset($run[$key])) continue;
        echo '<div class="ud-row ud-pay-status"><strong>'.$e($caption).'</strong><span>'.$e($label($run[$key])).'</span></div>';
    }
    echo '</div>';
    if ($latest) echo '<p class="ud-muted">Latest completed cycle: ' . $e($monthLabel($latest['payroll_month'])) . ' · ' . $e($label($latest['status'])) . '.</p>';
    $paySummary=ob_get_clean();
    $runs = array_reverse($d['payroll_org']['runs'] ?? []);
    $max = 0;
    foreach ($runs as $row) $max = max($max, (float) $row['net_payable_total']);
    if ($max > 0 && count($runs)>1) {
        echo '<div class="ud-pay-grid"><div class="ud-pay-stack">'.$paySummary.'</div><div class="ud-pay-stack"><div class="ud-subhead">Recent payroll runs · net payable</div><div class="ud-dist ud-pay-history">';
        foreach ($runs as $row) {
            $h = max(0,min(100,100 * (float) $row['net_payable_total'] / $max));
            echo '<div class="ud-dist-row"><span>'.$e($monthLabel($row['payroll_month'])).'</span><b>'.$e($money($row['net_payable_total'])).'</b></div><div class="ud-dist-track"><i style="width:'.$e($h).'%"></i></div>';
        }
        echo '</div></div></div>';
    } else echo '<div class="ud-pay-inline">'.$paySummary.'</div>';
    if (isset($actions['payroll'])) echo '<a class="ud-link" href="#payroll">Payroll <i data-lucide="arrow-up-right"></i></a>';
} elseif (isset($d['payroll_org'])) {
    echo '<p class="ud-empty">No payroll runs available in this scope.</p>';
    if (isset($actions['payroll'])) echo '<a class="ud-link" href="#payroll">Payroll <i data-lucide="arrow-up-right"></i></a>';
} elseif ($personal && !empty($d['payroll']['latest_payslip']['number'])) {
    $slip = $d['payroll']['latest_payslip'];
    echo '<div class="ud-row"><div><strong>Latest released payslip</strong><small>' . $e($slip['number']) . '</small></div><span>' . $e($slip['month']) . '</span></div>';
    if (isset($actions['my-profile'])) echo '<a class="ud-link" href="#my-profile">My profile <i data-lucide="arrow-up-right"></i></a>';
}
$payHtml = ob_get_clean();
if ($payHtml !== '') $put('payroll', $personal ? 'Payslip' : 'Payroll', $personal ? 'Released payslips only' : 'Brand payroll runs you are allowed to see', 'wallet-cards', $payHtml);

ob_start();
if (isset($d['field']['active'])) {
    $f = $d['field'];
    $fieldTotal = (int) $f['active'] + (int) ($f['review'] ?? 0) + (int) ($f['completed'] ?? 0);
    if ($fieldTotal === 0 && empty($f['visits'])) echo '<p class="ud-empty">No field assignments in this scope.</p>';
    else { $stats([['Open', (int) $f['active']], ['Assigned', (int) ($f['assigned'] ?? 0)], ['In progress', (int) ($f['in_progress'] ?? 0)], ['Awaiting review', (int) ($f['review'] ?? 0), 'ud-amber'], ['Completed', (int) ($f['completed'] ?? 0), 'ud-green'], ['Overdue', (int) ($f['overdue'] ?? 0), 'ud-red']]); $donut($d['charts']['field'] ?? [], 'Assignments'); }
    foreach ($f['visits'] ?? [] as $visit) echo '<div class="ud-row"><div><strong>' . $e($visit['title']) . '</strong><small>' . $e($visit['site_name'] ?? '') . '</small></div><span>' . $e($label($visit['status'])) . '</span></div>';
    $route = $personal ? 'field-operations-my-work' : 'field-operations-field-work';
    if (isset($actions[$route])) echo '<a class="ud-link" href="#' . $e($route) . '">Field work <i data-lucide="arrow-up-right"></i></a>';
}
$fieldHtml = ob_get_clean();
if (isset($d['field']['active'])) $put('field', $personal ? 'My field work' : 'Field operations', 'Assignments are separate from attendance', 'map-pinned', $fieldHtml, false, $fieldTotal===0 && empty($f['visits']));

ob_start();
if (isset($d['cases']) && (empty($d['cases']['by_status']) || ((int)($d['cases']['open']??0)===0 && (int)($d['cases']['overdue']??0)===0))) {
    echo '<p class="ud-empty">No open cases in this scope.</p>';
    if (isset($actions['hr-cases-overview'])) echo '<a class="ud-link" href="#hr-cases-overview">Employee relations <i data-lucide="arrow-up-right"></i></a>';
} elseif (!empty($d['cases']['by_status'])) {
    $stats([['Open', (int) $d['cases']['open']], ['Resolved or closed', (int) $d['cases']['resolved'], 'ud-green'], ['Overdue', (int) $d['cases']['overdue'], 'ud-red']]);
    foreach ($d['cases']['by_status'] as $row) echo '<div class="ud-row"><div><strong>' . $e($label($row['status'])) . '</strong></div><span>' . $e($row['total']) . '</span></div>';
    echo '<p class="ud-muted">Case titles and narratives stay in Employee Relations.</p>';
    if (isset($actions['hr-cases-overview'])) echo '<a class="ud-link" href="#hr-cases-overview">Employee relations <i data-lucide="arrow-up-right"></i></a>';
}
$caseHtml = ob_get_clean();
if ($caseHtml !== '') $put('cases', 'Employee relations', 'Counts only', 'shield', $caseHtml, false, empty($d['cases']['by_status']) || ((int)($d['cases']['open']??0)===0 && (int)($d['cases']['overdue']??0)===0));

ob_start();
if (!empty($d['exit']) && ((int) ($d['exit']['total'] ?? 0) > 0 || (int) ($d['workforce']['notice'] ?? 0) > 0)) {
    $x = $d['exit'];
    $stats([['Active exits', (int) ($x['active'] ?? 0)], ['Upcoming last day', (int) ($x['upcoming'] ?? 0)], ['Open clearance tasks', (int) ($x['clearance'] ?? 0)], ['Open settlements', (int) ($x['settlements'] ?? 0)], ['Completed', (int) ($x['completed'] ?? 0), 'ud-green'], ['Serving notice', (int) ($d['workforce']['notice'] ?? 0)]]);
    if (isset($actions['exit-management-v2'])) echo '<a class="ud-link" href="#exit-management-v2">Exit management <i data-lucide="arrow-up-right"></i></a>';
} elseif (isset($d['exit'])) {
    echo '<p class="ud-empty">No active exit cases in this scope.</p>';
    if (isset($actions['exit-management-v2'])) echo '<a class="ud-link" href="#exit-management-v2">Exit management <i data-lucide="arrow-up-right"></i></a>';
}
$exitHtml = ob_get_clean();
if (isset($d['exit'])) $put('exit', 'Exit management', 'Existing exit cases', 'log-out', $exitHtml, false, (int)($d['exit']['total']??0)===0 && (int)($d['workforce']['notice']??0)===0);

ob_start();
$ev = $d['events']['items'] ?? [];
$ann = $d['events']['announcements'] ?? [];
if (!$ev && !$ann) echo '<p class="ud-empty">No upcoming holidays, anniversaries, or announcements in this window.</p>';
foreach ($ann as $row) echo '<div class="ud-row"><div><strong>' . $e($row['title']) . '</strong><small>Announcement</small></div><span>' . $e(date('d M', strtotime($row['created_at']))) . '</span></div>';
foreach ($ev as $row) echo '<div class="ud-row"><div><strong>' . $e($row['name']) . '</strong><small>' . $e($row['kind']) . '</small></div><span>' . $e(date('d M', strtotime($row['date']))) . '</span></div>';
$eventHtml = ob_get_clean();
if (($d['availability']['events'] ?? '') === 'available') $put('events', 'Events & announcements', 'Upcoming events · latest announcements', 'calendar', $eventHtml);

ob_start();
if (!empty($d['activity'])) {
    $rows=[];
    foreach ($d['activity'] as $row) $rows[]=[$label(str_replace('.', ' ', (string)$row['action_key'])),($row['actor']??'System').' · '.$label($row['module_key']),date('d M H:i',strtotime($row['created_at']))];
    $table(['Activity','Actor · Module','Date'],array_slice($rows,0,3));
    if (count($rows)>3) { echo '<details class="ud-chart-values"><summary>Show '.(count($rows)-3).' more recent entries</summary>'; $table(['Activity','Actor · Module','Date'],array_slice($rows,3)); echo '</details>'; }
} else echo '<p class="ud-empty">No recent audit activity in this scope.</p>';
$actHtml = ob_get_clean();
if (($d['availability']['activity'] ?? '') === 'available') $put('activity', 'Recent activity', 'Authorized audit activity', 'history', $actHtml);

ob_start();
if ($actions) {
    echo '<details class="ud-quick-details"><summary>Open module shortcuts</summary><div class="ud-actions">';
    foreach ($actions as $a) echo '<a href="#' . $e($a['route']) . '"><i data-lucide="' . $e($a['icon']) . '"></i><span><strong>' . $e($a['label']) . '</strong>' . (($a['desc'] ?? '') !== '' ? '<small>' . $e($a['desc']) . '</small>' : '') . '</span><i data-lucide="chevron-right" class="ud-chevron"></i></a>';
    echo '</div></details>';
}
$quickHtml = ob_get_clean();
if ($quickHtml !== '') $put('quick', 'Quick access', 'Modules you can open', 'layout-grid', $quickHtml, true);

foreach ($d['related'] ?? [] as $mode => $rel) {
    ob_start();
    if ($mode === 'employee') {
        $mine = $rel['attendance']['my_today'] ?? null;
        if ($mine) {
            echo '<div class="ud-feature"><div><small>Completed working time</small><b>' . $e($fmt($mine['work_minutes'] ?? 0)) . '</b></div><span class="ud-chip">' . $e($label($mine['status'] ?? '')) . '</span></div>';
            echo '<p class="ud-muted">Personal record. It is not added to the company totals.</p>';
        } elseif (($rel['availability']['attendance'] ?? '') === 'available') {
            echo '<p class="ud-empty">No processed personal attendance record for today.</p>';
        }
        if (isset($rel['leave']['available_days'])) echo '<div class="ud-row"><div><strong>Leave balance</strong></div><span>' . $e($rel['leave']['available_days']) . '</span></div>';
        if (!empty($rel['requests']['pending_total'])) echo '<div class="ud-row"><div><strong>My pending requests</strong></div><span>' . $e($rel['requests']['pending_total']) . '</span></div>';
        if (!empty($rel['payroll']['latest_payslip']['number'])) echo '<div class="ud-row"><div><strong>Released payslip</strong><small>' . $e($rel['payroll']['latest_payslip']['number']) . '</small></div><span>' . $e($rel['payroll']['latest_payslip']['month']) . '</span></div>';
    } else {
        if (!empty($rel['workforce'])) echo '<div class="ud-row"><div><strong>Active members</strong></div><span>' . $e($rel['workforce']['active'] ?? 0) . '</span></div>';
        if (!empty($rel['attendance']['today_counts'])) echo '<div class="ud-row"><div><strong>Recorded today</strong><small>Missing rows are not counted as absent</small></div><span>' . $e($rel['attendance']['today_counts']['total_marked'] ?? 0) . '</span></div>';
        if (isset($rel['team_total'])) echo '<p class="ud-muted">' . $e(count($rel['team'] ?? [])) . ' shown of ' . $e($rel['team_total']) . ' active members.</p>';
        foreach ($rel['team'] ?? [] as $member) {
            $status = !array_key_exists('attendance_status',$member) ? '' : (($member['attendance_status'] ?? '') !== '' ? $label($member['attendance_status']) : 'Not recorded');
            echo '<div class="ud-row"><div><strong>' . $e($member['name']) . '</strong><small>' . $e($member['designation'] ?? $member['employee_code'] ?? '') . '</small></div><span>' . $e($status) . '</span></div>';
        }
    }
    $relHtml = ob_get_clean();
    $relTitle = $mode === 'manager' ? 'My direct reports' : ($mode === 'employee' ? 'My records' : 'My departments');
    if ($relHtml !== '') $put('related-' . $mode, $relTitle, 'Separate from the wider totals', $mode === 'manager' ? 'network' : ($mode === 'employee' ? 'user-round' : 'building-2'), $relHtml, true);
}

$kpis = $d['spotlight'] ?? [];
$failed = [];
foreach ($d['availability'] ?? [] as $key => $state) {
    if ($state === 'unavailable' && !in_array($key, ['attendance_today_mark', 'department_kra', 'department_requests'], true)) $failed[] = $label($key);
}
// Navigation selects a presentation, never a different authorization scope.
$tabs = [
    'overview'=>['Overview','Overview','layout-grid'],
    'workforce'=>['Workforce','People','users-round'],
    'operations'=>['HR Operations','Operations','clipboard-list'],
    'performance'=>['Performance & Work','Work','target'],
];
$groups = [
    'overview'=>['personal','related-employee','events','activity','quick'],
    'workforce'=>['workforce','department-chart','lifecycle','attendance','attendance-trend','departments','team','related-manager','related-hod'],
    'operations'=>['requests','recruitment','payroll','exit','cases'],
    'performance'=>['performance','department-performance','kpi-verification','field','performance-details'],
];
if ($role==='hr') $groups['operations']=['requests','recruitment','payroll','exit','cases'];
if ($role==='manager') $groups['workforce']=['team','attendance','attendance-trend','workforce','department-chart','lifecycle','related-manager','related-hod','departments'];
if ($role==='hod') $groups['workforce']=['department-chart','workforce','attendance','attendance-trend','departments','team','lifecycle','related-manager','related-hod'];
if ($personal) {
    // Individual employees have a short single page, not management navigation.
    $groups=['overview'=>['personal','requests','performance','department-performance','kpi-verification','performance-details','field','payroll','events','activity','quick']];
}
$assigned=[];
foreach ($groups as $key=>&$keys) {
    $keys=array_values(array_filter($keys,static function($k)use($sections){return isset($sections[$k]);}));
    foreach ($keys as $k) $assigned[$k]=true;
}
unset($keys);
foreach (array_keys($sections) as $key) if (!isset($assigned[$key])) $groups['overview'][]=$key;
foreach (array_keys($tabs) as $key) if ($key!=='overview' && empty($groups[$key])) unset($tabs[$key]);

// Overview uses a bounded set of real cross-module summaries, not duplicate detailed cards.
if (!$personal) {
    $kpis=[];
    $metric=static function($label,$value,$note,$icon,$tone='primary',$presentation='both')use(&$kpis){$kpis[]=compact('label','value','note','icon','tone','presentation');};
    if (isset($d['workforce']['total'],$d['workforce']['active'])) $metric('Employees',$d['workforce']['total'],$d['workforce']['active'].' active','users-round','purple');
    if (isset($d['requests']['pending_total'])) $metric('Pending requests',$d['requests']['pending_total'],'Current scope','inbox','green');
    if (isset($d['recruitment']['open_jobs'])) $metric('Recruitment',$d['recruitment']['open_jobs'],'Open jobs','briefcase-business','amber');
    if (isset($d['performance']['kra_total'],$d['performance']['kra_completed'])) $metric('KRAs completed',$d['performance']['kra_completed'].' / '.$d['performance']['kra_total'],'Recorded objectives','target','blue');
    elseif (isset($d['field']['active'])) $metric('Field assignments',$d['field']['active'],isset($d['field']['review'])?$d['field']['review'].' awaiting review':'Current scope','map-pinned','blue');
    ob_start();
    if ($att) {
        $donut($d['charts']['attendance']??[],'Recorded');
        $stats([['Checked in now',$att['checked_in']??null],['Late arrivals',$att['late_count']??null],['Active without row',$att['not_recorded']??null]]);
        echo '<button class="ud-jump" type="button" data-ud-go="workforce">Attendance details <i data-lucide="arrow-up-right"></i></button>';
    }
    $overviewAtt=ob_get_clean();
    $put('overview-att','Attendance today',$d['today_label']??'','calendar-check',$overviewAtt,false,empty($d['charts']['attendance']));
    if ($att && !empty($d['charts']['trend'])) {
        ob_start(); $trend($d['charts']['trend']);
        echo '<p class="ud-muted">Full day = 1, half day = 0.5; denominator is recorded rows. Gaps indicate dates without records.</p>';
        $put('overview-trend','Attendance trend',$d['attendance']['trend_label']??'Selected period','chart-no-axes-combined',ob_get_clean());
    }
    if (isset($d['workforce']['total'],$d['workforce']['active'])) {
        ob_start(); $total=(int)$d['workforce']['total']; $active=(int)$d['workforce']['active'];
        if ($total>0 && $active>=0 && $active<=$total) {
            $donut([['label'=>'Active','value'=>$active,'tone'=>'blue'],['label'=>'Other statuses','value'=>$total-$active,'tone'=>'slate']],'Employees');
            echo '<div class="ud-feature-note">'.$e(round(100*$active/$total,1)).'% active workforce</div>';
        } else echo '<p class="ud-empty">No workforce distribution available.</p>';
        $put('overview-workforce','Workforce composition','Current headcount','users-round',ob_get_clean());
    }
    if (isset($d['performance']['kra_total'],$d['performance']['kra_completed'])) {
        ob_start(); $total=(int)$d['performance']['kra_total']; $done=(int)$d['performance']['kra_completed'];
        if ($total>0 && $done>=0 && $done<=$total) {
            echo '<div class="ud-feature"><div><small>Objectives completed</small><b>'.$e(round(100*$done/$total,1)).'%</b></div><span>'.$e($done.' / '.$total).'</span></div>';
            $donut([['label'=>'Completed','value'=>$done,'tone'=>'green'],['label'=>'Remaining','value'=>$total-$done,'tone'=>'slate']],'Objectives');
        } else echo '<p class="ud-empty">No objective completion distribution available.</p>';
        $put('overview-performance','Performance overview','Recorded objectives','target',ob_get_clean());
    }
    ob_start();
    $attention=[];
    if (isset($d['requests']['pending_total'])) $attention[]=['Pending requests',$d['requests']['pending_total'],'operations'];
    if (isset($d['corrections']['total'])) $attention[]=['Attendance corrections',$d['corrections']['total'],isset($actions['attendance-workbench'])?'#attendance-workbench':'workforce'];
    if (isset($d['performance']['kpi']['submitted'])) $attention[]=['KPI verification',$d['performance']['kpi']['submitted'],'performance'];
    if (isset($d['field']['review'])) $attention[]=['Field reviews',$d['field']['review'],'performance'];
    if (isset($d['lifecycle']['probation_due'])) $attention[]=['Probation due (30 days)',$d['lifecycle']['probation_due'],'workforce'];
    foreach ($attention as $item) {
        $target=$item[2]; $link=$target[0]==='#';
        $tag=$link?'a':'button';
        $attr=$link?'href="'.$e($target).'"':'type="button" data-ud-go="'.$e($target).'"';
        if (!$link && !isset($tabs[$target])) { echo '<div class="ud-row"><span>'.$e($item[0]).'</span><b>'.$e($item[1]).'</b></div>'; continue; }
        echo '<'.$tag.' class="ud-action-row" '.$attr.'><span>'.$e($item[0]).'</span><b>'.$e($item[1]).'</b><i data-lucide="chevron-right"></i></'.$tag.'>';
    }
    $overviewActions=ob_get_clean();
    $put('overview-actions','Requires attention','Current authorized queues','inbox',$overviewActions);
    // Useful operational context without repeating the full module cards.
    ob_start();
    if (isset($d['payroll_org']['current']['payment_status'])) echo '<div class="ud-row"><strong>Payroll payment</strong><span>'.$e($label($d['payroll_org']['current']['payment_status'])).'</span></div>';
    if (isset($d['field']['active'])) echo '<div class="ud-row"><strong>Active field assignments</strong><span>'.$e($d['field']['active']).'</span></div>';
    if (isset($d['exit']['active'])) echo '<div class="ud-row"><strong>Active exit cases</strong><span>'.$e($d['exit']['active']).'</span></div>';
    if (isset($d['cases']['open'])) echo '<div class="ud-row"><strong>Open HR cases</strong><span>'.$e($d['cases']['open']).'</span></div>';
    if (isset($d['workforce']['onboarding'])) echo '<div class="ud-row"><strong>Onboarding</strong><span>'.$e($d['workforce']['onboarding']).'</span></div>';
    if (isset($d['related']['manager']['team_total'])) echo '<div class="ud-row"><strong>My active direct reports</strong><span>'.$e($d['related']['manager']['team_total']).'</span></div>';
    $statusHtml=ob_get_clean();
    // Keep the short operational summaries next to their action queue rather than reserving another tall card.
    if ($statusHtml!=='') {
        $put('overview-status','Operational status','Current snapshots','activity',$statusHtml);
    }
    $lead=$role==='hr'||$role==='manager'?['overview-actions','overview-status','overview-workforce','overview-performance','overview-att','overview-trend']:['overview-workforce','overview-performance','overview-att','overview-trend','overview-actions','overview-status'];
    $groups['overview']=array_merge(array_values(array_filter($lead,static function($k)use($sections){return isset($sections[$k]);})),$groups['overview']);
}
// Explicit analytical rows. Every unpaired section fills the entire row.
// No asymmetric nested card stacks: lifecycle and KPI verification are strips.
$renderFlow=static function(array $keys)use($sections){
    $pairs=[
        'overview-workforce'=>'overview-performance','overview-att'=>'overview-trend','overview-actions'=>'overview-status',
        'workforce'=>'department-chart','department-chart'=>'workforce','attendance'=>'attendance-trend',
        'performance'=>'department-performance','exit'=>'cases',
    ];
    $done=[];
    foreach ($keys as $key) {
        if (!isset($sections[$key]) || isset($done[$key])) continue;
        $other=$pairs[$key]??null;
        $compact=strpos($sections[$key],' ud-compact"')!==false;
        $canPair=$other && in_array($other,$keys,true) && isset($sections[$other]) && !isset($done[$other]) && !$compact && strpos($sections[$other],' ud-compact"')===false;
        if ($canPair) {
            echo '<div class="ud-columns">'.$sections[$key].$sections[$other].'</div>';
            $done[$other]=true;
        } else echo '<div class="ud-full-row">'.$sections[$key].'</div>';
        $done[$key]=true;
    }
};
?>
<?php
$saContextUrl = function_exists('site_url') ? site_url('hrms/admin/attendance/self/context') : '/hrms/admin/attendance/self/context';
$saPunchUrl = function_exists('site_url') ? site_url('hrms/admin/attendance/self/punch') : '/hrms/admin/attendance/self/punch';
$greetName = trim((string) (($d['viewer']['first_name'] ?? '') !== '' ? $d['viewer']['first_name'] : ($d['viewer']['name'] ?? '')));
$greetHour = (int) (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('G');
$greet = $greetHour < 12 ? 'Good morning' : ($greetHour < 17 ? 'Good afternoon' : 'Good evening');
?>
<?php
$saFaceJs = function_exists('base_url') ? base_url('HRMS_Assets/js/attendance-face-api.min.js') : '/HRMS_Assets/js/attendance-face-api.min.js';
$saFaceModels = function_exists('base_url') ? base_url('HRMS_Assets/models/attendance-face') : '/HRMS_Assets/models/attendance-face';
?>
<section class="ud-root<?= $personal ? ' is-employee' : '' ?>" data-hrms-dashboard<?= $personal ? ' data-self-attendance-context-url="' . $e($saContextUrl) . '" data-self-attendance-punch-url="' . $e($saPunchUrl) . '" data-face-js-url="' . $e($saFaceJs) . '" data-face-model-url="' . $e($saFaceModels) . '"' : '' ?>>
<style>
/* HRMS dashboard — Inventory Codes & Labels page language, scoped to this view. */
.ud-root{
  --ud-bg:#fff;--ud-soft:#f8fafc;--ud-border:#d9dee8;--ud-text:#101828;--ud-muted:#667085;
  --ud-primary:#3742fa;--ud-primary-soft:#eef0ff;--ud-tab-bg:#23276b;--ud-on-primary:#fff;
  --ud-green:#059669;--ud-green-soft:#e8f8f1;--ud-amber:#d97706;--ud-amber-soft:#fff4e2;
  --ud-blue:#2563eb;--ud-blue-soft:#eaf2ff;--ud-red:#dc2626;--ud-radius:8px;
  --ud-shadow:0 1px 2px rgba(16,24,40,.05);
  display:grid;gap:14px;min-width:0;width:100%;box-sizing:border-box;container-type:inline-size;
  font-family:Outfit,system-ui,sans-serif;color:var(--ud-text)
}
.ud-root *{box-sizing:border-box;min-width:0}.ud-root [hidden]{display:none!important}.ud-root h1,.ud-root h2,.ud-root p{margin:0}.ud-root a{color:inherit;text-decoration:none}.ud-root button,.ud-root input,.ud-root select{font:inherit}.ud-root button:focus-visible,.ud-root a:focus-visible,.ud-root select:focus-visible,.ud-root input:focus-visible,.ud-root summary:focus-visible{outline:2px solid var(--ud-primary);outline-offset:2px}
.ud-hero,.ud-card,.ud-kpi,.ud-tabs{background:var(--ud-bg);border:1px solid var(--ud-border);border-radius:var(--ud-radius);box-shadow:var(--ud-shadow)}
.ud-hero{min-height:106px;padding:20px 22px;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap}.ud-hero-copy{display:flex;align-items:center;gap:14px;flex:1 1 240px;min-width:0}.ud-hero-copy>div{flex:1;min-width:0}.ud-hero .ud-icon{width:54px;height:54px;border-radius:10px;background:var(--ud-primary-soft);color:var(--ud-primary)}.ud-hero .ud-icon svg{width:26px;height:26px}.ud-kicker{font-size:10px;font-weight:700;letter-spacing:.08em;color:var(--ud-muted);text-transform:uppercase;margin-bottom:4px}.ud-hero h1{font-size:24px;line-height:1.1;font-weight:700}.ud-hero p{margin-top:6px;color:var(--ud-muted);font-size:12.5px;line-height:1.4;overflow-wrap:anywhere}
.ud-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:10px;background:var(--ud-primary-soft);color:var(--ud-primary);flex:none}.ud-icon svg{width:20px;height:20px}
.ud-filters{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:8px;max-width:100%}.ud-filter-top{display:flex;align-items:center;gap:8px;max-width:100%;flex-wrap:wrap}.ud-period-label{display:flex;align-items:center;gap:8px;padding:0 12px;min-height:39px;border:1px solid var(--ud-border);border-radius:8px;color:var(--ud-text);background:var(--ud-bg)}.ud-period-label svg{width:15px;height:15px;flex:none;color:var(--ud-muted)}.ud-period-label select{border:0;background:transparent;color:var(--ud-text);font-size:12px;font-weight:650;min-width:0;max-width:100%;padding:9px 4px 9px 0;cursor:pointer}.ud-btn{min-height:39px;padding:0 13px;border:1px solid var(--ud-border);border-radius:8px;background:var(--ud-bg);color:var(--ud-text);font-size:12px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer}.ud-btn:hover{border-color:var(--ud-primary);color:var(--ud-primary)}.ud-btn.primary{background:var(--ud-primary);border-color:var(--ud-primary);color:#fff}.ud-btn.primary:hover{color:#fff;filter:brightness(.96)}.ud-btn svg{width:15px;height:15px}.ud-filters form{display:flex;flex-wrap:wrap;align-items:end;gap:8px;max-width:100%}.ud-filters form label{display:flex;flex-direction:column;gap:4px;color:var(--ud-muted);font-size:11px}.ud-filters form input{width:138px;max-width:100%;height:39px;border:1px solid var(--ud-border);border-radius:8px;background:var(--ud-bg);color:var(--ud-text);padding:0 11px;font-size:11.5px}.ud-filters form input:focus{border-color:var(--ud-primary);box-shadow:0 0 0 2px var(--ud-primary-soft);outline:0}.ud-filters [data-range-error]{flex-basis:100%;color:var(--ud-red);font-size:12px}.ud-filters [data-range-error]:empty{display:none}
.ud-tabs{min-height:49px;display:flex;flex-wrap:wrap;align-items:center;gap:5px;padding:5px 7px}.ud-tabs button{flex:0 1 auto;display:flex;align-items:center;justify-content:center;gap:7px;height:38px;border:0;background:transparent;color:var(--ud-muted);border-radius:7px;padding:0 15px;font-size:12px;font-weight:650;cursor:pointer}.ud-tabs button svg{width:16px;height:16px;flex:none}.ud-tabs button[aria-pressed=true]{background:var(--ud-tab-bg);color:var(--ud-on-primary)}.ud-tab-short{display:none}
.ud-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.ud-kpi{height:83px;padding:14px 16px;display:grid;grid-template-columns:46px minmax(0,1fr) auto;gap:12px;align-items:center}.ud-kpi .ud-icon{width:42px;height:42px}.ud-kpi-copy>span{display:block;color:var(--ud-muted);font-size:11px;line-height:1.3;overflow-wrap:anywhere}.ud-kpi-copy b{display:block;margin-top:3px;font-size:24px;font-weight:700;line-height:1;font-variant-numeric:tabular-nums}.ud-kpi-copy small{display:block;color:var(--ud-muted);font-size:9.5px;margin-top:4px;line-height:1.3;overflow-wrap:anywhere}
.ud-kpi.is-purple .ud-icon,.ud-mini-bars.is-purple{color:var(--ud-primary)}.ud-kpi.is-purple .ud-icon{background:var(--ud-primary-soft)}
.ud-kpi.is-green .ud-icon{background:var(--ud-green-soft);color:var(--ud-green)}.ud-mini-bars.is-green{color:var(--ud-green)}
.ud-kpi.is-amber .ud-icon{background:var(--ud-amber-soft);color:var(--ud-amber)}.ud-mini-bars.is-amber{color:var(--ud-amber)}
.ud-kpi.is-blue .ud-icon{background:var(--ud-blue-soft);color:var(--ud-blue)}.ud-mini-bars.is-blue{color:var(--ud-blue)}
.ud-mini-bars{height:38px;display:flex;align-items:end;gap:3px}.ud-mini-bars i{display:block;width:5px;border-radius:4px;background:currentColor}.ud-mini-bars i:nth-child(1){height:12px}.ud-mini-bars i:nth-child(2){height:20px}.ud-mini-bars i:nth-child(3){height:28px}.ud-mini-bars i:nth-child(4){height:36px}.ud-mini-bars i:nth-child(5){height:25px}
/* Deliberate rows, not persistent independent columns or fixed-height masonry. */
.ud-panel{display:flex;flex-direction:column;gap:14px;min-width:0}.ud-columns{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:14px;align-items:start}.ud-columns>.ud-card{grid-column:span 6}.ud-full-row{width:100%;min-width:0}.ud-full-row>.ud-card{width:100%}.ud-card{min-width:0;max-width:100%;height:auto;overflow:hidden;display:flex;flex-direction:column}.ud-card-head{display:flex;align-items:center;gap:10px;min-height:76px;padding:15px 18px;border-bottom:1px solid var(--ud-border)}.ud-card-head .ud-icon{width:34px;height:34px;border-radius:8px}.ud-card-head .ud-icon svg{width:17px;height:17px}.ud-card-head h2{font-size:20px;line-height:1.2;font-weight:700}.ud-card-head p{color:var(--ud-muted);font-size:11.5px;line-height:1.4;margin-top:5px}.ud-card-body{display:grid;gap:12px;padding:14px 16px 16px;align-content:start;min-width:0}.ud-card-body:empty{display:none}.ud-compact .ud-card-body{padding:9px 16px 12px;gap:8px}.ud-compact .ud-card-head{min-height:0;padding:10px 16px}.ud-compact .ud-empty{background:transparent;padding:0;border:0}
.ud-stats{display:flex;flex-wrap:wrap;gap:7px}.ud-stat{flex:1 1 105px;display:flex;flex-direction:column;justify-content:flex-start;padding:8px 10px;border:1px solid var(--ud-border);border-radius:6px;background:var(--ud-soft)}.ud-stat span{font-size:11px;line-height:1.3;color:var(--ud-muted);font-weight:500;overflow-wrap:anywhere}.ud-stat strong{font-size:18px;line-height:1.25;margin-top:4px;font-variant-numeric:tabular-nums;overflow-wrap:break-word}.ud-green{color:var(--ud-green)}.ud-amber{color:var(--ud-amber)}.ud-red{color:var(--ud-red)}
.ud-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid var(--ud-border);font-size:13px;line-height:1.4;overflow-wrap:anywhere}.ud-row:last-child{border-bottom:0}.ud-row strong{font-size:13px;font-weight:650}.ud-row small{display:block;color:var(--ud-muted);font-size:11px;margin-top:3px}.ud-row>span{text-align:right;font-weight:600;max-width:60%;font-variant-numeric:tabular-nums}.ud-subhead{font-size:12px;font-weight:650;color:var(--ud-text)}.ud-muted,.ud-empty{font-size:12px;color:var(--ud-muted);line-height:1.5}.ud-empty{padding:10px 12px;background:var(--ud-soft);border-radius:6px}.ud-feature{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.ud-feature small{display:block;font-size:12px;color:var(--ud-muted)}.ud-feature b{display:block;font-size:28px;line-height:1.2;font-weight:650}.ud-feature-note{background:var(--ud-soft);border-radius:6px;padding:8px 10px;font-size:13px;font-weight:600}.ud-chip{display:inline-flex;align-items:center;min-height:28px;background:var(--ud-primary-soft);color:var(--ud-primary);border-radius:7px;padding:0 9px;font-size:10.5px;font-weight:700}
.ud-donut-layout{display:grid;grid-template-columns:minmax(100px,166px) minmax(0,1fr);align-items:center;gap:16px;max-width:540px;width:100%}.ud-donut{width:100%;height:auto;max-height:166px;display:block}.ud-ring-base{stroke:var(--ud-soft)}.ud-ring,.ud-ring.is-purple{stroke:var(--ud-primary)}.ud-ring.is-green{stroke:var(--ud-green)}.ud-ring.is-amber{stroke:var(--ud-amber)}.ud-ring.is-red{stroke:var(--ud-red)}.ud-ring.is-blue{stroke:var(--ud-blue)}.ud-ring.is-slate{stroke:#94a3b8}.ud-ring-number{fill:var(--ud-text);font-size:24px;font-weight:650}.ud-ring-label{fill:var(--ud-muted);font-size:9px}.ud-legend{display:flex;flex-wrap:wrap;gap:6px 12px}.ud-legend>div{display:flex;flex:1 1 130px;align-items:center;gap:6px;font-size:12px}.ud-donut-legend{display:grid;gap:8px}.ud-legend span{flex:1;overflow-wrap:anywhere}.ud-legend i{flex:0 0 9px;height:9px;border-radius:2px}.ud-legend small{color:var(--ud-muted)}.ud-segments{display:flex;gap:1px;overflow:hidden;border-radius:5px;height:11px;background:var(--ud-soft)}.ud-segments i,.ud-legend i{background:var(--ud-primary);min-width:0}.ud-segments i{flex-basis:0}.ud-segments .is-green,.ud-legend .is-green,.ud-dist-track .is-green{background:var(--ud-green)}.ud-segments .is-amber,.ud-legend .is-amber,.ud-dist-track .is-amber{background:var(--ud-amber)}.ud-segments .is-blue,.ud-legend .is-blue,.ud-dist-track .is-blue{background:var(--ud-blue)}.ud-segments .is-red,.ud-legend .is-red,.ud-dist-track .is-red{background:var(--ud-red)}.ud-segments .is-slate,.ud-legend .is-slate,.ud-dist-track .is-slate{background:#94a3b8}
.ud-dist{width:100%;max-width:680px}.ud-dist-row{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px;line-height:1.3}.ud-dist-row span{overflow-wrap:anywhere}.ud-dist-row b{font-variant-numeric:tabular-nums}.ud-dist-track,.ud-progress{height:8px;border-radius:5px;background:var(--ud-soft);overflow:hidden}.ud-dist-track{margin:5px 0 8px}.ud-dist-track:last-child{margin-bottom:0}.ud-dist-track i,.ud-progress span{display:block;height:100%;background:var(--ud-primary);border-radius:5px}.ud-trend svg{width:100%;max-height:230px;display:block;overflow:visible}.ud-gridline{stroke:var(--ud-border);stroke-dasharray:3 4;stroke-width:.8}.ud-axis{fill:var(--ud-muted);font-size:10px}.ud-trend-line{stroke:var(--ud-primary);stroke-width:2.4;stroke-linecap:round}.ud-trend-point{fill:var(--ud-primary);stroke:var(--ud-bg);stroke-width:1.2}.ud-chart-values summary,.ud-quick-details summary{cursor:pointer;color:var(--ud-primary);font-size:12px;font-weight:600;min-height:28px;padding:7px 0}.ud-values{display:flex;flex-wrap:wrap;gap:8px 14px;font-size:11px;color:var(--ud-muted)}.ud-values b{color:var(--ud-text)}
.ud-table{width:100%;border-collapse:collapse;font-size:11.5px;table-layout:auto}.ud-table th,.ud-table td{padding:11px 14px;text-align:left;vertical-align:middle;border-bottom:1px solid var(--ud-border);overflow-wrap:anywhere}.ud-table th{background:var(--ud-soft);color:var(--ud-muted);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.03em}.ud-table tbody tr:hover{background:var(--ud-primary-soft)}.ud-table td:first-child{font-weight:700}.ud-table tr:last-child td{border-bottom:0}
.ud-request-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,2fr);gap:18px;align-items:start}.ud-request-chart,.ud-request-queue{display:grid;gap:10px;min-width:0}.ud-request-chart .ud-donut-layout{grid-template-columns:minmax(75px,125px) minmax(0,1fr);gap:10px}.ud-request-chart .ud-donut{max-height:125px}.ud-request-chart .ud-donut-legend>div{font-size:11px}.ud-request-queue{border-left:1px solid var(--ud-border);padding-left:16px}
.ud-pay-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:20px;align-items:start}.ud-pay-stack{display:grid;gap:10px;min-width:0}.ud-pay-hero{display:flex;flex-wrap:wrap;gap:12px 22px;align-items:end;background:var(--ud-soft);border-radius:7px;padding:14px}.ud-pay-hero>div{flex:1 1 140px}.ud-pay-hero small{display:block;color:var(--ud-muted);font-size:12px;margin-bottom:4px}.ud-pay-hero strong{font-size:20px;font-weight:650}.ud-pay-hero b{font-size:clamp(19px,2.3cqw,28px);font-weight:650;font-variant-numeric:tabular-nums;white-space:nowrap}.ud-pay-status>span{max-width:70%;overflow-wrap:normal;word-break:normal}.ud-pay-history .ud-dist-row{flex-wrap:wrap}.ud-pay-history .ud-dist-row b{white-space:nowrap}.ud-finance-row .ud-pay-hero>div{flex-basis:100%}
.ud-link,.ud-jump,.ud-action-row{display:flex;align-items:center;gap:7px;min-height:32px;font-size:12px;font-weight:650}.ud-link,.ud-jump{color:var(--ud-primary)!important}.ud-link svg,.ud-jump svg,.ud-action-row svg{width:14px;height:14px;flex:none;color:var(--ud-primary)}.ud-jump,.ud-action-row{border:0;background:transparent;cursor:pointer;text-align:left;width:100%;padding:7px 0}.ud-action-row{border-bottom:1px solid var(--ud-border);color:var(--ud-text);font-weight:500;min-height:36px;font-size:13px}.ud-action-row span{flex:1}.ud-action-row:last-child{border-bottom:0}.ud-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}.ud-actions a{flex:1 1 190px;display:grid;grid-template-columns:32px minmax(0,1fr) 14px;gap:8px;align-items:center;min-height:52px;padding:8px 10px;border:1px solid var(--ud-border);border-radius:7px}.ud-actions a svg:first-child{width:32px;height:32px;padding:7px;border-radius:7px;background:var(--ud-primary-soft);color:var(--ud-primary)}.ud-actions strong{display:block;font-size:12px}.ud-actions small{display:block;color:var(--ud-muted);font-size:11px;margin-top:3px}.ud-chevron{width:14px;height:14px;color:var(--ud-muted)}
/* Narrow desktop content (sidebar can reduce the available width). */
@container(max-width:950px){.ud-request-layout{grid-template-columns:1fr}.ud-request-queue{border-left:0;border-top:1px solid var(--ud-border);padding:12px 0 0}.ud-request-chart .ud-donut-layout{max-width:420px}}
@container(max-width:1250px){.ud-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@container(max-width:740px){.ud-columns>.ud-card{grid-column:1/-1}.ud-pay-grid{grid-template-columns:1fr}.ud-hero-copy{flex-basis:100%}.ud-filters{justify-content:flex-start}.ud-kpis{grid-template-columns:1fr}}
/* Mobile + phone shell — same Codes & Labels rhythm (metrics keep mini-bars). */
@media(max-width:767px){
.ud-root{padding:12px 14px calc(20px + env(safe-area-inset-bottom,0px));gap:12px;--ud-radius:10px}
.ud-hero{padding:16px;gap:12px;align-items:stretch;flex-direction:column;min-height:0}
.ud-hero-copy{flex:0 1 auto;align-items:flex-start;gap:12px}
.ud-hero .ud-icon{width:44px;height:44px;border-radius:10px;margin-top:2px}
.ud-hero .ud-icon svg{width:22px;height:22px}
.ud-hero h1{font-size:22px}
.ud-hero p{font-size:12px;margin-top:5px}
.ud-filters{width:100%;justify-content:flex-start}
.ud-filter-top{width:100%;flex-wrap:nowrap;gap:8px}
.ud-period-label{flex:1 1 auto;min-width:0;min-height:44px;padding:0 10px}
.ud-period-label select{flex:1;min-width:0;width:100%}
.ud-filter-top>.ud-btn{flex:0 0 auto;min-height:44px;padding:0 12px;white-space:nowrap}
.ud-btn{min-height:44px}
.ud-filters form{width:100%}
.ud-filters form label{flex:1 1 100px;min-width:0}
.ud-filters form input{width:100%;height:44px}
.ud-filters form .ud-btn{flex:1 1 100%}
.ud-tabs{gap:4px;padding:5px;overflow-x:auto;overflow-y:hidden;flex-wrap:nowrap;-webkit-overflow-scrolling:touch;scrollbar-width:none}
.ud-tabs::-webkit-scrollbar{display:none}
.ud-tabs button{flex:1 0 0;min-width:68px;flex-direction:column;gap:4px;padding:8px 4px;height:auto;min-height:54px;font-size:10.5px}
.ud-tabs button svg{width:18px;height:18px}
.ud-tab-long{display:none}
.ud-tab-short{display:inline}
.ud-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.ud-kpi{height:auto;min-height:78px;grid-template-columns:40px minmax(0,1fr) auto;padding:12px 14px;gap:10px}
.ud-kpi .ud-mini-bars{display:flex;height:32px}
.ud-kpi .ud-mini-bars i{width:4px}
.ud-kpi .ud-mini-bars i:nth-child(1){height:10px}
.ud-kpi .ud-mini-bars i:nth-child(2){height:16px}
.ud-kpi .ud-mini-bars i:nth-child(3){height:22px}
.ud-kpi .ud-mini-bars i:nth-child(4){height:30px}
.ud-kpi .ud-mini-bars i:nth-child(5){height:20px}
.ud-kpi>.ud-icon{width:40px;height:40px}
.ud-kpi>.ud-icon svg{width:19px;height:19px}
.ud-kpi-copy b{font-size:22px}
.ud-kpi-copy>span{font-size:11px}
.ud-kpi-copy small{font-size:10px}
.ud-panel,.ud-columns{gap:12px}
.ud-columns>.ud-card{grid-column:1/-1}
.ud-card-head{min-height:0;padding:12px 14px;gap:8px;align-items:flex-start;flex-wrap:wrap}
.ud-card-head h2{font-size:16px}
.ud-card-head p{font-size:11.5px}
.ud-card-body{padding:12px 14px 14px;gap:10px}
.ud-stat{flex-basis:90px;padding:8px}
.ud-stat strong{font-size:17px}
.ud-donut-layout{grid-template-columns:minmax(76px,125px) minmax(0,1fr);gap:12px}
.ud-donut{max-height:125px}
.ud-donut-legend>div{font-size:11px}
.ud-request-layout,.ud-pay-grid{grid-template-columns:1fr;gap:14px}
.ud-request-queue{border-left:0;border-top:1px solid var(--ud-border);padding:12px 0 0}
.ud-pay-hero b{font-size:23px}
.ud-table,.ud-table tbody{display:block;width:100%}
.ud-table thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
.ud-table tr{display:flex;flex-wrap:wrap;gap:6px 12px;padding:10px 0;border-bottom:1px solid var(--ud-border)}
.ud-table td{display:flex;flex:1 1 40%;flex-direction:column;padding:0;border:0;font-size:12px}
.ud-table td:first-child{flex-basis:100%;font-size:13px}
.ud-table td:not(:first-child):before{content:attr(data-label);font-size:10px;color:var(--ud-muted)}
.ud-action-row,.ud-link,.ud-jump,.ud-chart-values summary,.ud-quick-details summary{min-height:44px}
.ud-actions a{flex-basis:100%}
.ud-detail-layout,.ud-full-row .ud-objective-layout,.ud-pay-inline{grid-template-columns:1fr}
.ud-detail-layout>.ud-detail-side,.ud-full-row .ud-objective-layout>.ud-detail-side,.ud-pay-inline>.ud-pay-status-list{padding-left:0;border-left:0;border-top:1px solid var(--ud-border);padding-top:10px}
.ud-pay-inline>.ud-pay-hero,.ud-pay-inline>.ud-stats,.ud-pay-inline>.ud-pay-status-list{grid-column:auto;grid-row:auto}
.ud-pay-inline .ud-pay-hero>div,.ud-pay-inline .ud-pay-hero>div:last-child{flex-basis:100%}
}
/* Phone shell always mirrors narrow Codes & Labels (1-col metrics + mini-bars). */
html.hrms-phone-view .ud-root{padding:12px 14px calc(72px + env(safe-area-inset-bottom,0px));gap:12px;--ud-radius:10px}
html.hrms-phone-view .ud-hero{padding:16px;gap:12px;align-items:stretch;flex-direction:column;min-height:0}
html.hrms-phone-view .ud-hero-copy{flex:0 1 auto;align-items:flex-start;gap:12px}
html.hrms-phone-view .ud-hero .ud-icon{width:44px;height:44px;border-radius:10px;margin-top:2px}
html.hrms-phone-view .ud-hero .ud-icon svg{width:22px;height:22px}
html.hrms-phone-view .ud-hero h1{font-size:22px}
html.hrms-phone-view .ud-hero p{font-size:12px;margin-top:5px}
html.hrms-phone-view .ud-filters{width:100%;justify-content:flex-start}
html.hrms-phone-view .ud-filter-top{width:100%;flex-wrap:nowrap;gap:8px}
html.hrms-phone-view .ud-period-label{flex:1 1 auto;min-width:0;min-height:44px;padding:0 10px}
html.hrms-phone-view .ud-period-label select{flex:1;min-width:0;width:100%}
html.hrms-phone-view .ud-filter-top>.ud-btn{flex:0 0 auto;min-height:44px;padding:0 12px;white-space:nowrap}
html.hrms-phone-view .ud-btn{min-height:44px}
html.hrms-phone-view .ud-filters form{width:100%}
html.hrms-phone-view .ud-filters form label{flex:1 1 100px;min-width:0}
html.hrms-phone-view .ud-filters form input{width:100%;height:44px}
html.hrms-phone-view .ud-filters form .ud-btn{flex:1 1 100%}
html.hrms-phone-view .ud-tabs{gap:4px;padding:5px;overflow-x:auto;overflow-y:hidden;flex-wrap:nowrap;-webkit-overflow-scrolling:touch;scrollbar-width:none}
html.hrms-phone-view .ud-tabs::-webkit-scrollbar{display:none}
html.hrms-phone-view .ud-tabs button{flex:1 0 0;min-width:68px;flex-direction:column;gap:4px;padding:8px 4px;height:auto;min-height:54px;font-size:10.5px}
html.hrms-phone-view .ud-tabs button svg{width:18px;height:18px}
html.hrms-phone-view .ud-tab-long{display:none}
html.hrms-phone-view .ud-tab-short{display:inline}
html.hrms-phone-view .ud-kpis{grid-template-columns:1fr;gap:10px}
html.hrms-phone-view .ud-kpi{height:auto;min-height:78px;grid-template-columns:42px minmax(0,1fr) auto;padding:14px 16px;gap:12px}
html.hrms-phone-view .ud-kpi .ud-mini-bars{display:flex;height:34px}
html.hrms-phone-view .ud-kpi .ud-mini-bars i{width:5px}
html.hrms-phone-view .ud-kpi .ud-mini-bars i:nth-child(1){height:11px}
html.hrms-phone-view .ud-kpi .ud-mini-bars i:nth-child(2){height:17px}
html.hrms-phone-view .ud-kpi .ud-mini-bars i:nth-child(3){height:24px}
html.hrms-phone-view .ud-kpi .ud-mini-bars i:nth-child(4){height:32px}
html.hrms-phone-view .ud-kpi .ud-mini-bars i:nth-child(5){height:22px}
html.hrms-phone-view .ud-kpi>.ud-icon{width:42px;height:42px}
html.hrms-phone-view .ud-kpi>.ud-icon svg{width:20px;height:20px}
html.hrms-phone-view .ud-kpi-copy b{font-size:24px}
html.hrms-phone-view .ud-kpi-copy>span{font-size:11px}
html.hrms-phone-view .ud-kpi-copy small{font-size:10px}
html.hrms-phone-view .ud-panel,html.hrms-phone-view .ud-columns{gap:12px}
html.hrms-phone-view .ud-columns>.ud-card{grid-column:1/-1}
html.hrms-phone-view .ud-card-head{min-height:0;padding:12px 14px;gap:8px;align-items:flex-start;flex-wrap:wrap}
html.hrms-phone-view .ud-card-head h2{font-size:16px}
html.hrms-phone-view .ud-card-head p{font-size:11.5px}
html.hrms-phone-view .ud-card-body{padding:12px 14px 14px;gap:10px}
html.hrms-phone-view .ud-stat{flex-basis:90px;padding:8px}
html.hrms-phone-view .ud-stat strong{font-size:17px}
html.hrms-phone-view .ud-donut-layout{grid-template-columns:minmax(76px,125px) minmax(0,1fr);gap:12px}
html.hrms-phone-view .ud-donut{max-height:125px}
html.hrms-phone-view .ud-donut-legend>div{font-size:11px}
html.hrms-phone-view .ud-request-layout,html.hrms-phone-view .ud-pay-grid{grid-template-columns:1fr;gap:14px}
html.hrms-phone-view .ud-request-queue{border-left:0;border-top:1px solid var(--ud-border);padding:12px 0 0}
html.hrms-phone-view .ud-pay-hero b{font-size:23px}
html.hrms-phone-view .ud-table,html.hrms-phone-view .ud-table tbody{display:block;width:100%}
html.hrms-phone-view .ud-table thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
html.hrms-phone-view .ud-table tr{display:flex;flex-wrap:wrap;gap:6px 12px;padding:10px 0;border-bottom:1px solid var(--ud-border)}
html.hrms-phone-view .ud-table td{display:flex;flex:1 1 40%;flex-direction:column;padding:0;border:0;font-size:12px}
html.hrms-phone-view .ud-table td:first-child{flex-basis:100%;font-size:13px}
html.hrms-phone-view .ud-table td:not(:first-child):before{content:attr(data-label);font-size:10px;color:var(--ud-muted)}
html.hrms-phone-view .ud-action-row,html.hrms-phone-view .ud-link,html.hrms-phone-view .ud-jump,html.hrms-phone-view .ud-chart-values summary,html.hrms-phone-view .ud-quick-details summary{min-height:44px}
html.hrms-phone-view .ud-actions a{flex-basis:100%}
html.hrms-phone-view .ud-detail-layout,html.hrms-phone-view .ud-full-row .ud-objective-layout,html.hrms-phone-view .ud-pay-inline{grid-template-columns:1fr}
html.hrms-phone-view .ud-detail-layout>.ud-detail-side,html.hrms-phone-view .ud-full-row .ud-objective-layout>.ud-detail-side,html.hrms-phone-view .ud-pay-inline>.ud-pay-status-list{padding-left:0;border-left:0;border-top:1px solid var(--ud-border);padding-top:10px}
html.hrms-phone-view .ud-pay-inline>.ud-pay-hero,html.hrms-phone-view .ud-pay-inline>.ud-stats,html.hrms-phone-view .ud-pay-inline>.ud-pay-status-list{grid-column:auto;grid-row:auto}
html.hrms-phone-view .ud-pay-inline .ud-pay-hero>div,html.hrms-phone-view .ud-pay-inline .ud-pay-hero>div:last-child{flex-basis:100%}

@media(max-width:600px){
.ud-kpis{grid-template-columns:1fr}
.ud-kpi{grid-template-columns:42px minmax(0,1fr) auto;padding:14px 16px;gap:12px}
.ud-kpi>.ud-icon{width:42px;height:42px}
.ud-kpi>.ud-icon svg{width:20px;height:20px}
.ud-kpi-copy b{font-size:24px}
.ud-kpi .ud-mini-bars{height:34px}
.ud-kpi .ud-mini-bars i{width:5px}
.ud-filter-top{flex-wrap:wrap}
.ud-filter-top>.ud-btn{flex:1 1 auto}
}
@media(max-width:350px){
.ud-root,html.hrms-phone-view .ud-root{padding-left:10px;padding-right:10px}
.ud-kpi,html.hrms-phone-view .ud-kpi{grid-template-columns:36px minmax(0,1fr) auto;gap:8px;padding:12px}
.ud-kpi>.ud-icon,html.hrms-phone-view .ud-kpi>.ud-icon{width:36px;height:36px}
.ud-kpi-copy b,html.hrms-phone-view .ud-kpi-copy b{font-size:20px}
.ud-kpi .ud-mini-bars,html.hrms-phone-view .ud-kpi .ud-mini-bars{height:28px}
.ud-kpi .ud-mini-bars i,html.hrms-phone-view .ud-kpi .ud-mini-bars i{width:4px}
.ud-tabs button,html.hrms-phone-view .ud-tabs button{font-size:10px;min-width:60px}
.ud-donut-layout,html.hrms-phone-view .ud-donut-layout{grid-template-columns:minmax(72px,105px) minmax(0,1fr)}
.ud-pay-hero b,html.hrms-phone-view .ud-pay-hero b{font-size:21px}
}


/* Compact full-width analytical bands instead of mismatched recruitment/payroll cards. */
.ud-detail-layout,.ud-full-row .ud-objective-layout{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);gap:20px;align-items:start}
.ud-detail-main,.ud-detail-side{display:grid;gap:10px;min-width:0}.ud-detail-layout>.ud-detail-side,.ud-full-row .ud-objective-layout>.ud-detail-side{padding-left:16px;border-left:1px solid var(--ud-border)}
.ud-objective-layout{display:grid;gap:12px}.ud-pay-inline{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px 20px;align-items:start}.ud-pay-inline>.ud-pay-hero{grid-column:1;grid-row:1}.ud-pay-inline>.ud-stats{grid-column:1;grid-row:2}.ud-pay-inline>.ud-pay-status-list{grid-column:2;grid-row:1/span 2;padding-left:16px;border-left:1px solid var(--ud-border)}.ud-pay-inline>.ud-muted{grid-column:1/-1}.ud-pay-status-list{display:grid;gap:0}.ud-pay-status-list .ud-row{padding:9px 0}.ud-pay-inline .ud-pay-hero>div{flex-basis:145px}.ud-pay-inline .ud-pay-hero>div:last-child{flex-basis:210px}
@container(max-width:740px){.ud-detail-layout,.ud-full-row .ud-objective-layout,.ud-pay-inline{grid-template-columns:1fr}.ud-detail-layout>.ud-detail-side,.ud-full-row .ud-objective-layout>.ud-detail-side,.ud-pay-inline>.ud-pay-status-list{padding-left:0;border-left:0;border-top:1px solid var(--ud-border);padding-top:10px}.ud-pay-inline>.ud-pay-hero,.ud-pay-inline>.ud-stats,.ud-pay-inline>.ud-pay-status-list{grid-column:auto;grid-row:auto}}
</style>
<header class="ud-hero">
<div class="ud-hero-copy"><span class="ud-icon"><i data-lucide="layout-dashboard"></i></span><div><div class="ud-kicker">HRMS / <?= $e($scopes[$role] ?? 'Dashboard') ?></div><h1><?= $personal && $greetName !== '' ? $e($greet . ', ' . $greetName) : 'Dashboard' ?></h1><p><?= $personal ? $e('Your workspace · ' . ($d['today_label'] ?? $d['range_label'] ?? 'Today') . '. Processed attendance stays on this page, and self check-in appears only when today\'s attendance profile allows it.') : $e(($d['range_label'] ?? '') . ' · ' . ($d['scope']['label'] ?? 'Authorized scope') . '. Review workforce, requests and recorded performance in one place.') ?></p></div></div>
<div class="ud-filters" role="group" aria-label="Reporting period">
<div class="ud-filter-top"><label class="ud-period-label"><i data-lucide="calendar-days"></i><select data-ud-period aria-label="Reporting period">
<?php foreach (['today'=>'Today','week'=>'This week','month'=>'This month','custom'=>'Custom date range'] as $value=>$text): ?><option value="<?= $e($value) ?>" <?= $period===$value?'selected':'' ?>><?= $e($text) ?></option><?php endforeach; ?>
</select></label><button type="button" class="ud-btn" data-ud-refresh aria-label="Reload dashboard" title="Reload dashboard"><i data-lucide="refresh-cw"></i> Reload</button></div>
<form data-custom-range <?= $period==='custom'?'':'hidden' ?>>
<label>From<input required type="date" name="from" value="<?= $e($period === 'custom' ? ($d['period_start'] ?? '') : '') ?>" aria-label="From date"></label>
<label>To<input required type="date" name="to" value="<?= $e($period === 'custom' ? ($d['period_end'] ?? '') : '') ?>" aria-label="To date"></label>
<button type="submit" class="ud-btn primary">Apply range</button><small data-range-error role="alert"></small>
</form></div>
</header>
<?php if (!empty($d['error'])): ?><div class="ud-empty" role="alert"><?= $e($d['error']) ?></div><?php else: ?>
<?php if ($failed): ?><div class="ud-empty" role="status">Unavailable: <?= $e(implode(', ', $failed)) ?>. No substitute figures were added.</div><?php endif; ?>
<?php if ($kpis): ?><section class="ud-kpis" data-ud-shared-kpis aria-label="Key metrics"><?php foreach ($kpis as $k): $tone = preg_replace('/[^a-z]/', '', strtolower((string) ($k['tone'] ?? 'purple'))) ?: 'purple'; ?><article class="ud-kpi is-<?= $e($tone) ?>"><span class="ud-icon"><i data-lucide="<?= $e($k['icon'] ?? 'circle') ?>"></i></span><div class="ud-kpi-copy"><span><?= $e($k['label']) ?></span><b><?= $e($k['value']) ?></b><small><?= $e($k['note']) ?></small></div><span class="ud-mini-bars is-<?= $e($tone) ?>" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article><?php endforeach; ?></section><?php endif; ?>
<?php if (count($tabs)>1): ?>
<nav class="ud-tabs" aria-label="Dashboard sections">
<?php foreach ($tabs as $key=>$tab): ?><button type="button" data-ud-tab="<?= $e($key) ?>" aria-controls="ud-panel-<?= $e($key) ?>" aria-pressed="<?= $key==='overview'?'true':'false' ?>"><i data-lucide="<?= $e($tab[2]) ?>"></i><span class="ud-tab-long"><?= $e($tab[0]) ?></span><span class="ud-tab-short"><?= $e($tab[1]) ?></span></button><?php endforeach; ?>
</nav><?php endif; ?>
<?php foreach ($tabs as $key=>$tab): ?>
<section class="ud-panel" id="ud-panel-<?= $e($key) ?>" data-ud-panel="<?= $e($key) ?>" aria-label="<?= $e($tab[0]) ?>" <?= $key==='overview'?'':'hidden' ?>>
<?php $renderFlow($groups[$key]??[]); ?>
</section><?php endforeach; ?>
<?php endif; ?>
<script>
(function () {
  var root = document.querySelector('[data-hrms-dashboard]');
  if (!root || root.getAttribute('data-bound') === '1') return;
  root.setAttribute('data-bound', '1');
  function selectTab(key, persist) {
    var panels = Array.prototype.slice.call(root.querySelectorAll('[data-ud-panel]'));
    if (!panels.some(function(p){return p.getAttribute('data-ud-panel')===key;})) key='overview';
    panels.forEach(function(p){p.hidden=p.getAttribute('data-ud-panel')!==key;});
    root.querySelectorAll('[data-ud-tab]').forEach(function(b){b.setAttribute('aria-pressed',b.getAttribute('data-ud-tab')===key?'true':'false');});
    if (persist) {
      var url=new URL(window.location.href);
      if (key==='overview') url.searchParams.delete('dashboard_tab'); else url.searchParams.set('dashboard_tab',key);
      window.history.replaceState({},'',url);
    }
  }
  selectTab(new URL(window.location.href).searchParams.get('dashboard_tab')||'overview',false);
  root.addEventListener('click',function(event){
    var button=event.target.closest('[data-ud-tab],[data-ud-go]');
    if (!button) return;
    selectTab(button.getAttribute('data-ud-tab')||button.getAttribute('data-ud-go'),true);
    if (button.hasAttribute('data-ud-go')) { var active=root.querySelector('[data-ud-tab][aria-pressed="true"]'); if(active) active.focus(); }
    var content=document.getElementById('appContent'); if(content) content.scrollTop=0;
  });
  function go(period, from, to) {
    var url = new URL(window.location.href);
    url.searchParams.set('period', period);
    if (period === 'custom' && from && to) { url.searchParams.set('from', from); url.searchParams.set('to', to); }
    else { url.searchParams.delete('from'); url.searchParams.delete('to'); }
    window.history.replaceState({}, '', url);
    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') window.HRMS_ADMIN.renderCurrentRoute();
  }
  var refresh=root.querySelector('[data-ud-refresh]');
  if(refresh) refresh.addEventListener('click',function(){if(window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute==='function') window.HRMS_ADMIN.renderCurrentRoute();});
  var form=root.querySelector('[data-custom-range]'), select=root.querySelector('[data-ud-period]');
  if(select && form) select.addEventListener('change',function(){
    form.hidden=select.value!=='custom';
    if(select.value!=='custom') go(select.value); else form.elements.from.focus();
  });
  if(form) form.addEventListener('submit',function(event){
    event.preventDefault(); var from=form.elements.from.value,to=form.elements.to.value,error=form.querySelector('[data-range-error]');
    if(!from||!to||from>to||(Date.parse(to)-Date.parse(from))/86400000>31){error.textContent='Choose an ordered range of at most 31 days apart.';return;}
    error.textContent=''; go('custom',from,to);
  });
  if (root.classList.contains('is-employee') && window.HRMSSelfAttendance) window.HRMSSelfAttendance.attach(root);
})();
</script>
</section>
