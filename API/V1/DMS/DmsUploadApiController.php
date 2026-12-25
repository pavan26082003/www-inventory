<?php
namespace APIs\V1\dms;

class DmsUploadApiController extends DmsBaseApiController
{
    private function model() { return new \App\Models\Dms\UploadDocumentsModel(); }

    public function templates()
    {
        if ($denied = $this->guardPage('upload-center')) { return $denied; }
        return $this->ok(array('items' => $this->model()->getDocumentTemplates()));
    }

    public function linkedRecordPreview()
    {
        if ($denied = $this->guardPermission('dms.documents.upload', 'api_linked_record_preview')) { return $denied; }
        return $this->ok($this->model()->getLinkedRecordPreview(
            (string) $this->request->getGet('module'),
            (string) $this->request->getGet('record_id')
        ));
    }
}
