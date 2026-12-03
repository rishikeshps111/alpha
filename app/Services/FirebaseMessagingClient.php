<?php
namespace App\Services;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
class FirebaseMessagingClient
{
    private ?array $credentials=null;
    private ?string $accessToken=null;
    private int $accessTokenExpires=0;
    public function verifyAccess(string $project): void { $this->accessToken($project); }
    public function credentials(string $project): array
    {
        if ($this->credentials!==null) {
            if ($this->credentials['project_id']!==$project) throw new RuntimeException('Firebase project mismatch.');
            return $this->credentials;
        }
        $path=realpath(config('mobile_push.credentials_path'));
        $root=realpath(base_path());
        if (!$path || !is_file($path) || !is_readable($path)) throw new RuntimeException('Firebase server credentials are unavailable.');
        if ($path===$root || str_starts_with($path,$root.DIRECTORY_SEPARATOR)) {
            $privateDirectory = realpath(storage_path('app/private/firebase'));
            $protection = $privateDirectory ? $privateDirectory.'/.htaccess' : null;
            if (!$privateDirectory || dirname($path)!==$privateDirectory || basename($path)!=='service-account.json'
                || !$protection || !is_file($protection) || trim(file_get_contents($protection))!=='Require all denied') {
                throw new RuntimeException('Firebase credentials inside the application require the protected private Firebase directory.');
            }
        }
        $data=json_decode(file_get_contents($path),true);
        if (!is_array($data) || ($data['type']??'')!=='service_account' || ($data['project_id']??'')!==$project
            || !preg_match('/^[a-z][a-z0-9-]{4,62}$/',$project)
            || !filter_var($data['client_email']??'', FILTER_VALIDATE_EMAIL)
            || !str_ends_with($data['client_email']??'','.gserviceaccount.com') || empty($data['private_key'])) {
            throw new RuntimeException('Invalid Firebase server credential configuration.');
        }
        $key=openssl_pkey_get_private($data['private_key']);
        if (!$key || (openssl_pkey_get_details($key)['type']??null)!==OPENSSL_KEYTYPE_RSA) {
            throw new RuntimeException('Invalid Firebase signing key configuration.');
        }
        return $this->credentials=$data;
    }
    private function accessToken(string $project): string
    {
        $c=$this->credentials($project);
        if ($this->accessToken && $this->accessTokenExpires>time()+60) return $this->accessToken;
        $now=time();
        $assertion=JWT::encode(['iss'=>$c['client_email'],'scope'=>'https://www.googleapis.com/auth/firebase.messaging',
            'aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3600],$c['private_key'],'RS256',$c['private_key_id']??null);
        $r=Http::asForm()->acceptJson()->connectTimeout(5)->timeout(15)->post('https://oauth2.googleapis.com/token',[
            'grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$assertion]);
        if (!$r->successful() || !is_string($r->json('access_token'))) throw new RuntimeException('Firebase OAuth authentication failed.');
        $this->accessToken=$r->json('access_token'); $this->accessTokenExpires=$now+max(60,(int)$r->json('expires_in',3600));
        return $this->accessToken;
    }
    public function send(string $project, string $token, array $notification, CarbonImmutable $expiresAt, bool $validateOnly=false, bool $alarmActionsEnabled=false): array
    {
        $now=CarbonImmutable::now('Asia/Kolkata'); $ttl=(int)floor($expiresAt->timestamp-$now->timestamp);
        if ($ttl<=0) return ['status'=>'expired','code'=>'EXPIRED'];
        $key=$notification['notification_key'];
        $data=['notification_key'=>$key,'type'=>(string)$notification['type'],'event_at'=>$notification['event_at'],
            'expires_at'=>$expiresAt->toIso8601String(),'date_ist'=>$now->toDateString()];
        foreach ($notification['data']??[] as $k=>$v) if (is_scalar($v) && !array_key_exists($k,$data)) $data[$k]=is_bool($v)?($v?'true':'false'):(string)$v;
        $message=['token'=>$token,'notification'=>['title'=>mb_substr($notification['title'],0,120),'body'=>mb_substr($notification['message'],0,500)],
            'data'=>$data,'android'=>['priority'=>'high','ttl'=>$ttl.'s','notification'=>['channel_id'=>config('mobile_push.channel_id'),'tag'=>'alpha-'.substr(hash('sha256',$key),0,40),'sound'=>'default']],
            'apns'=>['headers'=>['apns-priority'=>'10','apns-push-type'=>'alert','apns-expiration'=>(string)$expiresAt->timestamp,'apns-collapse-id'=>'alpha-'.substr(hash('sha256',$key),0,40)],'payload'=>['aps'=>['sound'=>'default']]]];
        if ($notification['type']==='independent_alarm') {
            // The app renders the body and Stop action without a heading.
            unset($message['data']['title']);
            $message['data']['body']=mb_substr($notification['message'],0,500);
            // Alarms are always data-only so the mobile app controls its sound and Stop action.
            $message['data']['alarm_delivery']='app_managed';
            unset($message['notification'],$message['android']['notification'],$message['apns']);
        }
        if ($notification['type']==='announcement') {
            // Keep the announcement content in the body, but let Android show
            // only the application label rather than a generic "Announcement"
            // heading supplied by the server.
            unset($message['notification']['title']);
        }
        try {
            $accessToken=$this->accessToken($project);
            // Authentication may take time; never submit yesterday's event after IST midnight.
            $ttl=$expiresAt->timestamp-CarbonImmutable::now('Asia/Kolkata')->timestamp;
            if ($ttl<=0) return ['status'=>'expired','code'=>'EXPIRED'];
            $message['android']['ttl']=$ttl.'s';
            $r=Http::withToken($accessToken)->acceptJson()->connectTimeout(5)->timeout(15)
                ->post('https://fcm.googleapis.com/v1/projects/'.$project.'/messages:send',['validate_only'=>$validateOnly,'message'=>$message]);
        } catch (ConnectionException $e) { return ['status'=>'retry','code'=>'TRANSPORT_UNAVAILABLE','retry_after'=>60]; }
        if ($r->successful() && is_string($r->json('name'))) return ['status'=>'sent','message_id'=>$r->json('name')];
        $code=$r->json('error.status','HTTP_'.$r->status());
        foreach ($r->json('error.details',[]) as $detail) if (($detail['@type']??'')==='type.googleapis.com/google.firebase.fcm.v1.FcmError') $code=$detail['errorCode']??$code;
        if ($code==='UNREGISTERED') return ['status'=>'invalid_device','code'=>$code];
        if (in_array($r->status(),[401,429,500,502,503,504],true) && $code!=='THIRD_PARTY_AUTH_ERROR') {
            $this->accessToken=null;
            $header=$r->header('Retry-After'); $delay=is_numeric($header)?(int)$header:max(0,(int)strtotime($header ?: 'now')-time());
            return ['status'=>'retry','code'=>$code,'retry_after'=>max(60,$delay)];
        }
        return ['status'=>'failed','code'=>$code];
    }
}
