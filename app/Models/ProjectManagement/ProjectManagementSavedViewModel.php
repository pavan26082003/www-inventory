<?php

namespace App\Models\ProjectManagement;

use RuntimeException;

/** Phase 14H personal Saved Views. PHP 7.4 compatible. */
class ProjectManagementSavedViewModel extends ProjectManagementBaseModel
{
    protected array $allowedPages = array('projects','work-items','board','search');

    public function listViews(array $context,string $pageKey=''):array
    {
        $this->assertSchemaReady();$brandId=$this->brandId($context);$userId=$this->userId($context);$pageKey=$this->normalizePage($pageKey,true);
        $where=array('brand_id=?','user_id=?');$params=array($brandId,$userId);if($pageKey!==''){$where[]='page_key=?';$params[]=$pageKey;}
        $rows=$this->fetchAll('SELECT id,page_key,view_name,filters_json,sort_json,layout_key,is_default,created_at,updated_at FROM '.$this->tableName('saved_views').' WHERE '.implode(' AND ',$where).' ORDER BY is_default DESC,view_name ASC,id ASC',$params);
        return array_map(array($this,'normalizeRow'),$rows);
    }

    public function createView(array $context,array $input):array
    {
        $this->assertSchemaReady();$brandId=$this->brandId($context);$userId=$this->userId($context);$pageKey=$this->normalizePage((string)($input['page_key']??''));$name=$this->viewName($input['view_name']??'');$filters=$this->cleanObject($input['filters']??array());$sort=$this->cleanObject($input['sort']??array());$layout=$this->cleanLayout($input['layout_key']??'');$makeDefault=!empty($input['is_default'])?1:0;
        if($this->nameExists($brandId,$userId,$pageKey,$name,0))return $this->fail('A saved view with this name already exists on this page.');
        if($makeDefault)$this->executeStatement('UPDATE '.$this->tableName('saved_views').' SET is_default=0,updated_at=? WHERE brand_id=? AND user_id=? AND page_key=?',array($this->now(),$brandId,$userId,$pageKey));
        $id=$this->insertRow($this->tableName('saved_views'),array('brand_id'=>$brandId,'user_id'=>$userId,'page_key'=>$pageKey,'view_name'=>$name,'filters_json'=>$this->jsonEncode($filters),'sort_json'=>$this->jsonEncode($sort),'layout_key'=>$layout!==''?$layout:null,'is_default'=>$makeDefault,'created_at'=>$this->now()));
        if($id<=0)return $this->fail('Saved view could not be created.');
        return $this->ok(array('view'=>$this->findOwned($brandId,$userId,$id)),'Saved view created.');
    }

    public function updateView(array $context,int $id,array $input):array
    {
        $this->assertSchemaReady();$brandId=$this->brandId($context);$userId=$this->userId($context);$existing=$this->findOwned($brandId,$userId,$id);if(empty($existing))return $this->fail('Saved view not found.');
        $pageKey=isset($input['page_key'])?$this->normalizePage((string)$input['page_key']):(string)$existing['page_key'];$name=isset($input['view_name'])?$this->viewName($input['view_name']):(string)$existing['view_name'];if($this->nameExists($brandId,$userId,$pageKey,$name,$id))return $this->fail('A saved view with this name already exists on this page.');
        $data=array('page_key'=>$pageKey,'view_name'=>$name,'updated_at'=>$this->now());if(array_key_exists('filters',$input))$data['filters_json']=$this->jsonEncode($this->cleanObject($input['filters']));if(array_key_exists('sort',$input))$data['sort_json']=$this->jsonEncode($this->cleanObject($input['sort']));if(array_key_exists('layout_key',$input)){$layout=$this->cleanLayout($input['layout_key']);$data['layout_key']=$layout!==''?$layout:null;}
        if(array_key_exists('is_default',$input)){if(!empty($input['is_default'])){$this->executeStatement('UPDATE '.$this->tableName('saved_views').' SET is_default=0,updated_at=? WHERE brand_id=? AND user_id=? AND page_key=?',array($this->now(),$brandId,$userId,$pageKey));$data['is_default']=1;}else{$data['is_default']=0;}}
        if(!$this->updateRows($this->tableName('saved_views'),$data,array('brand_id'=>$brandId,'user_id'=>$userId,'id'=>$id)))return $this->fail('Saved view could not be updated.');
        return $this->ok(array('view'=>$this->findOwned($brandId,$userId,$id)),'Saved view updated.');
    }

    public function deleteView(array $context,int $id):array
    {
        $this->assertSchemaReady();$brandId=$this->brandId($context);$userId=$this->userId($context);$existing=$this->findOwned($brandId,$userId,$id);if(empty($existing))return $this->fail('Saved view not found.');if(!$this->deleteRows($this->tableName('saved_views'),array('brand_id'=>$brandId,'user_id'=>$userId,'id'=>$id)))return $this->fail('Saved view could not be deleted.');return $this->ok(array('id'=>$id),'Saved view deleted.');
    }

    public function setDefault(array $context,int $id):array
    {
        $this->assertSchemaReady();$brandId=$this->brandId($context);$userId=$this->userId($context);$existing=$this->findOwned($brandId,$userId,$id);if(empty($existing))return $this->fail('Saved view not found.');$page=(string)$existing['page_key'];$this->beginTransaction();try{$this->executeStatement('UPDATE '.$this->tableName('saved_views').' SET is_default=0,updated_at=? WHERE brand_id=? AND user_id=? AND page_key=?',array($this->now(),$brandId,$userId,$page));$this->updateRows($this->tableName('saved_views'),array('is_default'=>1,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'user_id'=>$userId,'id'=>$id));$this->commit();}catch(\Throwable $e){$this->rollback();throw $e;}return $this->ok(array('view'=>$this->findOwned($brandId,$userId,$id)),'Default saved view updated.');
    }

    public function assertSchemaReady():void
    {
        $table=$this->tableName('saved_views');if(!$this->tableExists($table))throw new RuntimeException('Saved Views schema is not installed. Run PMS_Phase14H_Global_Search_Saved_Views_Patch.sql.');
        $required=array('id','brand_id','user_id','page_key','view_name','filters_json','sort_json','layout_key','is_default','created_at','updated_at');$rows=$this->fetchAll('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',array($table));$columns=array();foreach($rows as $row)$columns[]=(string)($row['COLUMN_NAME']??'');$missing=array_values(array_diff($required,$columns));if(!empty($missing))throw new RuntimeException('Saved Views schema is incomplete. Missing columns: '.implode(', ',$missing).'. Run PMS_Phase14H_Global_Search_Saved_Views_Patch.sql.');
    }

    private function findOwned(int $brandId,int $userId,int $id):array
    {
        $row=$this->fetchOne('SELECT id,page_key,view_name,filters_json,sort_json,layout_key,is_default,created_at,updated_at FROM '.$this->tableName('saved_views').' WHERE brand_id=? AND user_id=? AND id=? LIMIT 1',array($brandId,$userId,$id));return empty($row)?array():$this->normalizeRow($row);
    }
    private function nameExists(int $brandId,int $userId,string $page,string $name,int $excludeId):bool
    {
        $sql='SELECT id FROM '.$this->tableName('saved_views').' WHERE brand_id=? AND user_id=? AND page_key=? AND LOWER(view_name)=LOWER(?)';$params=array($brandId,$userId,$page,$name);if($excludeId>0){$sql.=' AND id<>?';$params[]=$excludeId;}$sql.=' LIMIT 1';return !empty($this->fetchOne($sql,$params));
    }
    private function normalizeRow(array $row):array
    {
        return array('id'=>(int)($row['id']??0),'page_key'=>(string)($row['page_key']??''),'view_name'=>(string)($row['view_name']??''),'filters'=>$this->jsonDecode($row['filters_json']??'{}'),'sort'=>$this->jsonDecode($row['sort_json']??'{}'),'layout_key'=>(string)($row['layout_key']??''),'is_default'=>(int)($row['is_default']??0),'created_at'=>(string)($row['created_at']??''),'updated_at'=>(string)($row['updated_at']??''));
    }
    private function normalizePage(string $page,bool $allowEmpty=false):string
    {
        $page=strtolower(trim($page));if($allowEmpty&&$page==='')return '';if(!in_array($page,$this->allowedPages,true))throw new RuntimeException('Saved views currently support Projects, Work Items, Board and Global Search.');return $page;
    }
    private function viewName($name):string
    {
        $name=trim((string)$name);if($name==='')throw new RuntimeException('Saved view name is required.');if(mb_strlen($name)>120)$name=mb_substr($name,0,120);return $name;
    }
    private function cleanLayout($value):string{return mb_substr(trim((string)$value),0,80);}
    private function cleanObject($value):array
    {
        if(is_string($value)){$decoded=json_decode($value,true);$value=is_array($decoded)?$decoded:array();}if(!is_array($value))return array();$clean=array();foreach($value as $key=>$item){$key=mb_substr(trim((string)$key),0,80);if($key==='')continue;if(is_array($item)){$clean[$key]=array_slice(array_values(array_map(function($v){return mb_substr(trim((string)$v),0,240);},$item)),0,50);}elseif(is_scalar($item)||$item===null){$clean[$key]=mb_substr(trim((string)$item),0,500);}}return $clean;
    }
    private function brandId(array $context):int{$id=(int)($context['brand_id']??0);if($id<=0)throw new RuntimeException('PMS brand context is unavailable.');return $id;}
    private function userId(array $context):int{$id=(int)($context['external_user_id']??0);if($id<=0)throw new RuntimeException('Authenticated ERP user is required for Saved Views.');return $id;}
    private function ok(array $data,string $message):array{return array('success'=>true,'message'=>$message,'data'=>$data);}
    private function fail(string $message):array{return array('success'=>false,'message'=>$message,'data'=>array());}
}
