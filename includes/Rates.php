<?php
namespace ArslanCurrencyManager;

use RuntimeException;

final class Rates {
    private static ?self $instance=null;
    public static function instance(): self { return self::$instance ??= new self(); }
    public function register(): void {}

    public static function supported(): array {return array('USD'=>'ABD Doları','EUR'=>'Euro','GBP'=>'İngiliz Sterlini','CHF'=>'İsviçre Frangı','AUD'=>'Avustralya Doları','CAD'=>'Kanada Doları','DKK'=>'Danimarka Kronu','SEK'=>'İsveç Kronu','NOK'=>'Norveç Kronu','JPY'=>'Japon Yeni','SAR'=>'Suudi Arabistan Riyali','KWD'=>'Kuveyt Dinarı','RON'=>'Rumen Leyi','RUB'=>'Rus Rublesi','CNY'=>'Çin Yuanı','PKR'=>'Pakistan Rupisi','QAR'=>'Katar Riyali','KRW'=>'Güney Kore Wonu','AZN'=>'Azerbaycan Manatı','AED'=>'Birleşik Arap Emirlikleri Dirhemi','KZT'=>'Kazakistan Tengesi');}
    public function settings(): array {$value=get_option('acm_settings',null);if(!is_array($value))$value=array('USD'=>array('mode'=>'tcmb','manual_rate'=>''),'EUR'=>array('mode'=>'tcmb','manual_rate'=>''),'rounding'=>'none');$value['rounding']=$value['rounding']??'none';return $value;}
    public function currencies(): array {$settings=$this->settings();$supported=array_keys(self::supported());return array_values(array_filter($supported,fn($currency)=>isset($settings[$currency])&&is_array($settings[$currency])));}
    public function product_currency_options(): array {$options=array('TRY'=>'TRY — Türk Lirası');foreach($this->currencies() as $currency)$options[$currency]=$currency.' — '.self::supported()[$currency];return $options;}
    public function add_currency(string $currency): bool {$currency=strtoupper(sanitize_key($currency));if(!isset(self::supported()[$currency]))return false;$settings=$this->settings();if(isset($settings[$currency]))return true;$settings[$currency]=array('mode'=>'tcmb','manual_rate'=>'');update_option('acm_settings',$settings,false);return true;}
    public function remove_currency(string $currency): bool {$currency=strtoupper(sanitize_key($currency));if(!isset(self::supported()[$currency]))return false;global $wpdb;$used=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key=%s AND meta_value=%s",Products::CURRENCY,$currency));if($used)return false;$settings=$this->settings();unset($settings[$currency]);update_option('acm_settings',$settings,false);return true;}
    public function state(): array { return is_array($v=get_option('acm_rate_state',array()))?$v:array(); }
    public function currency_state(string $currency): array {
        $state=$this->state(); return wp_parse_args($state[strtoupper($currency)]??array(),array('rate'=>null,'rate_date'=>'','checked_at'=>'','fetched_at'=>'','last_error'=>''));
    }
    public function mode(string $currency): string { $s=$this->settings();return $s[strtoupper($currency)]['mode']??'tcmb'; }
    public function rate(string $currency): ?float {
        $currency=strtoupper($currency);if($currency==='TRY')return 1.0;
        $settings=$this->settings();
        if(($settings[$currency]['mode']??'tcmb')==='manual'){$rate=(float)($settings[$currency]['manual_rate']??0);return $rate>0?$rate:null;}
        $rate=(float)($this->currency_state($currency)['rate']??0);return $rate>0?$rate:null;
    }
    public function convert(float $amount,string $currency): ?float { $rate=$this->rate($currency);return $rate===null?null:$this->round($amount*$rate); }
    public function round(float $amount): float {
        $mode=$this->settings()['rounding']??'none';
        return match($mode){'ceil'=>ceil($amount),'whole'=>round($amount,0,PHP_ROUND_HALF_UP),'ten'=>round($amount/10,0,PHP_ROUND_HALF_UP)*10,default=>round($amount,6)};
    }

    public function save_settings(array $input,int $user_id): void {
        $old=$this->settings();$new=$old;
        foreach($this->currencies() as $currency){
            $mode=($input[$currency]['mode']??'tcmb')==='manual'?'manual':'tcmb';
            $manual=str_replace(',','.',trim((string)($input[$currency]['manual_rate']??'')));
            if($mode==='manual'&&(!is_numeric($manual)||(float)$manual<=0))throw new RuntimeException("$currency manuel kuru sıfırdan büyük olmalıdır.");
            $new[$currency]=array('mode'=>$mode,'manual_rate'=>$mode==='manual'?wc_format_decimal($manual,8):($old[$currency]['manual_rate']??''));
        }
        $new['rounding']=in_array($input['rounding']??'',array('none','ceil','whole','ten'),true)?$input['rounding']:'none';
        update_option('acm_settings',$new,false);
        foreach($this->currencies() as $currency){
            if($new[$currency]!==($old[$currency]??array())){
                $this->history($currency,$this->rate($currency),$new[$currency]['mode'],'success','Kur ayarı değiştirildi.',$user_id,current_time('Y-m-d'));
                Products::instance()->queue_reprice($currency);
            }
        }
        if(($old['rounding']??'none')!==$new['rounding'])foreach($this->currencies() as $currency)Products::instance()->queue_reprice($currency);
    }

    public function refresh(bool $manual_request=false): array {
        $settings=$this->settings();$auto=array_values(array_filter($this->currencies(),fn($c)=>($settings[$c]['mode']??'tcmb')==='tcmb'));
        if(!$auto)return array('updated'=>array(),'message'=>'TCMB otomatik modunda para birimi yok.');
        $now=current_time('mysql',true);$state=$this->state();
        try{
            $response=wp_safe_remote_get('https://www.tcmb.gov.tr/kurlar/today.xml',array('timeout'=>15,'redirection'=>2,'user-agent'=>'ArslanCurrencyManager/'.ACM_VERSION));
            if(is_wp_error($response))throw new RuntimeException($response->get_error_message());
            if((int)wp_remote_retrieve_response_code($response)!==200)throw new RuntimeException('TCMB HTTP yanıtı '.wp_remote_retrieve_response_code($response));
            $body=wp_remote_retrieve_body($response);libxml_use_internal_errors(true);$xml=simplexml_load_string($body,'SimpleXMLElement',LIBXML_NONET|LIBXML_NOCDATA);
            if(!$xml)throw new RuntimeException('TCMB XML verisi okunamadı.');
            $date=(string)($xml['Tarih']??'');$parsed=\DateTimeImmutable::createFromFormat('d.m.Y',$date);if(!$parsed)throw new RuntimeException('TCMB kur tarihi geçersiz.');
            $rate_date=$parsed->format('Y-m-d');$found=array();foreach($xml->Currency as $row){$code=strtoupper((string)$row['CurrencyCode']);if(in_array($code,$auto,true)){$value=(float)str_replace(',','.',trim((string)$row->ForexSelling));$unit=max(1,(int)$row->Unit);$value=$value/$unit;if($value>0&&is_finite($value))$found[$code]=$value;}}
            foreach($auto as $currency)if(!isset($found[$currency]))throw new RuntimeException("$currency döviz satış kuru bulunamadı.");
            $updated=array();foreach($auto as $currency){$previous=(float)($state[$currency]['rate']??0);$state[$currency]=array('rate'=>$found[$currency],'rate_date'=>$rate_date,'checked_at'=>$now,'fetched_at'=>$now,'last_error'=>'');$this->history($currency,$found[$currency],'tcmb','success','TCMB kuru alındı.',0,$rate_date);if(abs($previous-$found[$currency])>0.00000001){$updated[]=$currency;Products::instance()->queue_reprice($currency);}}
            update_option('acm_rate_state',$state,false);return array('updated'=>$updated,'message'=>'TCMB kurları başarıyla kontrol edildi.','rate_date'=>$rate_date);
        }catch(\Throwable $e){foreach($auto as $currency){$state[$currency]=wp_parse_args($state[$currency]??array(),array('rate'=>null,'rate_date'=>'','fetched_at'=>''));$state[$currency]['checked_at']=$now;$state[$currency]['last_error']=$e->getMessage();$this->history($currency,$state[$currency]['rate']?:null,'tcmb','error',$e->getMessage(),0,$state[$currency]['rate_date']?:null);}update_option('acm_rate_state',$state,false);if($manual_request)throw new RuntimeException('TCMB kurları alınamadı: '.$e->getMessage());return array('updated'=>array(),'message'=>$e->getMessage());}
    }

    private function history(string $currency,?float $rate,string $source,string $status,string $message,int $user_id,?string $rate_date): void {
        global $wpdb;$wpdb->insert($wpdb->prefix.'acm_rate_history',array('currency'=>$currency,'rate'=>$rate,'source'=>$source,'rate_date'=>$rate_date,'status'=>$status,'message'=>$message,'user_id'=>$user_id,'created_at'=>current_time('mysql',true)));
    }
}
