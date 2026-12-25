<?php

namespace App\Services\Dms\Processing\Contracts;

/**
 * Placeholder contracts for future phases (disabled by default).
 * PHP 7.4.33 compatible.
 */
interface DmsFutureFeatureInterface
{
    /** @return array */
    public function classifyDocument(array $context);

    /** @return array */
    public function extractAdvancedMetadata(array $context);

    /** @return array */
    public function ingestFromEmail(array $context);

    /** @return array */
    public function ingestFromScanner(array $context);

    /** @return array */
    public function ingestFromWatchedFolder(array $context);

    /** @return array */
    public function runBulkMigration(array $context);

    /** @return array */
    public function extractBarcodes(array $context);

    /** @return array */
    public function compareVersions(array $context);

    /** @return array */
    public function redactContent(array $context);

    /** @return array */
    public function semanticSearch(array $context);

    /** @return array */
    public function summarizeDocument(array $context);

    /** @return array */
    public function answerDocumentQuestion(array $context);
}
