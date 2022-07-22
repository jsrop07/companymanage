<?php
namespace Custom\Session;
use User\Model\DefaultTable;

class UserFunc
{

	public function getConfig($debug=false){
		/*debug*/if($debug==true){echo "getconfig-1<br/>";}
		global $_SVR_CONFIG;
		if($_SVR_CONFIG==null){
			if($_SERVER['DOCUMENT_ROOT']!=''){
				/*debug*/if($debug==true){echo "getconfig-2-1-1<br/>";}
				if(is_file($_SERVER['DOCUMENT_ROOT'].'/../config/autoload/local.php')){
				/*debug*/if($debug==true){echo "getconfig-2-1-2<br/>";}
					$_SVR_CONFIG=require $_SERVER['DOCUMENT_ROOT'].'/../config/autoload/local.php';
				}else{
				/*debug*/if($debug==true){echo "getconfig-2-1-3<br/>";}
					$_SVR_CONFIG=require $_SERVER['DOCUMENT_ROOT'].'/../config/autoload/global.php';
				}
			}else{
				/*debug*/if($debug==true){echo "getconfig-2-2-1<br/>";}
				$phs=explode("/",$_SERVER['PHP_SELF']);
				$_SERVER['DOCUMENT_ROOT']='';
				for($i=1;$i<sizeof($phs)-2;$i++){
					$_SERVER['DOCUMENT_ROOT'].="/".$phs[$i];
				}
				/*debug*/if($debug==true){echo "getconfig-2-2-2<br/>";}

				if(is_file($_SERVER['DOCUMENT_ROOT'].'.\config\autoload\local.php')){
				/*debug*/if($debug==true){echo "getconfig-2-2-3<br/>";}
					$_SVR_CONFIG=require $_SERVER['DOCUMENT_ROOT'].'.\config\autoload\local.php';
				}else{
					if(is_file($_SERVER['DOCUMENT_ROOT'].'/config/autoload/local.php')){
				/*debug*/if($debug==true){echo "getconfig-2-2-4<br/>";}
						$_SVR_CONFIG=require $_SERVER['DOCUMENT_ROOT'].'/config/autoload/local.php';
					}else{
				/*debug*/if($debug==true){echo "getconfig-2-2-5<br/>";}
						$_SVR_CONFIG=require $_SERVER['DOCUMENT_ROOT'].'/config/autoload/global.php';
					}
				}
			}
		}
				/*debug*/if($debug==true){echo "<!--getconfig-3-->";}
		return $_SVR_CONFIG;
	}


	public function LogRecorder($params){
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		return $tbl->LogInserter($params);
	}

	public function calc_hours($sec){
        $hour=0;
        $min=0;
        $sec=intval($sec);
        if($sec>=60){
            $min=intval($sec/60);
            $sec=$sec-($min*60);
        }
        if($min>=60){
            $hour=intval($min/60);
            $min=$min-($hour*60);
        }

        $times['hour']=substr("000".$hour,-4,4);
        if($times['hour']<1000){
            $times['hour']=substr("000".$hour,-3,3);
        }
        if($times['hour']<100){
            $times['hour']=substr("000".$hour,-2,2);
        }
        $times['min']=substr("00".$min,-2,2);
        $times['sec']=substr("00".$sec,-2,2);
        $times['all']=$times['hour'].":".$times['min'];
        if($times['all']=="00:00"){
            $times['all']="-";
        }
        if(intval($times['min'])!=0){
	        $times['kanji']=intval($times['hour'])."時間".intval($times['min'])."分";
	    }else{
	    	$times['kanji']=intval($times['hour'])."時間";
	    }
        return $times;
    }
}
