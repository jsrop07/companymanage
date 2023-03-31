<?php
namespace Batch\Model;
use Zend\Db\Adapter\Adapter;
use Zend\Db\ResultSet\ResultSet;
use Zend\Db\TableGateway\TableGateway;
use Zend\Db\Sql\Select;
use Zend\Db\Sql\Insert;
use Zend\Db\Sql\Sql;
use Zend\Db\Sql\Predicate\Expression;


class MailTable {

    public function __construct()
    {
        $config=\Custom\Session\UserFunc::getConfig();
        $dbArr=$config['db'];
        $this->adapter = new Adapter($dbArr);
        $this->sql=new Sql($this->adapter);
        $this->config=$config;
    }




    public function curlss($r,$hassio_key){
        $data=$r;
        $data['attributes']=$r;
        $data['attributes']["friendly_name"]=$r['name'];
        $datas=json_encode($data);
        $ch = curl_init("https://drapiecex.asuscomm.com/api/states/".$r['id']);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);
        curl_setopt($ch , CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, (array('Authorization: Bearer '.$hassio_key, 'accept: application/json', 'Content-type: application/json')));
        curl_setopt($ch, CURLOPT_POSTFIELDS, $datas);
        $output = curl_exec($ch);
//        echo "DATA:";print_r($output);echo ":DATAEND\n";
    }
    public function mailExecerImap($mail,$nono,$config){
        unset($row);
        $message = $mail->getMessage($nono);
        $row['num']=$nono;
        $ah=$message->getHeaders();
        $row['subject']=$message->getHeader('subject','string');
        $row['type']=$message->contentType;
        $row['from']=$message->from;
        $row['date']=$message->getHeader('date', 'string');

        $exp=explode("<",$row['from']);
        if($exp[1]==''){
            $row['from_email']=$exp[0];
        }else{
            $row['from_email']=substr($exp[1],0,strlen($exp[1])-1);
        }
        $row['from']=$exp[0];

        if (isset($message->cc)) { // or $message->headerExists('cc');
            $row['cc'] = $message->cc;
        }
        $row['header']=$message->getHeader('received', 'array');
        $row['contents']= $message->getContent();
        $row['original_contents']=$row['contents'];
        $row=$this->mailDecrypter($row);
        return $row;
    }

    public function mailDecrypter($row){
        if(strstr(strtoupper($row['type']),"ISO-2022-JP")){
            $row['contents']=iconv('ISO-2022-JP','UTF-8',$row['contents']); 
        }
        if(strstr($row['contents'],"Content-Transfer-Encoding: 7bit")){
            $strlen=explode("\r",$row['contents']);
            $row['contents']='';
            foreach($strlen as $sl){
                $row['contents'].=iconv('ISO-2022-JP','UTF-8',$sl);
            }
        }
        if(strstr($row['contents'],"Content-Transfer-Encoding: 7bit")){
            $exp=explode('Content-Transfer-Encoding: 7bit',$row['contents']);
            $row['contents']=$exp[1];
        }
        if(strstr($row['contents'],"Content-Transfer-Encoding: 8bit")){
            $exp=explode('Content-Transfer-Encoding: 8bit',$row['contents']);
            $row['contents']=$exp[1];
        }
        if(!strstr($row['contents'],"い")){
            $strlen=explode("\r",$row['original_contents']);
            $row['contents']='';
            foreach($strlen as $sl){
                $row['contents'].=iconv('ISO-2022-JP','UTF-8',$sl);
            }
        }
        if(!strstr($row['contents'],"い")){
            $strlen=explode("\r",$row['original_contents']);
            $row['contents']='';
            foreach($strlen as $sl){
                $row['contents'].=iconv('SJIS','UTF-8',$sl);
            }
        }
        if(!strstr($row['contents'],"い")){
            $strlen=explode("\r",$row['original_contents']);
            $row['contents']='';
            foreach($strlen as $sl){
                $row['contents'].=iconv('SJIS-win','UTF-8',$sl);
            }
        }
        if(!strstr($row['contents'],"い")){
            $strlen=explode("\r",$row['original_contents']);
            $row['contents']='';
            foreach($strlen as $sl){
                $row['contents'].=iconv('EUC-JP','UTF-8',$sl);
            }
        }
        if(!strstr($row['contents'],"い")){
            $row['contents']=convert_uudecode($row['original_contents']);
        }
        if(!strstr($row['contents'],"い")){
            $strlen=explode("\r",$row['original_contents']);
            $row['contents']='';
            foreach($strlen as $sl){
                $row['contents'].=imap_base64($sl);
            }
        }
        if(!strstr($row['contents'],"い")){
            $strlen=explode("\r",$row['original_contents']);
            $row['contents']='';
            foreach($strlen as $sl){
                $row['contents'].=imap_binary($sl);
            }
        }
        if(!strstr($row['contents'],"い")){
            $strlen=explode("\r",$row['original_contents']);
            $row['contents']='';
            $row['contents'].=quoted_printable_decode($row['original_contents']);
        }
        if(!strstr($row['contents'],"い")){
            $strlen=explode("\r",$row['original_contents']);
            $row['contents'].=quoted_printable_decode(imap_8bit($row['original_contents']));
            $strlen=explode("\r",$row['contents']);
            $row['contents']='';
            foreach($strlen as $sl){
                $row['contents'].=iconv('ISO-2022-JP','UTF-8',$sl);
            }
        }
        if(!strstr($row['contents'],"い")){
            $strlen=explode("\r",$row['original_contents']);
            $row['contents']='';
            foreach($strlen as $sl){
                $row['contents'].=imap_utf8($sl);
            }
        }
        if(!strstr($row['contents'],"い")){
            $row['contents']=$row['original_contents'];
        }
        $exp1=explode("attachment",$row['contents']);
        $row['contents']=$exp1[0];
        if(!strstr($row['contents'],"い") && !strstr($row['contents'],"す")){
            if(strstr($row['contents'],"base64")){
                $exp1=explode("\n",$row['contents']);
                $start='';
                for($i=0;$i<sizeof($exp1);$i++){
                    if(strstr($exp1[$i],"base64")){
                        if(strlen(str_replace("\r","",$exp1[$i+1]))<=3){$start=$i+2;}
                        if(strlen(str_replace("\r","",$exp1[$i+2]))<=3){$start=$i+3;}
                        if(strlen(str_replace("\r","",$exp1[$i+3]))<=3){$start=$i+4;}
                        if(strlen(str_replace("\r","",$exp1[$i+4]))<=3){$start=$i+5;}
                        if(strlen(str_replace("\r","",$exp1[$i+5]))<=3){$start=$i+6;}
                        if($start!=''){
                            $i=sizeof($exp1);
                            continue;
                        }
                    }
                }
                $hashes='';
                for($i=$start;$i<sizeof($exp1);$i++){
                    $hashes.=$exp1[$i]."\n";
                    if(strlen(str_replace("\r","",$exp1[$i]))<=3){
                        $i=sizeof($exp1);
                        continue;
                    }
                }
                $exp=explode("--",$hashes);
                $hashes=$exp[0];
                $row['contents']=base64_decode($hashes);
            }
        }
        $row['modified_original_contents']=$row['contents'];
        return $row;
    }

    public function mailCascade($row,$config){
        $this->config=$config;
        $row['contents']=strip_tags($row['contents']);
        $row['subject']=strip_tags($row['subject']);
        $filter_job=array("人数","外国籍不可","技術者を探して","対応可能な技術者","技術者の提案","案件に相当する","外国籍可","服装","案件のご紹介","ご紹介の程お願い","募集","場所","案件情報をご紹介","ご提案を賜りたく","案件番号","案件名","案件内容","必須","期間","定員","外国籍NG","面談回数");
        $filter_human=array("名前","氏名","単価","所属","学びました","技術者がおります","技術者をご紹介","経験があり","人物です","希望単金","希望単価","ｲﾆｼｬﾙ","高い要員です","該当案件","要員の情報を","経験してきました","勉強しました","得意な事は");
        $jobplus=0;
        foreach($filter_job as $fj){
            if(strstr(str_replace(" ","",str_replace("　","",$row['contents'])),$fj)){
                $jobplus++;
            }
        }
        $humanplus=0;
        foreach($filter_human as $fj){
            if(strstr(str_replace(" ","",str_replace("　","",$row['contents'])),$fj)){
                $humanplus++;
            }
        }
        $keyword_skill=$this->config['salesinfo']['keyword_skill'];
        foreach($keyword_skill as $s){
            if(strstr($row['contents'],$s)){
                $skill[]=$s;
                $row['contents']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['contents']);
            }
            if(strstr($row['subject'],$s)){
                $skill[]=$s;
                $row['subject']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['subject']);
            }
        }
        /* C 를 검색하자 */
        $s="C,";
        if(strstr($row['contents'],$s)){
            $skill[]=$s; $row['contents']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['contents']); }
        if(strstr($row['subject'],$s)){ $skill[]=$s; $row['subject']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['subject']); }
        $s="C/";
        if(strstr($row['contents'],$s)){
            $skill[]=$s; $row['contents']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['contents']); }
        if(strstr($row['subject'],$s)){ $skill[]=$s; $row['subject']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['subject']); }
        $s="C\\";
        if(strstr($row['contents'],$s)){
            $skill[]=$s; $row['contents']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['contents']); }
        if(strstr($row['subject'],$s)){ $skill[]=$s; $row['subject']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['subject']); }
        $s="C ";
        if(strstr($row['contents'],$s)){
            $skill[]=$s; $row['contents']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['contents']); }
        if(strstr($row['subject'],$s)){ $skill[]=$s; $row['subject']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['subject']); }
        $s="Ｃ，";
        if(strstr($row['contents'],$s)){
            $skill[]=$s; $row['contents']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['contents']); }
        if(strstr($row['subject'],$s)){ $skill[]=$s; $row['subject']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['subject']); }
       $s="Ｃ、";
        if(strstr($row['contents'],$s)){
            $skill[]=$s; $row['contents']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['contents']); }
        if(strstr($row['subject'],$s)){ $skill[]=$s; $row['subject']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['subject']); }
        $s="Ｃ／";
        if(strstr($row['contents'],$s)){
            $skill[]=$s; $row['contents']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['contents']); }
        if(strstr($row['subject'],$s)){ $skill[]=$s; $row['subject']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['subject']); }
        $s="Ｃ￥";
        if(strstr($row['contents'],$s)){
            $skill[]=$s; $row['contents']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['contents']); }
        if(strstr($row['subject'],$s)){ $skill[]=$s; $row['subject']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['subject']); }
        $s="Ｃ　";
        if(strstr($row['contents'],$s)){
            $skill[]=$s; $row['contents']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['contents']); }
        if(strstr($row['subject'],$s)){ $skill[]=$s; $row['subject']=str_replace($s,"<span style='color:#aa0000'>".$s."</span>",$row['subject']); }
        $skill=@array_unique($skill);
        $row['skill']=$skill;
        unset($skill);
        $keyword_fore=array("外国籍不可","外国籍NG","外国籍： 不可","日本人限定","外国籍：不可","【外国籍】不可","外国籍　不可","外国籍は、NG","外国籍はNG","日本国籍限定","日本籍を希望","外国籍の方はご遠慮","【外国籍】：不可","外国籍の方不可","外国籍 ： 不可"," 外国籍、個人事業主の方はＮＧ","外国籍の方は不可","外国籍：　不可","日本籍を希望","【外国籍】\n不可","【外国籍】\r\n不可");
        foreach($keyword_fore as $s){
            if(strstr($row['contents'],$s)){
                $fori[]="外国籍不可";
                $row['contents']=str_replace($s,"<span style='color:#00aa00'>".$s."</span>",$row['contents']);
            }
            if(strstr($row['subject'],$s)){
                $fori[]="外国籍不可";
                $row['subject']=str_replace($s,"<span style='color:#00aa00'>".$s."</span>",$row['subject']);
            }
        }
        $fori=@array_unique($fori);
        $row['fori']=$fori;
        unset($fori);
        $keyword_foreok=array("外国籍：可","外国籍可","外国籍応相談","【外国籍】\n可","【外国籍】\r\n可","外国籍の場合","外国籍の場合","外国籍： 可","【外国籍】：可","外国籍の方提案可能");
        foreach($keyword_foreok as $s){
            if(strstr($row['contents'],$s)){
                $foriok[]=$s;
                $row['contents']=str_replace($s,"<span style='color:#00aa00'>".$s."</span>",$row['contents']);
            }
            if(strstr($row['subject'],$s)){
                $foriok[]=$s;
                $row['subject']=str_replace($s,"<span style='color:#00aa00'>".$s."</span>",$row['subject']);
            }
        }
        $foriok=@array_unique($foriok);
        $row['foriok']=$foriok;
        unset($foriok);
        $row['score']=$jobplus." / ".$humanplus;
        if($jobplus>$humanplus){
            $row['stype']='job';
            if($row['fori']!=''){
                $row['sfori']='no';
            }else{
                $row['sfori']='ok';
            }
        }else if($jobplus<$humanplus){
            $row['stype']='human';
        }else{
            $row['stype']='none';
        }
        $keyword_job=array("電話応対","メール対応","出張手配","SNSサーバサイド","ネットワーク構築","IPネットワーク","保守障害対応","各種設計・構築業務","社内SE業務","ヘルプデスク業務","移行システム上流工程","BIシステムの設計","BIシステムの構築","PL経験","アプリ開発","ベンダ管理","基幹システム","WEBシステム","管理資料作成","電子決済サービス","基本設計","FW使用","決済サービス構築","PMO業務","マネジメント支援","運用スクリプトの作成","資料作成業務","office系","アプリのパッチ適用作業","ミドル","保全業務システム","調査分析","要件定義","生保業務","要件整理","サイト更改","問い合わせ対応","契約管理","エラー解析","webサイト","SNMPマネージャ","データメンテナンス","CMS","BtoC","WBS作成","計画概要策定","企画書","提案書","ゲーム開発","SE募集","銀行社内システム開発","検証");
        foreach($keyword_job as $s){
            if(strstr($row['contents'],$s)){
                $job[]=$s;
                $row['contents']=str_replace($s,"<span style='color:#00aa00'>".$s."</span>",$row['contents']);
            }
            if(strstr($row['subject'],$s)){
                $job[]=$s;
                $row['subject']=str_replace($s,"<span style='color:#00aa00'>".$s."</span>",$row['subject']);
            }
        }
        foreach($keyword_skill as $s){
            if(strstr($row['contents'],$s)){
                $job[]=$s;
                $row['contents']=str_replace($s,"<span style='color:#00aa00'>".$s."</span>",$row['contents']);
            }
            if(strstr($row['subject'],$s)){
                $job[]=$s;
                $row['subject']=str_replace($s,"<span style='color:#00aa00'>".$s."</span>",$row['subject']);
            }
        }
        $job=@array_unique($job);
        $row['job']=$job;
        unset($job);
        $trow=str_replace("　","",str_replace(" ","",mb_convert_kana(strip_tags($row['contents']),"as")));
        $exp1=explode("人数",$trow);
        if($exp1[1]==''){
            $exp1=explode("募集人数",$trow);
            if($exp1[1]==''){
                $exp1=explode("募集枠",$trow);
            }
        }
        if($exp1[1]!=''){
            $exp2=explode("\n",$exp1[1]);

            $nin=explode("人",$exp2[0]);
            if($nin[1]==''){
                $nin=explode("名",$exp2[0]);
            }
            $ninsu=preg_replace("/[^0-9]*/s","",$nin[0]);

            $row['ninnsu']=$ninsu;
        }
        unset($ninsu);
        $exp1=explode("年齢",$trow);
        if($exp1[1]==''){
            $exp1=explode("年齢",$trow);
            if($exp1[1]==''){
                $exp1=explode("年齢",$trow);
            }
        }
        if($exp1[1]!=''){
            $exp2=explode("\n",$exp1[1]);
            $age=preg_replace("/[^0-9]*/s","",$exp2[0]);
            $row['age']=$age;
        }
        if($row['age']==''){
            $exp1=explode("代まで",$trow);
            if($exp1[1]!=''){
                $exp2=explode("\n",$exp1[0]);
                $age=preg_replace("/[^0-9]*/s","",$exp2[sizeof($exp2)-1]);
                $row['age']=$age;
            }else{
                $exp1=explode("歳くらい",$trow);
                if($exp1[1]!=''){
                    $exp2=explode("\n",$exp1[0]);
                    $age=preg_replace("/[^0-9]*/s","",$exp2[sizeof($exp2)-1]);
                    $row['age']=$age;
                }else{
                    $exp1=explode("歳程度まで",$trow);
                    if($exp1[1]!=''){
                        $exp2=explode("\n",$exp1[0]);
                        $age=preg_replace("/[^0-9]*/s","",$exp2[sizeof($exp2)-1]);
                        $row['age']=$age;
                    }else{
                        $exp1=explode("歳",$trow);
                        if($exp1[1]!=''){
                            $exp2=explode("\n",$exp1[0]);
                            $age=preg_replace("/[^0-9]*/s","",$exp2[sizeof($exp2)-1]);
                            $row['age']=$age;
                        }

                    }
                }
            }
        }
        unset($age);
        if($row['stype']=='human'){
            if($row['age']>80){
                $exp1=explode("歳",$trow);
                $exp2=substr($exp1[0],-2,2);
                if(is_numeric($exp2)){
                    $row['age']=$exp2;
                }
            }
        }
        $place_exists=false;
        $exp1=explode("作業場所",$trow);
        if($exp1[1]==''){
            $exp1=explode("場所",$trow);
            if($exp1[1]==''){
                $exp1=explode("勤務地",$trow);
                if($exp1[1]==''){
                
                }
            }else{
                $place_exists=true;
            }
        }else{
            $place_exists=true;
        }
        if($exp1[1]!=''){
            $exp2=explode("\n",$exp1[1]);
            $mayberow=$exp2[1];
            $place=$exp2[0];
            $row['place']=$place;
            $row['place']=str_replace("：","",str_replace("\r","",str_replace(" ","",str_replace(":","",$row['place']))));
        }
        if(strstr($row['place'],"900") || strstr($row['place'],"930") || strstr($row['place'],"830") || strstr($row['place'],"800")){
            $rp=explode("9",$row['place']);
            if($rp[1]==''){
                $rp=explode("8",$row['place']);
            }
            $row['place']=$rp[0];
        }
        $row['place']=str_replace("・","",str_replace("（","",str_replace("）","",str_replace("(","",str_replace(")","",str_replace("\r","",str_replace(" ","",str_replace("万","",str_replace("】","",$row['place'])))))))));
        if($row['place']==''){
            $row['place']=str_replace("・","",str_replace("（","",str_replace("）","",str_replace("(","",str_replace(")","",str_replace("\r","",str_replace(" ","",str_replace("万","",str_replace("】","",$mayberow)))))))));
        }
        unset($place);
        if($row['place']==''){
            preg_match_all("/最寄り(.+)\n/", $row['contents'], $match);
            if($match[1][0]==''){
                preg_match_all("/最寄(.+)\n/", $row['contents'], $match);
                if($match[1][0]==''){
                    preg_match_all("/最　寄(.+)\n/", $row['contents'], $match);
                }
            }

            $match[1]=str_replace("駅】","",str_replace("駅：","",str_replace("駅:","",str_replace("駅 ","",str_replace("駅　","",$match[1])))));

            $match[1]=str_replace("】","",str_replace("：","",str_replace(":","",str_replace(" ","",str_replace("　","",$match[1])))));
            $row['place']=$match[1][0];
        }
        $place_exists=false;
        $exp1=explode("稼働開始",$trow);
        if($exp1[1]==''){
            $exp1=explode("作業期間",$trow);
            if($exp1[1]==''){
                $exp1=explode("期間",$trow);
                if($exp1[1]==''){
                    $exp1=explode("参画時期",$trow);
                }else{
                    $place_exists=true;
                }
            }
        }else{
            $place_exists=true;
        }
        if($exp1[1]!=''){
            $exp2=explode("\n",$exp1[1]);
            $kikan=$exp2[0];
            $row['kikan']=$kikan;
            $row['kikan']=str_replace("・","",str_replace("：","",str_replace("\r","",str_replace(" ","",str_replace(":","",$row['kikan'])))));
        }
        $ki=explode("(",$row['kikan']);
        $row['kikan']=$ki[0];
        $row['kikan']=str_replace("・","",str_replace("（","",str_replace("）","",str_replace("(","",str_replace(")","",str_replace("\r","",str_replace(" ","",str_replace("万","",str_replace("】","",$row['kikan'])))))))));
        if($row['kikan']==''){
            $row['kikan']=$exp2[1];
        }
        $row['kikan']=str_replace("・","",str_replace("（","",str_replace("）","",str_replace("(","",str_replace(")","",str_replace("\r","",str_replace(" ","",str_replace("万","",str_replace("】","",$row['kikan'])))))))));
        unset($kikan);
        $startdate=mb_substr($row['kikan'],0,10,'UTF-8');
        $enddate=mb_substr($row['kikan'],-10,10,'UTF-8');
        if(strlen($startdate)>10){
            $startdate=mb_substr($row['kikan'],0,9,'UTF-8');
        }
        if(strlen($enddate)>10){
            $enddate=mb_substr($row['kikan'],-9,9,'UTF-8');
        }
        $row['startdate']=date("Y-m-d",strtotime($startdate));
        $row['enddate']=date("Y-m-d",strtotime($enddate));
        if($row['startdate']=='1970-01-01'){
            $startdate=mb_substr($row['kikan'],0,8,'UTF-8');
            $row['startdate']=date("Y-m-d",strtotime($startdate));
        }
        if($row['enddate']=='1970-01-01'){
            $enddate=mb_substr($row['kikan'],-8,8,'UTF-8');
            $row['enddate']=date("Y-m-d",strtotime($enddate));
        }
        if($row['startdate']=='1970-01-01'){
            $row['startdate']=null;
        }
        if($row['enddate']=='1970-01-01'){
            $row['enddate']=null;
        }
        if($row['stype']=='human'){
            preg_match_all("/稼動可能日】(.+)\n/", $row['contents'], $match);
            if($match[1][0]==''){

                preg_match_all("/稼　動】(.+)\n/", $row['contents'], $match);
                if($match[1][0]==''){
                preg_match_all("/稼働：(.+)\n/", $row['contents'], $match);
                if($match[1][0]==''){
                preg_match_all("/稼動　：(.+)\n/", $row['contents'], $match);
                if($match[1][0]==''){
                preg_match_all("/稼　動：(.+)\n/", $row['contents'], $match);
                if($match[1][0]==''){
                preg_match_all("/稼 働：(.+)\n/", $row['contents'], $match);
                if($match[1][0]==''){
                preg_match_all("/稼働可能：(.+)\n/", $row['contents'], $match);
                if($match[1][0]==''){


                    preg_match_all("/稼動開始(.+)\n/", $row['contents'], $match);
                    if($match[1][0]==''){
                        preg_match_all("/時　期】(.+)\n/", $row['contents'], $match);
                        if($match[1][0]==''){
                            preg_match_all("/開始日(.+)\n/", $row['contents'], $match);
                            if($match[1][0]==''){
                                preg_match_all("/稼　働(.+)\n/", $row['contents'], $match);
                                if($match[1][0]==''){
                                    preg_match_all("/稼動：(.+)\n/", $row['contents'], $match);
                                    if($match[1][0]==''){
                                        preg_match_all("/稼働　(.+)\n/", $row['contents'], $match);
                                        if($match[1][0]==''){
                                            preg_match_all("/稼 働…(.+)\n/", $row['contents'], $match);
                                            if($match[1][0]==''){
                                                preg_match_all("/稼働】(.+)\n/", $row['contents'], $match);
                                                if($match[1][0]==''){
                
                                                    preg_match_all("/稼働日(.+)\n/", $row['contents'], $match);
                                                    if($match[1][0]==''){
                                                        preg_match_all("/就業(.+)\n/", $row['contents'], $match);
                                                        if($match[1][0]==''){
                                                            preg_match_all("/開始(.+)\n/", $row['contents'], $match);
                                                            if($match[1][0]==''){
                                                                preg_match_all("/稼　　働(.+)\n/", $row['contents'], $match);
                                                                if($match[1][0]==''){
                                                                    preg_match_all("/可能日(.+)\n/", $row['contents'], $match);
                                                                    if($match[1][0]==''){
                                                                            preg_match_all("/稼動】(.+)\n/", $row['contents'], $match);
                                                                            if($match[1][0]==''){
                                                                                preg_match_all("/稼働時期(.+)\n/", $row['contents'], $match);
                                                                                if($match[1][0]==''){
                                                                                }

                                                                            }
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                    }
                }
                }
                }
                }
            }
            }

            $match[1]=str_replace("\r","",str_replace("\n","",str_replace("駅:","",str_replace("駅 ","",str_replace("駅　","",$match[1])))));

            $match[1]=str_replace("】","",str_replace("：","",str_replace(":","",str_replace(" ","",str_replace("　","",$match[1])))));
            $row['kikan']=$match[1][0];


            $keyword_kikan=array("即稼働可能","即稼動可能");
            foreach($keyword_kikan as $s){
                if(strstr($row['contents'],$s)){
                    $fori=$s;
                    $row['contents']=str_replace($s,"<span style='color:#00aa00'>".$s."</span>",$row['contents']);
                }
                if(strstr($row['subject'],$s)){
                    $fori=$s;
                    $row['subject']=str_replace($s,"<span style='color:#00aa00'>".$s."</span>",$row['subject']);
                }
            }
            if($fori!=''){
                $row['kikan']=$fori;
            }
            unset($fori);

            if(strstr($row['contents'],"から稼動可能") || strstr($row['contents'],"から稼働可能")){
                $exp1=explode("から稼動可能",$row['contents']);
                if($exp1[1]==''){
                    $exp1=explode("から稼働可能",$row['contents']);
                }
                $exp2=explode("\n",$exp1[sizeof($exp1[0])-1]);
                $exp2[sizeof($exp2)-1]=str_replace("\r","",str_replace("\n","",str_replace("駅:","",str_replace("駅 ","",str_replace("駅　","",$exp2[sizeof($exp2)-1])))));

                $exp2[sizeof($exp2)-1]=str_replace("】","",str_replace("：","",str_replace(":","",str_replace(" ","",str_replace("　","",$exp2[sizeof($exp2)-1])))));
                $row['kikan']=$exp2[sizeof($exp2)-1]."から稼動可能";
            }
        }
        $trow=str_replace("スキル見合","",str_replace("スキル見合い","",$trow));
        $exp1=explode("万円",$trow);
        if($exp1[1]==''){
            $exp1=explode("万",$trow);
            if($exp1[1]==''){
            }
        }
        if($exp1[2]!=''){
            $exp2=explode("\n",$exp1[1]);
            $expri=$exp2[sizeof($exp2)-1];
            $exp1=explode(" ",$expri);
            if($exp1[1]==''){
                $exp1=explode(":",$expri);
                if($exp1[1]==''){
                    $exp1=explode("：",$expri);
                    if($exp1[1]==''){
                        $exp1=explode("　",$expri);
                        if($exp1[1]==''){
                            $exp1=explode("】",$expri);
                            if($exp1[1]==''){
                                $exp1=explode("単金",$expri);
                                if($exp1[1]==''){  
                                    $exp1=explode("…",$expri);
                                    if($exp1[1]==''){  
                                        $exp1=explode("単価",$expri);
                                        if($exp1[1]==''){  
                                            $exp1=explode("〜",$expri);
                                            if($exp1[1]==''){  
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            $price=$exp1[1];
            $row['price']=$price;
            $row['price']=str_replace("：","",str_replace(":","",str_replace("；","",str_replace(";","",$row['price']))));
            unset($exp1);
        }

        if($exp1[1]!=''){
            $exp2=explode("\n",$exp1[0]);
            $expri=$exp2[sizeof($exp2)-1];
            $exp1=explode(" ",$expri);
            if($exp1[1]==''){
                $exp1=explode(":",$expri);
                if($exp1[1]==''){
                    $exp1=explode("：",$expri);
                    if($exp1[1]==''){
                        $exp1=explode("　",$expri);
                        if($exp1[1]==''){
                            $exp1=explode("】",$expri);
                            if($exp1[1]==''){
                                $exp1=explode("単金",$expri);
                                if($exp1[1]==''){  
                                    $exp1=explode("…",$expri);
                                    if($exp1[1]==''){  
                                        $exp1=explode("単価",$expri);
                                        if($exp1[1]==''){  
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            $price=$exp1[1];
            $row['price']=$price;
            $row['price']=str_replace("：","",str_replace(":","",str_replace("；","",str_replace(";","",$row['price']))));
        }
        if($row['price']==''){
            $exp1=explode("単金",$trow);
            if($exp1[1]==''){
                $exp1=explode("相談",$trow);
                if($exp1[1]==''){
                    $exp1=explode("金額.",$trow);
                    if($exp1[1]==''){
                        $exp1=explode("単価",$trow);
                    }
                }
            }
            $exp2=explode("\n",$exp1[1]);
            if(strstr($exp2[1],"提示")){
                $row['price']="提示";
            }else if(strstr($exp2[1],"相談")){
                $row['price']="相談";
            }else{
                $row['price']=$exp2[1];
            }
        }

        if($row['stype']=='human'){
            if(!is_numeric($row['price'])){
                $row['price']='';
            }
        }
        if(strstr($row['price'],"h")){
            $row['price']='';
        }
        $row['price']=mb_substr($row['price'],0,30,'UTF-8');
        $pt=explode("(",$row['price']);
        $row['price']=$pt[0];
        $row['price']=str_replace("・","",str_replace("目安","",str_replace("：","",str_replace(":","",$row['price']))));
        $row['price']=str_replace("※","",str_replace("範囲","",$row['price']));
        $row['price']=str_replace("MAX","〜",str_replace("Max","〜",str_replace("（","",str_replace("）","",str_replace("(","",str_replace(")","",str_replace("\r","",str_replace("程度","",str_replace(" ","",str_replace("万","",str_replace("】","",$row['price'])))))))))));
        unset($price);
        $exp1=explode("案件名　",$row['modified_original_contents']);
        if($exp1[1]==''){
            $exp1=explode("案件名：",$row['modified_original_contents']);
            if($exp1[1]==''){
                $exp1=explode("案件名:",$row['modified_original_contents']);
                if($exp1[1]==''){
                    $exp1=explode("案件名】",$row['modified_original_contents']);
                    if($exp1[1]==''){
                        $exp1=explode("案件概要",$row['modified_original_contents']);
                        if($exp1[1]==''){
                            $exp1=explode("作業内容",$row['modified_original_contents']);
                            if($exp1[1]==''){
                                $exp1=explode("案　件　",$row['modified_original_contents']);
                                if($exp1[1]==''){
                                    $exp1=explode("案　件】",$row['modified_original_contents']);
                                    if($exp1[1]==''){
                                        $exp1=explode("概要：",$row['modified_original_contents']);
                                        if($exp1[1]==''){
                                            $exp1=explode("案件；",$row['modified_original_contents']);
                                            if($exp1[1]==''){

                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        $exp2=explode("\n",$exp1[1]);
        $row['project_name']=$exp2[0];
        $pt=explode("(",$row['project_name']);
        $row['project_name']=str_replace(" ","",str_replace(":","",mb_convert_kana($pt[0],"as")));

        $exp1=explode("案件番号　",$row['modified_original_contents']);
        if($exp1[1]==''){
            $exp1=explode("案件番号：",$row['modified_original_contents']);
            if($exp1[1]==''){
                $exp1=explode("案件番号:",$row['modified_original_contents']);
                if($exp1[1]==''){
                }
            }
        }
        $exp2=explode("\n",$exp1[1]);
        $row['project_code']=$exp2[0];

        $exp2=explode("担当",$row['project_code']);
        $row['project_code']=$exp2[0];

        $pt=explode("(",$row['project_code']);
        $row['project_code']=str_replace(" ","",mb_convert_kana($pt[0],"as"));
        if(strstr($row['contents'],"男性")){
            $row['sex']='male';
        }
        if(strstr($row['contents'],"女性")){
            $row['sex']='female';
        }
        return $row;
    }




	
}