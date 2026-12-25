/**
 * AMS status vocabulary helpers — professional labels for chips and filters.
 * Normalizes internal compatibility phrases before they reach user-facing copy.
 */
(function () {
  'use strict';

  const TITLE_CASE = (value) => String(value || '')
    .replace(/[_-]+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
    .replace(/\b\w/g, (c) => c.toUpperCase());

  const STATUS_LABELS = {
    draft: 'Draft',
    reported: 'Reported',
    submitted: 'Submitted',
    pending: 'Pending Review',
    pending_review: 'Pending Review',
    under_review: 'Pending Review',
    in_review: 'Pending Review',
    awaiting_approval: 'Awaiting Approval',
    awaiting_finance: 'Awaiting Finance',
    finance_pending: 'Awaiting Finance',
    ready_to_send: 'Ready to Send',
    sent: 'Sent to Finance',
    department_approved: 'Recorded',
    approved: 'Approved',
    finance_approved: 'Finance Approved',
    approved_in_ams: 'Approved in Asset Management',
    acknowledged: 'Acknowledged',
    payment_completed: 'Payment Completed',
    investigation_in_progress: 'Investigation In Progress',
    more_info_required: 'More Information Required',
    action_required: 'Action Required',
    resolution_in_progress: 'Resolution In Progress',
    disposal_in_progress: 'Disposal In Progress',
    resolved: 'Resolved',
    closed: 'Closed',
    completed: 'Completed',
    rejected: 'Rejected',
    cancelled: 'Cancelled',
    correction_required: 'Correction Required',
    reopened: 'Reopened',
    not_required: 'Not Required',
    not_started: 'Not Started',
    none: 'Not Required',
    confirmed: 'Confirmed',
    scheduled: 'Scheduled',
    in_progress: 'In Progress',
    findings_review: 'Findings Review',
    available: 'Available',
    assigned: 'Assigned',
    in_service: 'In Service',
    retired: 'Retired',
    disposed: 'Disposed',
  };

  const TONE = {
    success: ['approved', 'finance_approved', 'approved_in_ams', 'completed', 'resolved', 'closed', 'confirmed', 'payment_completed', 'available', 'acknowledged'],
    warning: ['pending', 'pending_review', 'under_review', 'in_review', 'awaiting_finance', 'finance_pending', 'awaiting_approval', 'investigation_in_progress', 'more_info_required', 'action_required', 'resolution_in_progress', 'disposal_in_progress', 'ready_to_send', 'sent', 'in_progress', 'scheduled', 'findings_review', 'reopened', 'correction_required'],
    danger: ['rejected', 'cancelled', 'disposed'],
    info: ['reported', 'submitted', 'draft', 'not_started', 'assigned', 'in_service'],
  };

  function normalize(code) {
    return String(code == null ? '' : code).trim().toLowerCase().replace(/\s+/g, '_');
  }

  function label(code, fallback) {
    const key = normalize(code);
    if (!key) return fallback || '—';
    if (STATUS_LABELS[key]) return STATUS_LABELS[key];
    const raw = String(fallback || code || '');
    if (/temporary|bridge|legacy/i.test(raw)) {
      return TITLE_CASE(raw.replace(/temporary|bridge|legacy/gi, '').trim()) || 'In Progress';
    }
    return TITLE_CASE(raw);
  }

  function tone(code) {
    const key = normalize(code);
    if (TONE.success.indexOf(key) >= 0) return 'success';
    if (TONE.warning.indexOf(key) >= 0) return 'warning';
    if (TONE.danger.indexOf(key) >= 0) return 'danger';
    if (TONE.info.indexOf(key) >= 0) return 'info';
    return 'neutral';
  }

  function chipClass(code) {
    const t = tone(code);
    return t === 'neutral' ? 'ams-chip' : `ams-chip ${t}`;
  }

  function financeLabel(code, hasFinance) {
    const key = normalize(code);
    if (key === 'pending' || key === 'finance_pending' || key === 'awaiting_finance' || key === 'sent' || key === 'not_sent') {
      return hasFinance === false ? 'Accounting Confirmation Required' : (key === 'sent' ? 'Sent to Finance' : 'Waiting for Finance');
    }
    if (key === 'confirmed' || key === 'approved' || key === 'finance_approved') {
      return hasFinance === false ? 'Accounting Confirmed' : (key === 'confirmed' ? 'Finance Confirmed' : 'Finance Approved');
    }
    if (key === 'department_approved') {
      return hasFinance === false ? 'Payment Recorded' : 'Sent to Finance';
    }
    return label(code);
  }

  window.AMSStatus = {
    label,
    tone,
    chipClass,
    financeLabel,
    map: STATUS_LABELS,
  };
})();
