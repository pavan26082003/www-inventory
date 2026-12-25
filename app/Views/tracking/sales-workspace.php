<?php
/** Shared Tracking presentation. Include only from an already authorized Sales page. */
$trackingContext = isset($trackingContext) && $trackingContext === 'hrms' ? 'hrms' : 'sales';
$trackingSourceModule = isset($trackingSourceModule) ? (string) $trackingSourceModule : ($trackingContext === 'hrms' ? 'hrms' : 'crm');
$trackingSessionId = isset($trackingSessionId) ? max(0, (int) $trackingSessionId) : 0;
$trackingApiBase = isset($trackingApiBase) ? (string) $trackingApiBase : '/API/V1/Tracking';
?>
<section class="tui" id="trackingSalesUI"
  data-source="<?= esc($trackingContext) ?>"
  data-module="<?= esc($trackingSourceModule) ?>"
  data-api="<?= esc($trackingApiBase, 'attr') ?>"
  data-session-id="<?= $trackingSessionId ?>">
  <div class="tui-head">
    <div>
      <span class="tui-eyebrow">LIVE TRACKING</span>
      <h1>Live Tracking</h1>
      <p>Current employee locations and active sessions</p>
    </div>
    <button type="button" class="tui-btn tui-primary" data-action="refresh">Refresh</button>
  </div>
  <nav class="tui-tabs" aria-label="Tracking sections">
    <button type="button" class="active" data-tab="live">Live Tracking</button>
    <button type="button" data-tab="history">Session History</button>
    <button type="button" data-tab="warnings">Warnings</button>
    <button type="button" data-tab="settings">Display Settings</button>
  </nav>
  <div class="tui-status" role="status" aria-live="polite">Ready to load authorized tracking data.</div>
  <div class="tui-stats">
    <div><span>Active sessions</span><b id="tuiActive">—</b></div>
    <div><span>Reporting recently</span><b id="tuiRecent">—</b></div>
    <div><span>Stale or offline</span><b id="tuiStale">—</b></div>
    <div><span>Known events</span><b id="tuiEvents">—</b></div>
  </div>
  <div class="tui-pane active" data-pane="live">
    <div class="tui-layout">
      <aside class="tui-card tui-side">
        <div class="tui-cardhead"><h2>Team sessions</h2><span>Scoped by Tracking API</span></div>
        <label class="tui-label" for="tuiSearch">Search sessions</label>
        <input id="tuiSearch" placeholder="Session / employee / reference" autocomplete="off">
        <div id="tuiSessionList" class="tui-items"><p class="tui-empty">Loading sessions…</p></div>
        <div class="tui-person" id="tuiPerson"><p>Select a session to see who is reporting.</p></div>
      </aside>
      <div class="tui-card tui-mapcard">
        <div class="tui-cardhead">
          <h2>Live route map</h2>
          <span>
            <button type="button" class="tui-btn" data-action="fit">Fit route</button>
            <button type="button" class="tui-btn" data-action="refresh-route">Refresh route</button>
          </span>
        </div>
        <div id="tuiMap" class="tui-map" aria-label="Tracking map"></div>
        <p class="tui-cap" id="tuiCap" hidden></p>
        <div class="tui-mapfoot">
          <span class="tui-dot green"></span>Start
          <span class="tui-dot amber"></span>Route gap
          <span class="tui-dot blue"></span>Latest position
          <span id="tuiDistance">Distance comes from the Tracking response when that field is present.</span>
        </div>
      </div>
    </div>
  </div>
  <div class="tui-pane" data-pane="history">
    <div class="tui-card">
      <div class="tui-cardhead"><h2>Session History</h2><span id="tuiRouteCount">Available previous sessions</span></div>
      <p class="tui-note">Open a current session from Live Tracking, or a visit that already has a Tracking session. Tracking can load that session’s GPS history, including a completed session when you already have its id. It does not provide a list of every stopped session. Field Reports lists sales visits and proofs separately, so the two screens are not combined.</p>
      <div class="tui-tablewrap">
        <table>
          <thead><tr><th>#</th><th>GPS time</th><th>Latitude</th><th>Longitude</th><th>Accuracy</th><th>Speed</th><th>Continuity</th></tr></thead>
          <tbody id="tuiPoints"><tr><td colspan="7">Select a session on the Live Tracking tab.</td></tr></tbody>
        </table>
      </div>
    </div>
    <div class="tui-card" style="margin-top:14px">
      <div class="tui-cardhead"><h2>Proof of work</h2><span>Files returned with the Tracking route</span></div>
      <div id="tuiProofs" class="tui-items"><p class="tui-empty">Select a session to see proofs returned by Tracking.</p></div>
    </div>
  </div>
  <div class="tui-pane" data-pane="warnings">
    <div class="tui-card">
      <div class="tui-cardhead"><h2>Warnings</h2><span>Existing tracking events</span></div>
      <p class="tui-note">This list shows events already stored for the opened session. Stationary warning configuration is saved but monitoring is not active yet.</p>
      <div id="tuiWarnings" class="tui-items"><p class="tui-empty">Select a session to view existing tracking events.</p></div>
    </div>
  </div>
  <div class="tui-pane" data-pane="settings">
    <div class="tui-card tui-settings">
      <div class="tui-cardhead"><h2>Map display preferences</h2><span>Saved with Sales settings when you are allowed to manage them</span></div>
      <label>Refresh interval
        <select id="tuiRefreshInterval">
          <option value="0">Manual</option>
          <option value="15000">15 seconds</option>
          <option value="30000" selected>30 seconds</option>
          <option value="60000">60 seconds</option>
        </select>
      </label>
      <label>GPS route gap threshold
        <select id="tuiGap">
          <option value="120">2 minutes</option>
          <option value="300" selected>5 minutes</option>
          <option value="600">10 minutes</option>
        </select>
      </label>
      <p class="tui-note">Refresh interval and route-gap threshold change only how this screen draws a route. They do not change stored GPS points or Tracking distance.</p>
      <p class="tui-note" id="tuiSettingsNote" hidden></p>
      <div class="tui-disabled"><strong>Stationary warning configuration is saved but monitoring is not active yet.</strong> Desired rules are stored in Sales settings. This screen does not watch GPS, create warnings, or notify managers.</div>
    </div>
  </div>
</section>
