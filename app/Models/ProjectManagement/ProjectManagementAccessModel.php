<?php

namespace App\Models\ProjectManagement;

/**
 * Deprecated standalone PMS access model.
 *
 * PMS authentication and system/module access are owned by the ERP platform.
 * This compatibility shell intentionally blocks the retired local PMS login,
 * local user-master, local organization and password/bootstrap workflows.
 *
 * Keep this class temporarily so an accidental legacy reference fails with a
 * clear architecture error instead of re-enabling a second authentication path.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementAccessModel extends ProjectManagementBaseModel
{
    private function standaloneAccessDisabled(): \RuntimeException
    {
        return new \RuntimeException(
            'Standalone PMS authentication is disabled. Use the authenticated ERP identity and ProjectManagementBaseController access context.'
        );
    }

    public function schemaReady(): bool
    {
        return false;
    }

    public function needsSetup(): bool
    {
        return false;
    }

    public function bootstrapAdministrator(array $input): array
    {
        throw $this->standaloneAccessDisabled();
    }

    public function authenticate(string $identity, string $password): array
    {
        throw $this->standaloneAccessDisabled();
    }

    public function buildContext(int $userId, int $organizationHint = 0): array
    {
        throw $this->standaloneAccessDisabled();
    }

    public function createUser(int $organizationId, array $input, int $actorUserId = 0): array
    {
        throw $this->standaloneAccessDisabled();
    }

    public function ensureSecurityCatalog(int $organizationId, int $actorUserId = 0): void
    {
        throw $this->standaloneAccessDisabled();
    }
}
