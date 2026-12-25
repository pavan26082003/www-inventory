<?php

namespace APIs\V1\dms;

/**
 * Confidential vault API (PIN + vault document membership).
 * Data access lives here — UI/modules must call these endpoints, not query DB.
 * PHP 7.4 compatible.
 */
class DmsVaultApiController extends DmsBaseApiController
{
    public function status()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsLogin();
            if ($denied !== null) {
                return $denied;
            }
            return $this->jsonSuccess($this->vaultStatusPayload(), 200, 'Vault status loaded.');
        });
    }

    public function setPin()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsLogin();
            if ($denied !== null) {
                return $denied;
            }

            $payload = $this->collectPayload();
            $pin = trim((string) ($payload['pin'] ?? ''));
            $current = trim((string) ($payload['current_pin'] ?? ''));
            $result = $this->setConfidentialVaultPin($pin, $current);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to save vault password.'), 400);
            }
            return $this->jsonSuccess($this->vaultStatusPayload(), 200, (string) ($result['message'] ?? 'Vault password saved.'));
        });
    }

    public function verify()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsLogin();
            if ($denied !== null) {
                return $denied;
            }

            $payload = $this->collectPayload();
            $pin = trim((string) ($payload['pin'] ?? ''));
            $result = $this->verifyConfidentialVaultPin($pin);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Incorrect vault password.'), 403, array(
                    'vault_required' => true,
                ));
            }
            return $this->jsonSuccess($this->vaultStatusPayload(), 200, 'Vault unlocked.');
        });
    }

    public function lock()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsLogin();
            if ($denied !== null) {
                return $denied;
            }
            $this->lockConfidentialVault();
            return $this->jsonSuccess($this->vaultStatusPayload(), 200, 'Vault locked.');
        });
    }

    public function confidentialDocuments()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsLogin();
            if ($denied !== null) {
                return $denied;
            }

            if (!$this->userHasVaultPin()) {
                return $this->jsonError('Set a confidential vault password in Settings → General first.', 400, array(
                    'vault_setup_required' => true,
                ));
            }
            if (!$this->isConfidentialVaultUnlocked()) {
                return $this->jsonError('Enter your vault password to view confidential documents.', 403, array(
                    'vault_required' => true,
                    'has_vault_pin' => true,
                ));
            }

            $items = $this->listConfidentialDocumentsForActor(40);
            return $this->jsonSuccess(array(
                'documents' => $items,
                'total' => count($items),
                'vault' => $this->vaultStatusPayload(),
            ), 200, 'Confidential documents loaded.');
        });
    }

    public function addCandidates()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsLogin();
            if ($denied !== null) {
                return $denied;
            }

            if (!$this->userHasVaultPin()) {
                return $this->jsonError('Create a vault password before adding documents.', 400, array(
                    'vault_setup_required' => true,
                ));
            }

            $search = trim((string) $this->request->getGet('q'));
            $items = $this->listVaultAddCandidates(50, $search);
            return $this->jsonSuccess(array(
                'documents' => $items,
                'total' => count($items),
                'vault' => $this->vaultStatusPayload(),
            ), 200, 'Vault add candidates loaded.');
        });
    }

    public function addDocuments()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsLogin();
            if ($denied !== null) {
                return $denied;
            }

            if (!$this->userHasVaultPin()) {
                return $this->jsonError('Create a vault password before adding documents.', 400, array(
                    'vault_setup_required' => true,
                ));
            }

            $payload = $this->collectPayload();
            $ids = $payload['document_ids'] ?? $payload['ids'] ?? array();
            if (!is_array($ids)) {
                $ids = array($ids);
            }
            $result = $this->addDocumentsToConfidentialVault($ids);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to add documents.'), 400, $result);
            }
            return $this->jsonSuccess(array(
                'updated' => (int) ($result['updated'] ?? 0),
                'skipped' => (int) ($result['skipped'] ?? 0),
                'documents' => $this->isConfidentialVaultUnlocked()
                    ? $this->listConfidentialDocumentsForActor(40)
                    : array(),
                'vault' => $this->vaultStatusPayload(),
            ), 200, (string) ($result['message'] ?? 'Documents added.'));
        });
    }

    public function removeDocuments()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsLogin();
            if ($denied !== null) {
                return $denied;
            }

            if (!$this->userHasVaultPin()) {
                return $this->jsonError('Vault is not set up.', 400, array('vault_setup_required' => true));
            }
            if (!$this->isConfidentialVaultUnlocked()) {
                return $this->jsonError('Unlock the vault before removing documents.', 403, array(
                    'vault_required' => true,
                    'has_vault_pin' => true,
                ));
            }

            $payload = $this->collectPayload();
            $ids = $payload['document_ids'] ?? $payload['ids'] ?? array();
            if (!is_array($ids)) {
                $ids = array($ids);
            }
            $result = $this->removeDocumentsFromConfidentialVault($ids);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to remove documents.'), 400, $result);
            }
            return $this->jsonSuccess(array(
                'updated' => (int) ($result['updated'] ?? 0),
                'skipped' => (int) ($result['skipped'] ?? 0),
                'documents' => $this->listConfidentialDocumentsForActor(40),
                'vault' => $this->vaultStatusPayload(),
            ), 200, (string) ($result['message'] ?? 'Documents removed.'));
        });
    }
}
