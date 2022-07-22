<?php

namespace Custom\Session;

use Common\Model\SubFanclubTable;
use User\Model\DefaultTable;
use Fansite\Model\FanclubTable;

class UserFunc
{

	public function getConfig(){
		global $_SVR_CONFIG;
		if($_SVR_CONFIG==null){
			if($_SERVER['DOCUMENT_ROOT']!=''){
				if(is_file($_SERVER['DOCUMENT_ROOT'].'/../config/autoload/local.php')){
					$_SVR_CONFIG=require $_SERVER['DOCUMENT_ROOT'].'/../config/autoload/local.php';
				}else{
					$_SVR_CONFIG=require $_SERVER['DOCUMENT_ROOT'].'/../config/autoload/global.php';
				}
			}else{
				$phs=explode("/",$_SERVER['PHP_SELF']);
				$_SERVER['DOCUMENT_ROOT']='';
				for($i=1;$i<sizeof($phs)-2;$i++){
					$_SERVER['DOCUMENT_ROOT'].="/".$phs[$i];
				}
				if(is_file($_SERVER['DOCUMENT_ROOT'].'/config/autoload/local.php')){
					$_SVR_CONFIG=require $_SERVER['DOCUMENT_ROOT'].'/config/autoload/local.php';
				}else{
					$_SVR_CONFIG=require $_SERVER['DOCUMENT_ROOT'].'/config/autoload/global.php';
				}
			}
		}
		return $_SVR_CONFIG;
	}



	public function UserNickNameLoader($user_idx){
		global $_USER_NICKNAME_INFO;
		if($user_idx==''){
			$user_idx=$_SESSION['userInfo']['user_idx'];
		}
		if($user_idx==''){
			return false;
		}else{
			if($_USER_NICKNAME_INFO[$user_idx]==null){
				$tbl= new DefaultTable();
				$userInfo=$tbl->getuserinfoWithIdx($user_idx)->current();
				$_USER_NICKNAME_INFO[$user_idx]="<span class='userNickname' data-value='".$user_idx."'>".$userInfo['nickname']."</span>";
			}
			return $_USER_NICKNAME_INFO[$user_idx];
		}
	}

	public function FanclubNickNameLoader($fanclub_url,$user_idx,$fanclub_idx=''){
		global $_FANCLUB_USER_NICKNAME_INFO;
		if($user_idx==''){
			$user_idx=$_SESSION['userInfo']['user_idx'];
		}
		if($user_idx==''){
			return false;
		}else{
			if($_FANCLUB_USER_NICKNAME_INFO[$user_idx]==null){
				$tbl= new FanclubTable();
				if($fanclub_idx!='' && $fanclub_url==''){
					$param=array("fanclub_url"=>'',"fanclub_idx"=>$fanclub_idx,"user_idx"=>$user_idx);
					$userInfo=$tbl->getUserFanclubInfo($param);
				}else{
					$userInfo=$tbl->getUserFanclubInfoIdx($fanclub_url,$user_idx);
				}
				$_FANCLUB_USER_NICKNAME_INFO[$user_idx]="<span class='fanclubUserNickname' data-value='".$user_idx."' data-fanclub-value='".$userInfo['fanclub_idx']."'>";
				if($userInfo['user_type']=='sns'){
					$_FANCLUB_USER_NICKNAME_INFO[$user_idx].="<img src='/img/icon/icon_".$userInfo['sns_type'].".png' style='width:18px;height:18px;'/> ";
				}
				$_FANCLUB_USER_NICKNAME_INFO[$user_idx].=$userInfo['nickname']."</span>";
			}
			return $_FANCLUB_USER_NICKNAME_INFO[$user_idx];
		}
	}
}