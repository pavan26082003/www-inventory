<?php
/** Field Operations V1 — map-first assignment composer. Reuses existing single-employee/destination save contract. */
?>
<section class="fieldops-panel foa-composer-panel" data-fieldops-panel="newassignment" aria-label="New field assignment">
<?php if ($canCreateAssignments): ?>
<div class="foa-composer" data-foa-composer>
  <form class="foa-compose-form" data-fieldops-form="assignment" data-foa-form novalidate>
    <input type="hidden" name="assignment_start_date" value="<?= date('Y-m-d'); ?>">
    <input type="hidden" name="expected_start_at" value="">
    <input type="hidden" name="expected_end_at" value="">
    <input type="hidden" name="status" value="assigned">
    <input type="hidden" name="assignment_source" value="manager">
    <input type="hidden" name="branch_id" value="<?= hrms_field_e($config['context']['branch_id'] ?? ''); ?>">
    <nav class="foa-stepper" data-foa-stepper aria-label="Assignment progress"></nav>
    <div class="foa-workspace" data-foa-compose data-foa-stage="details">
      <aside class="foa-details" aria-label="Assignment details" data-foa-details>
        <div class="foa-details-head">
          <span class="foa-head-icon"><i data-lucide="clipboard-list"></i></span>
          <div><h3 data-foa-stage-title>Assignment Details</h3><p data-foa-stage-description>Set the work information and employee.</p></div>
        </div>
        <div class="foa-detail-scroll" id="foaAssignmentDetailsFields">
          <section class="foa-section" data-foa-part="work">
          <div class="foa-group-title"><i data-lucide="briefcase-business"></i> Work Information</div>
          <div class="foa-input-block"><label for="foac-title">Assignment Title <em>*</em></label><input id="foac-title" name="title" maxlength="180" required placeholder="Site inspection – HITEC City"></div>
          <div class="foa-two-cols">
            <div class="foa-input-block"><label for="foac-type">Work Type</label><select id="foac-type" name="work_type_id"><option value="">General</option><?php foreach ($workTypes as $type): ?><option value="<?= (int) ($type['id'] ?? 0); ?>"><?= hrms_field_e($type['type_name'] ?? 'Work type'); ?></option><?php endforeach; ?></select></div>
            <div class="foa-input-block"><label for="foac-priority">Priority</label><select id="foac-priority" name="priority"><option value="normal">Medium</option><option value="high">High</option><option value="urgent">Urgent</option><option value="low">Low</option></select></div>
          </div>
          </section>
          <section class="foa-section" data-foa-part="people">
          <div class="foa-group-title"><i data-lucide="users"></i> People</div>
          <div class="foa-input-block"><label for="foac-employee">Assign Employee <em>*</em></label><select id="foac-employee" name="employee_user_id" required><option value="">Select an eligible field employee</option><?php foreach ($fieldEmployees as $emp): $employeeName=trim((string)($emp['display_name'] ?? 'Employee')); $employeeCode=trim((string)($emp['employee_code'] ?? '')); ?><option value="<?= (int) ($emp['id'] ?? 0); ?>"><?= hrms_field_e($employeeName . ($employeeCode ? ' · ' . $employeeCode : '')); ?></option><?php endforeach; ?></select><?php if (empty($fieldEmployees)): ?><small class="foa-warning">No Field Operations-enabled employees in the authorized scope. Check Field Operations Settings and brand/branch access.</small><?php else: ?><small>Only employees eligible under the current V1 policy are selectable.</small><?php endif; ?></div>
          <div class="foa-input-block"><label for="foac-manager">Reporting Manager</label><select id="foac-manager" name="manager_user_id"><option value="">Use existing HRMS policy</option><?php foreach ($managers as $mgr): ?><option value="<?= (int) ($mgr['id'] ?? 0); ?>"><?= hrms_field_e($mgr['display_name'] ?? 'Manager'); ?></option><?php endforeach; ?></select></div>
          </section>
          <section class="foa-section" data-foa-part="site">
          <div class="foa-group-title"><i data-lucide="map-pin"></i> Client &amp; Site</div>
          <div class="foa-input-block"><label for="foac-client">Client / Customer</label><input id="foac-client" name="client_name" maxlength="180" placeholder="Optional client name"></div>
          <div class="foa-input-block"><label for="foac-site">Site Name <em>*</em></label><input id="foac-site" name="site_name" maxlength="180" required placeholder="Site, branch or work location"></div>
          <div class="foa-address-strip"><label for="foac-address">Destination Address <em>*</em></label><textarea id="foac-address" name="destination_address" data-fieldops-destination-address rows="2" placeholder="Address / building entrance / gate instructions"></textarea></div>
          </section>
          <section class="foa-section" data-foa-part="schedule">
          <div class="foa-group-title"><i data-lucide="calendar-clock"></i> Schedule</div>
          <div class="foa-two-cols"><div class="foa-input-block"><label for="foac-date">Start Date <em>*</em></label><input id="foac-date" name="assignment_date" type="date" value="<?= date('Y-m-d'); ?>" required></div><div class="foa-input-block"><label for="foac-enddate">End Date <em>*</em></label><input id="foac-enddate" name="assignment_end_date" type="date" value="<?= date('Y-m-d'); ?>" required></div></div>
          <div class="foa-two-cols"><div class="foa-input-block"><label for="foac-start">Start Time <em>*</em></label><input id="foac-start" type="time" data-foa-start-time value="09:00" required></div><div class="foa-input-block"><label for="foac-end">End Time <em>*</em></label><input id="foac-end" type="time" data-foa-end-time value="17:00" required></div></div>
          </section>
          <section class="foa-section" data-foa-part="rules">
          <details class="foa-more-details" open><summary><i data-lucide="sliders-horizontal"></i> More Details &amp; Work Rules <i data-lucide="chevron-down"></i></summary>
            <div class="foa-extra-fields"><div class="foa-input-block"><label for="foac-instructions">Instructions / Notes</label><textarea id="foac-instructions" name="instructions" rows="3" placeholder="Scope of work, entry information, instructions"></textarea></div>
            <div class="foa-input-block"><label for="foac-checklist">Employee Checklist</label><textarea id="foac-checklist" name="checklist" rows="2" placeholder="One checklist item per line"></textarea></div>
            <div class="foa-input-block"><label for="foac-radius">Geofence Radius (metres)</label><input id="foac-radius" name="destination_radius_meters" type="number" min="10" max="5000" value="100"></div>
            <div class="foa-requirements"><label><input name="tracking_required" type="checkbox" value="1" checked> Tracking required</label><label><input name="proof_required" type="checkbox" value="1" checked> Proof required</label><label><input name="geofence_required" type="checkbox" value="1" checked> Geofence required</label><label><input name="manager_review_required" type="checkbox" value="1" checked> Manager review required</label></div>
            <div class="foa-advanced-coordinates"><div class="foa-input-block"><label for="foac-lat">Latitude</label><input id="foac-lat" name="destination_lat" data-fieldops-destination-lat inputmode="decimal" placeholder="Set using map"></div><div class="foa-input-block"><label for="foac-lng">Longitude</label><input id="foac-lng" name="destination_lng" data-fieldops-destination-lng inputmode="decimal" placeholder="Set using map"></div></div>
            </div>
          </details>
          </section>
        </div>
      </aside>
      <div class="foa-map-column">
        <div class="fieldops-location-picker foa-location-picker" data-fieldops-location-picker>
          <div class="foa-map-searchbar fieldops-location-search-row">
            <div class="fieldops-field"><label for="foac-location">Find Destination</label><input id="foac-location" type="search" data-fieldops-location-query placeholder="Search location..." autocomplete="off"></div>
            <button type="button" class="fieldops-btn foa-map-searchbtn" data-fieldops-location-search><i data-lucide="search"></i><span>Search</span></button>
            <button type="button" class="fieldops-btn foa-map-searchbtn" data-fieldops-map-refresh aria-label="Refresh map" title="Refresh map"><i data-lucide="refresh-cw"></i><span>Refresh map</span></button>
          </div>
          <div class="fieldops-location-grid foa-location-grid">
            <div class="fieldops-location-map foa-map-canvas" id="fieldopsDestinationPickerMapPage" data-fieldops-destination-map role="application" aria-label="Interactive destination map"></div>
            <div class="fieldops-location-results foa-search-results" data-fieldops-location-results aria-live="polite"><div class="fieldops-empty">Search for a destination to see matching places.</div></div>
          </div>
          <div class="fieldops-location-selected foa-place-info" data-fieldops-location-selected aria-live="polite"><div><strong>No destination selected</strong><span>Search a place, click the map, or drag the pin to select a precise destination.</span></div><span class="fieldops-badge neutral">Map Picker</span></div>

          <div class="foa-map-hint"><i data-lucide="mouse-pointer-2"></i> Click the map or drag the pin to set the exact location; only one destination is supported in V1.</div>
        </div>
      </div>
    </div>
    <section class="foa-confirmation" data-foa-review hidden aria-label="Review assignment before creating">
      <header class="foa-review-header"><span class="foa-head-icon"><i data-lucide="clipboard-check"></i></span><div><h3>Review &amp; Assign</h3><p>Confirm the selected employee, exact location and schedule before creating the assignment.</p></div></header>
      <div class="foa-review-contents" data-foa-review-grid></div>
      <div class="foa-final-note"><i data-lucide="shield-check"></i><span>The assignment will be created using the existing authorized V1 API. Tracking starts only when the employee begins an authorized work session.</span></div>
    </section>
    <div class="foa-error" data-foa-errors role="alert" hidden></div>
    <footer class="foa-bottom-bar">
      <div class="foa-bottom-message"><i data-lucide="info"></i><span data-foa-help>Step 1 · Assignment essentials</span></div>
      <div class="foa-bottom-actions"><span data-foa-draft-state class="foa-draft-state"></span><a class="fieldops-btn foa-cancel" href="#field-operations-field-work" data-route="field-operations-field-work" data-foa-cancel>Cancel</a><button type="button" class="fieldops-btn" data-foa-save-draft><i data-lucide="save"></i>Save Local Draft</button><button type="button" class="fieldops-btn" data-foa-back hidden><i data-lucide="arrow-left"></i>Back</button><button type="button" class="fieldops-btn primary" data-foa-next>Next<i data-lucide="arrow-right"></i></button><button type="submit" class="fieldops-btn primary" data-foa-submit hidden><i data-lucide="check-circle"></i>Assign Employee</button></div>
    </footer>
  </form>
</div>
<?php else: ?>
<div class="fwr-empty"><strong>Assignment creation unavailable</strong><p>You do not have permission to create field assignments.</p><a class="fieldops-btn" href="#field-operations-field-work" data-route="field-operations-field-work">Back to Field Work</a></div>
<?php endif; ?>
</section>
