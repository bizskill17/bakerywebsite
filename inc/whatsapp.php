<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

function wa_notify_recipients(): array {
    $values=json_decode(setting('wa_notify_recipients','[]'),true);
    return is_array($values)?array_values(array_unique(array_filter($values,fn($v)=>is_string($v)&&preg_match('/^[1-9][0-9]{7,14}$/D',$v)))):[];
}
function wa_notify_ready(): bool {
    return !empty(config()['whatsapp_token']) && preg_match('/^[0-9]+$/D',setting('wa_phone_id')) && preg_match('/^[a-z0-9_]+$/D',setting('wa_template','bliss_bites_new_order')) && preg_match('/^v[0-9]+\\.[0-9]+$/D',setting('wa_api_version','v26.0')) && function_exists('curl_init');
}
function wa_notify_send(string $recipient,array $params): array {
    if(!wa_notify_ready()) return ['status'=>'Failed','detail'=>'API configuration incomplete'];
    $body=['messaging_product'=>'whatsapp','recipient_type'=>'individual','to'=>$recipient,'type'=>'template','template'=>['name'=>setting('wa_template','bliss_bites_new_order'),'language'=>['code'=>setting('wa_language','en')],'components'=>[['type'=>'body','parameters'=>array_map(fn($v)=>['type'=>'text','text'=>trim(preg_replace('/\\s+/u',' ',(string)$v))?:'-'],$params)]]]];
    $ch=curl_init('https://graph.facebook.com/'.setting('wa_api_version','v26.0').'/'.setting('wa_phone_id').'/messages');
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>6,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.config()['whatsapp_token']],CURLOPT_POSTFIELDS=>json_encode($body,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
    $raw=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    $data=is_string($raw)?json_decode($raw,true):null;
    $id=$data['messages'][0]['id']??'';
    if($http>=200&&$http<300&&is_string($id)&&$id!=='')return ['status'=>'Accepted','detail'=>$id];
    return ['status'=>'Failed','detail'=>'HTTP '.$http.' / Meta code '.(int)($data['error']['code']??0).' / subcode '.(int)($data['error']['error_subcode']??0)];
}
function wa_notify_log(int $orderId,string $recipient,array $result): void {
    q('INSERT INTO whatsapp_notifications (order_id,recipient,status,detail,created_at) VALUES (?,?,?,?,?)',[$orderId,$recipient,$result['status'],substr($result['detail'],0,255),now()]);
}
function wa_notify_order(int $orderId,array $params): void {
    if(setting('wa_notify_enabled')!=='1')return;
    foreach(wa_notify_recipients() as $recipient){
        try{wa_notify_log($orderId,$recipient,wa_notify_send($recipient,$params));}
        catch(Throwable $e){error_log('Bliss Bites WhatsApp notification failed for order '.$orderId);}
    }
}
