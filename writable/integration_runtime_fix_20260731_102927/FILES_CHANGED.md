# Files Changed

## Configuration and bootstrap

- `app/Config/App.php` — CLI-safe base URL fallback.
- `app/Config/Database.php` — authoritative `procurement` group.
- `app/Config/Procurement_Database.php` — compatibility adapter to the group.
- `app/Config/Procurement_Native_Database.php` — uses the same group configuration.
- `app/Config/ErpIntegration.php` — safe integration policy and replay guards.
- `app/Config/ProcurementRoutes.php` — DB-backed health alias.
- `app/Config/FinanceRoutes.php` — singular Finance API namespace.
- `spark` — CodeIgniter CLI front controller.

## Finance API

All 30 PHP files under `API/V1/finance/` were changed from `APIs\V1\finance` to `Api\V1\finance`. `FinanceResourceApiController.php` also received the inherited-method signature correction, and the health controller path label was corrected.

## Procurement runtime

- `app/Controllers/Procurement/ProcurementController.php`
- `app/Models/Procurement/ProcurementBaseModel.php`
- `app/Models/Procurement/ProcurementWorkflowBaseModel.php`
- `app/Models/Procurement/ProcurementErpCoreModel.php`
- `app/Models/Procurement/ProcurementIncomingModel.php`
- `app/Models/Procurement/ProcurementReturnModel.php`
- `app/Models/Procurement/ProcurementSettingsModel.php`
- `app/Models/Procurement/ProcurementIntegrationModel.php`
- `app/Models/Procurement/ProcurementItemReferenceModel.php` (new)
- `app/Services/Procurement/ProcurementRuntimeDiagnosticService.php` (new)
- `app/Services/Procurement/ProcurementPaymentMirConsumerService.php`
- `app/Services/Procurement/ProcurementItemMirConsumerService.php`

## Finance/integration runtime

- `app/Services/finance/FinanceItemMirConsumerService.php`
- `app/Services/finance/FinanceModuleErpBridgeService.php`
- `app/Services/Integration/IntegrationMessageConsumerInterface.php` (new)
- `app/Services/Integration/IntegrationConsumerRegistry.php` (new)
- `app/Services/Integration/IntegrationPermanentException.php` (new)
- `app/Services/Integration/IntegrationTransientException.php` (new)
- `app/Services/Integration/InventoryModuleApiClient.php` — clear runtime errors for missing/invalid API URL or key.
- `app/Services/Integration/IntegrationRuntimeStore.php` (new)
- `app/Services/Integration/IntegrationConsumerWorker.php` (new)
- `app/Services/Integration/ModuleIntegrationDiagnosticService.php` (new)
- `app/Services/Integration/Consumers/ProcurementPaymentMessageConsumer.php` (new)
- `app/Services/Integration/Consumers/ProcurementItemMessageConsumer.php` (new)
- `app/Services/Integration/Consumers/FinanceInboundMessageConsumer.php` (new)
- `app/Commands/IntegrationsConsume.php` (new)
- `app/Commands/IntegrationsDiagnose.php` (new)

## SQL and validation

- `database/integration_runtime_foundation/01-precheck.sql` (new)
- `database/integration_runtime_foundation/02-apply.sql` (new)
- `database/integration_runtime_foundation/03-verify.sql` (new)
- `database/integration_runtime_foundation/04-rollback.sql` (new)
- `tests/integration_runtime/validate_runtime_foundation.php` (new)
- `tests/integration_runtime/generate_reconciliation_reports.php` (new)

Inventory stock, voucher, balance, ledger, reservation, inbound, outbound, PRN, replacement and return algorithms were not modified.
