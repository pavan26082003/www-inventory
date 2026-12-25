<?php

namespace App\Services\Inventory;

/**
 * The signed-in user is not an Inventory owner or administrator for this branch.
 * PHP 7.4 compatible.
 */
class InventoryAccessDeniedException extends \RuntimeException
{
}
