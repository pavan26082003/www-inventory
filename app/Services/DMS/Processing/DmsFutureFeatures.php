<?php

namespace App\Services\Dms\Processing;

use App\Services\Dms\Processing\Contracts\DmsFutureFeatureInterface;

/**
 * Future-phase feature stubs (disabled by default; no AI / email / scanner work).
 * PHP 7.4.33 compatible.
 */
class DmsFutureFeatures implements DmsFutureFeatureInterface
{
    /** @var DmsProcessingDb */
    protected $h;

    public function __construct(DmsProcessingDb $helper = null)
    {
        $this->h = $helper ? $helper : new DmsProcessingDb();
    }

    /**
     * @param string $feature
     * @return array
     */
    protected function disabled($feature)
    {
        return array(
            'success' => false,
            'enabled' => false,
            'feature' => $feature,
            'message' => 'This capability is prepared but disabled for a future phase.',
        );
    }

    public function classifyDocument(array $context)
    {
        return $this->disabled('classification');
    }

    public function extractAdvancedMetadata(array $context)
    {
        return $this->disabled('advanced_metadata_extraction');
    }

    public function ingestFromEmail(array $context)
    {
        return $this->disabled('email_ingestion');
    }

    public function ingestFromScanner(array $context)
    {
        return $this->disabled('scanner_ingestion');
    }

    public function ingestFromWatchedFolder(array $context)
    {
        return $this->disabled('watched_folder');
    }

    public function runBulkMigration(array $context)
    {
        return $this->disabled('bulk_migration');
    }

    public function extractBarcodes(array $context)
    {
        return $this->disabled('barcode');
    }

    public function compareVersions(array $context)
    {
        return $this->disabled('version_comparison');
    }

    public function redactContent(array $context)
    {
        return $this->disabled('redaction');
    }

    public function semanticSearch(array $context)
    {
        return $this->disabled('semantic_search');
    }

    public function summarizeDocument(array $context)
    {
        return $this->disabled('document_summary');
    }

    public function answerDocumentQuestion(array $context)
    {
        return $this->disabled('document_qa');
    }
}
