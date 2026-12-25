# Repairs & Renewals

Backup: `writable/backup/repairs-renewals-20260728-112720`

## Flows
- **Physical:** Staff/Lead request → Admin approve/schedule/service → complete & return (`returned_to_service`) → Staff ack or reopen.
- **Digital:** Staff/Lead request (non-auto only) → Admin → Finance → attach receipt to same Finance Request → update same asset dates → Staff confirm access. Auto-renew → Admin monitor only. No vendor/RFQ/PO/GRN/PRN.

## SQL
None required unless `amserp_renewal_requests.status` is a strict ENUM — then widen to `VARCHAR(64)`.

## Tabs
Physical Repairs · Digital Renewals · Awaiting Acknowledgment · History
