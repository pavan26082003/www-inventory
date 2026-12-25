<?php



namespace App\Controllers\Dms;



use App\Models\Dms\DocumentVaultModel;

use App\Models\Dms\SharingAccessModel;



/**

 * Public external document share viewer.

 * PHP 7.4.33 compatible.

 */

class PublicShareController extends DmsBaseController

{

    /**

     * @param string $token

     * @return mixed

     */

    public function view($token)

    {

        $model = new SharingAccessModel();

        $payload = $model->getShareByToken($token);



        if ($payload === null) {

            return view('dms/public_share', array(

                'error' => 'Share link not found or has been revoked.',

                'share' => null,

            ));

        }



        if (!empty($payload['expired']) || !empty($payload['revoked'])) {

            return view('dms/public_share', array(

                'error' => (string) ($payload['message'] ?? 'Share link expired or revoked.'),

                'share' => null,

            ));

        }



        if (!empty($payload['password_required'])) {

            return view('dms/public_share', array(

                'error' => null,

                'share' => $payload,

                'password_gate' => true,

            ));

        }



        return view('dms/public_share', array(

            'error' => null,

            'share' => $payload,

        ));

    }



    /**

     * @param string $token

     * @return \CodeIgniter\HTTP\ResponseInterface|mixed

     */

    public function verify($token)

    {

        if (strtolower($this->request->getMethod()) !== 'post') {

            return $this->jsonError('Invalid request method.', 405);

        }



        return $this->safeJson(function () use ($token) {

            $payload = $this->collectPostPayload();

            $model = new SharingAccessModel();

            $result = $model->verifyShareAccess($token, $payload);



            if (empty($result['success'])) {

                return $this->jsonError((string) ($result['message'] ?? 'Share verification failed.'), 403);

            }



            return $this->jsonSuccess($result);

        });

    }



    /**

     * @param string $token

     * @return \CodeIgniter\HTTP\ResponseInterface|mixed

     */

    public function download($token)

    {

        $model = new SharingAccessModel();

        $share = $model->resolveShareForDownload($token, (string) $this->request->getGet('v'));

        if (empty($share['success'])) {

            return $this->response->setStatusCode(403)->setBody((string) ($share['message'] ?? 'Share access denied.'));

        }



        $documentId = (int) ($share['document_id'] ?? 0);

        $vault = new DocumentVaultModel();

        $doc = $vault->getDocumentById($documentId);

        if (empty($doc)) {

            return $this->response->setStatusCode(404)->setBody('Document not found.');

        }



        $fileInfo = $vault->getDocumentFileInfo($documentId);

        $absolute = (string) ($fileInfo['absolute_path'] ?? '');

        $fileName = (string) ($doc['file_name'] ?? 'document-' . $documentId);



        $model->recordShareDownload((int) ($share['share_id'] ?? 0), $documentId);



        if ($absolute !== '' && is_file($absolute)) {

            return $this->response->download($absolute, null)->setFileName($fileName);

        }



        return $this->response->setStatusCode(404)->setBody('File not available for download.');

    }

}

