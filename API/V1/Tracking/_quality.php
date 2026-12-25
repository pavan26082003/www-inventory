<?php
declare(strict_types=1);
/* Pure shared processing. Legacy server/session wall times are Asia/Kolkata.
 * Historical native_gps wall times in the Dec 7 export are UTC. Raw rows remain unchanged. */
function trkv2_parse(string $value, string $zone): ?DateTimeImmutable {
    $value = trim($value);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})?$/D', $value)) return null;
    try {
        $d = new DateTimeImmutable($value, new DateTimeZone($zone));
        $errors = DateTimeImmutable::getLastErrors();
        if (is_array($errors) && ($errors['warning_count'] || $errors['error_count'])) return null;
        return $d;
    } catch (Throwable $e) { return null; }
}
function trkv2_time(string $value, string $provider): ?DateTimeImmutable {
    return trkv2_parse($value, $provider === 'native_gps' ? 'UTC' : 'Asia/Kolkata');
}
function trkv2_wall(DateTimeImmutable $d): string { return $d->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('Y-m-d H:i:s'); }
function trkv2_utc(DateTimeImmutable $d): string { return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'); }
function trkv2_epoch(string $value): ?int { $d = trkv2_parse($value, 'Asia/Kolkata'); return $d ? $d->getTimestamp() : null; }
function trkv2_distance(array $a, array $b): float {
    $lat = deg2rad((float)$a['latitude']); $lat2 = deg2rad((float)$b['latitude']);
    $x = sin(($lat2-$lat)/2)**2 + cos($lat)*cos($lat2)*sin(deg2rad((float)$b['longitude']-(float)$a['longitude'])/2)**2;
    return 6371000 * 2 * asin(sqrt(max(0,min(1,$x))));
}
function trkv2_route(array $rows, array $session): array {
    $start = trkv2_epoch((string)($session['started_at'] ?? ''));
    $end = trkv2_epoch((string)($session['ended_at'] ?? ''));
    $raw = []; $eligible = []; $excluded = []; $previous = null; $distance = 0.0; $unverified = 0.0; $segments = []; $segment = []; $gaps = [];
    foreach ($rows as $p) {
        $d = !empty($p['captured_at_utc']) ? trkv2_parse((string)$p['captured_at_utc'],'UTC') : trkv2_time((string)($p['captured_at_device'] ?? ''),(string)($p['provider'] ?? ''));
        $p['original_captured_at_device'] = $p['captured_at_device'] ?? null;
        $p['capture_epoch'] = $d ? $d->getTimestamp() : null;
        if ($d) { $p['captured_at_device'] = trkv2_wall($d); $p['captured_at_utc'] = trkv2_utc($d); }
        $raw[] = $p;
    }
    usort($raw, function($a,$b) { return (($a['capture_epoch'] ?? PHP_INT_MAX) <=> ($b['capture_epoch'] ?? PHP_INT_MAX)) ?: ((int)$a['id'] <=> (int)$b['id']); });
    foreach ($raw as $p) {
        $ts = $p['capture_epoch']; $acc = $p['accuracy_meters'] ?? null; $reason = null;
        if ($ts === null || ($start !== null && $ts < $start-10) || ($end !== null && $ts > $end+10)) $reason = 'outside_session_or_invalid_time';
        elseif (!is_numeric($p['latitude'] ?? null) || !is_numeric($p['longitude'] ?? null) || abs((float)$p['latitude'])>90 || abs((float)$p['longitude'])>180 || ((float)$p['latitude']==0 && (float)$p['longitude']==0)) $reason = 'invalid_coordinates';
        elseif (!in_array((string)($p['validation_status'] ?? ''),['valid',''],true) || !empty($p['is_mock_location']) || ($acc !== null && (!is_numeric($acc) || $acc<0 || $acc>100))) $reason = 'low_confidence';
        if ($reason) { $excluded[] = ['id'=>$p['id'],'reason'=>$reason]; continue; }
        $break = false; $stepDistance = 0.0;
        if ($previous !== null) {
            $dt = $ts-$previous['capture_epoch']; $m = trkv2_distance($previous,$p);
            if ($dt<=2 && $m<=10) { $excluded[]=['id'=>$p['id'],'reason'=>'near_duplicate']; continue; }
            if ($dt<=0 || $dt>120 || ($dt>0 && $m/$dt>55)) {
                $break=true; $unverified+=$m; $gaps[]=['from_id'=>$previous['id'],'to_id'=>$p['id'],'seconds'=>$dt,'displacement_meters'=>round($m,2),'reason'=>$dt>120?'capture_gap':'implausible_speed_or_order'];
            } else {
                // Suppress only small shifts within reported uncertainty at two near-stationary fixes.
                $stationary = isset($previous['speed_mps'],$p['speed_mps']) && (float)$previous['speed_mps']<=0.5 && (float)$p['speed_mps']<=0.5;
                if (!$stationary || $m>min(30,max(5,(float)($previous['accuracy_meters']??0),(float)($acc??0)))) $stepDistance = $m;
            }
        }
        if ($break && $segment) { $segments[]=$segment; $segment=[]; }
        $distance += $stepDistance; $p['route_break_before']=$break; $p['route_step_meters']=round($stepDistance,2); $p['route_cumulative_meters']=round($distance,2); $eligible[]=$p; $segment[]=$p; $previous=$p;
    }
    if ($segment) $segments[]=$segment;
    return ['points'=>$eligible,'segments'=>$segments,'excluded'=>$excluded,'gaps'=>$gaps,'raw_count'=>count($rows),'distance_meters'=>round($distance,2),'unverified_displacement_meters'=>round($unverified,2),'processing_version'=>'v2.1'];
}
