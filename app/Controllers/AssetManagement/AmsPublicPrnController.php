<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AmsProcurementModel;
use CodeIgniter\Controller;

/**
 * Public vendor PRN portal — no AMS login.
 */
class AmsPublicPrnController extends Controller
{
    protected function model()
    {
        return new AmsProcurementModel();
    }

    public function portal($token = '')
    {
        $data=$this->model()->publicPrnData($token);
        if(!$data){
            return view('asset_management/public/prn-result',array(
                'title'=>'PRN Link Unavailable','message'=>'This Purchase Return Note link is invalid.','tone'=>'reject','return_no'=>'',
            ));
        }
        $state=(string)($data['_portal_state']??'');
        if($state==='accepted'||$state==='rejected'){
            return view('asset_management/public/prn-result',array(
                'title'=>$state==='accepted'?'PRN Accepted':'PRN Rejected',
                'message'=>$state==='accepted'?'This Purchase Return Note has already been accepted and acknowledged.':'This Purchase Return Note has already been rejected.',
                'tone'=>$state==='accepted'?'accept':'reject','return_no'=>$data['return_no']??'',
            ));
        }
        if($state!=='open'){
            return view('asset_management/public/prn-result',array(
                'title'=>'PRN Response Closed','message'=>'This Purchase Return Note response link is no longer available.','tone'=>'reject','return_no'=>$data['return_no']??'',
            ));
        }
        return view('asset_management/public/prn-portal',array('token'=>$token,'data'=>$data,'error'=>''));
    }

    public function submit($token = '')
    {
        try{
            $files=array('acknowledgement_file'=>$this->request->getFile('acknowledgement_file'));
            $result=$this->model()->submitVendorPrnResponse($token,$this->request->getPost(),$files);
            $accepted=($result['decision']??'')==='accepted';
            return view('asset_management/public/prn-result',array(
                'title'=>$accepted?'PRN Accepted':'PRN Rejected','message'=>$result['message']??'Response recorded.',
                'tone'=>$accepted?'accept':'reject','return_no'=>$result['return_no']??'',
            ));
        }catch(\Throwable $e){
            $data=$this->model()->publicPrnData($token);
            if(!$data||($data['_portal_state']??'')!=='open'){
                return view('asset_management/public/prn-result',array(
                    'title'=>'PRN Response Closed','message'=>$e->getMessage(),'tone'=>'reject','return_no'=>$data['return_no']??'',
                ));
            }
            return view('asset_management/public/prn-portal',array('token'=>$token,'data'=>$data,'error'=>$e->getMessage()));
        }
    }

    public function print($token = '')
    {
        $html=$this->model()->printablePrnHtmlByToken($token);
        if($html===''){
            return view('asset_management/public/prn-result',array(
                'title'=>'PRN Unavailable','message'=>'Printable Purchase Return Note is unavailable.','tone'=>'reject','return_no'=>'',
            ));
        }
        return $this->response->setHeader('Content-Type','text/html; charset=UTF-8')->setBody($html);
    }
}
