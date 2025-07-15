<?php 
session_start();
if(isset($_GET['apw'])){
	if($_GET['apw']=='gngsdevelop'){
		$_SESSION['developer']='yes';
		?><script type='text/javascript'>
				location.href='<?php echo $_SERVER['PHP_SELF']?>';
		</script><?php		
		exit;
	}
}
if(isset($_SESSION['developer'])){
	if($_SESSION['developer']==''){
		?><script type='text/javascript'>
			function apwview(){
				var apw = prompt("パスワードを入力してください。");
				if(apw!=null && apw!=undefined && apw!=''){
					location.href='<?php echo $_SERVER['PHP_SELF']?>?apw='+apw;
				}else{
					apwview();
				}
			}
			apwview();
		</script><?php
		exit;
	}
}else{
	?><script type='text/javascript'>
		function apwview(){
			var apw = prompt("パスワードを入力してください。");
			if(apw!=null && apw!=undefined && apw!=''){
				location.href='<?php echo $_SERVER['PHP_SELF']?>?apw='+apw;
			}else{
				apwview();
			}
		}
		apwview();
	</script><?php
	exit;
}?>
<!DOCTYPE html>
<html lang="jp">
<head>
    <meta charset="utf-8">
    <style type='text/css'>
    	div,h2,p,span,form{font-family:Meiryo;font-size:12px;}
    	h2{padding:0;margin:0;font-family:Meiryo;font-size:14px;}
    	.flo{float:left;width:50%;padding:0;margin:0;}
    	.inner{border:1px solid #aaaaaa;border-radius:10px;padding:10px;height:300px;margin-left:5px;margin-right:5px;margin-bottom:10px;overflow:hidden;}
    	.clearfix{clear:both;padding:0;margin:0;height:0;line-height:0;font-size:0;}
    	.topbox{border:5px solid #aa00aa;border-radius:10px;padding:5px;position:relative;margin-bottom:20px;}
    	.topbox h1{font-size:15pt;background-color:#aa00aa;color:white;border:1px solid #aa00aa;padding:5px;width:400px;position:relative;top:-6px;left:-6px;margin:0;margin-bottom:15px;z-index:4;}
    	input{width:100px;}
    	.submits{background-color:#aa00aa;color:white;border-radius:5px;}
    	small{background-color:#efefef;padding:5px;border-radius:5px;display:inline-block;font-family:tahoma;margin-left:10px;}
    	.pmbutton{background-color:white;border-radius:10px;padding:10px;padding-top:4px;padding-bottom:4px;margin-left:20px;float:right;border:1px solid #aaaaaa;}
    	.flo{display:none;}
    </style>
</head>
<body>

<script type='text/javascript'>
	function opencloser(ids){
		iflo=ids.parentNode.parentNode.getElementsByClassName("flo");
		if(ids.innerHTML=='開ける'){
			openval='block';
			ids.innerHTML='閉じる';
		}else{
			openval='none';
			ids.innerHTML='開ける';
		}
		for(var i=0;i<iflo.length;i++){
			iflo[i].style.display=openval;
		}
	}
</script>

<h1>GNGService - GOMS Project API reference</h1>
<div class='topbox'>
	<h1>ユーザー情報 <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/members/api [getmemberinfo]</small></h2>
			<iframe name='getmemberinfo' id='getmemberinfo' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/members/api' target='getmemberinfo' id='getmemberinfof'>
				action : <select name='action'>
							<option value='getmemberinfo'>getmemberinfo</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				<br/><span style='color:red;font-size:12px;'>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/members/api [getmemberlist]</small></h2>
			<iframe name='getmemberlist' id='getmemberlist' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/members/api' target='getmemberlist' id='getmemberlistf'>
				action : <select name='action'>
							<option value='getmemberlist'>getmemberlist</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				<br/><span style='color:red;font-size:12px;'>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<div class='flo'>
		<div class='inner' style='height:auto;max-height:auto;'>
			<h2><small>/members/api [setmemberinfo]</small></h2>
			<iframe name='setmemberinfo' id='setmemberinfo' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/members/api' target='setmemberinfo' id='setmemberinfof'>
				<b>＜必須＞</b><br/>
				action : <select name='action'>
							<option value='setmemberinfo'>setmemberinfo</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				<br/><br/>
				<b>＜受信した変数の値がある場合更新する＞</b><br/>
				<b>基本情報</b><br/>
				漢字：姓(employee_name_kanji_1) :  <input type='text' name='employee_name_kanji_1' value='' placeholder='金'/>
				漢字：名(employee_name_kanji_2) :  <input type='text' name='employee_name_kanji_2' value='' placeholder='太郎'/>
				<br/>
				カナ：姓(employee_name_kana_1) :  <input type='text' name='employee_name_kana_1' value='' placeholder='キム'/>
				カナ：名(employee_name_kana_2) :  <input type='text' name='employee_name_kana_2' value='' placeholder='タロウ'/>
				<br/>
				英文字：姓(employee_name_eng_1) :  <input type='text' name='employee_name_eng_1' value='' placeholder='Kim'/>
				英文字：名(employee_name_eng_2) :  <input type='text' name='employee_name_eng_2' value='' placeholder='Tarou'/>
				<br/>
				<b>個人情報</b><br/>
				性別(gender)：<select name='gender'>
						<option value=''>選択</option>
						<option value='1'>男性：半角数字1</option>
						<option value='2'>女性：半角数字2</option>
					</select>
				性別公開(gender_open)：<select name='gender_open'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				誕生日(birthday)：<input type='text' name='birthday' value='' placeholder='19800805'/>
				誕生日公開(birthday_open)：<select name='birthday_open'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				連絡先(tel_1) :  <input type='text' name='tel_1' value='' placeholder='090'/>-(tel_2)<input type='text' name='tel_2' value='' placeholder='5491'/>-(tel_3)<input type='text' name='tel_3' value='' placeholder='6566'/>
				連絡先公開(tel_open)：<select name='tel_open'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				郵便番号(postal_code) :  <input type='text' name='postal_code' value='' placeholder='3490114'/>
				住所公開(address_open)：<select name='address_open'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				住所１(address_1) :  <input type='text' name='address_1' value='' placeholder='埼玉県蓮田市馬込' style='width:200px;'/>
				住所２(address_2) :  <input type='text' name='address_2' value='' placeholder='5-440-4 1F' style='width:200px;'/>
				<br/>
				最寄り駅(near_station) :  <input type='text' name='near_station' value='' placeholder='蓮田駅'/>
				最寄り駅公開(near_station_open)：<select name='near_station_open'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				配偶者(married) :  <select name='married'>
						<option value=''>選択</option>
						<option value='1'>有：半角数字1</option>
						<option value='2'>有：半角数字2</option>
					</select>
				配偶者公開(married_open)：<select name='married_open'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				写真(personal_photo) : <input type='file' name='personal_photo' style='width:200px;' value=''/>
				<br/>
				<br/>
				<b>追加情報</b><br/>
				個人メール(personal_mail) :  <input type='text' name='personal_mail' value='' placeholder='drapiece@gmail.com'/>
				個人メール公開(personal_mail_open)：<select name='personal_mail_open'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				SNSタイプ１(sns_type_1)：<select name='sns_type_1'>
						<option value='line'>LINE</option>
						<option value='kakao'>カカオ</option>
						<option value='twitter'>TWITTER</option>
						<option value='facebook'>Facebook</option>
						<option value='instagram'>Instagram</option>
						<option value='homepage'>Homepage</option>
					</select>
				SNSアカウント１(sns_address_1)：<input type='text' name='sns_address_1' value='' placeholder='drapiecejapan'/>
				SNS１公開(sns_open_1)：<select name='sns_open_1'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				SNSタイプ２(sns_type_2)：<select name='sns_type_2'>
						<option value='kakao'>カカオ</option>
						<option value='line'>LINE</option>
						<option value='twitter'>TWITTER</option>
						<option value='facebook'>Facebook</option>
						<option value='instagram'>Instagram</option>
						<option value='homepage'>Homepage</option>
					</select>
				SNSアカウント２(sns_address_2)：<input type='text' name='sns_address_2' value='' placeholder='drapiece'/>
				SNS２公開(sns_open_2)：<select name='sns_open_2'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				SNSタイプ３(sns_type_3)：<select name='sns_type_3'>
						<option value='homepage'>Homepage</option>
						<option value='twitter'>TWITTER</option>
						<option value='line'>LINE</option>
						<option value='kakao'>カカオ</option>
						<option value='facebook'>Facebook</option>
						<option value='instagram'>Instagram</option>
					</select>
				SNSアカウント３(sns_address_3)：<input type='text' name='sns_address_3' value='' placeholder='drapiece'/>
				SNS３公開(sns_open_3)：<select name='sns_open_3'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				コメント(comment) :  <input type='text' name='comment' value='' placeholder='みんな頑張りましょう!!!'/>
				コメント公開(comment_open)：<select name='comment_open'>
						<option value='0'>公開する：半角数字0</option>
						<option value='1'>公開しない：半角数字1</option>
					</select>
				<br/>
				<br/>

				<span style='color:red;font-size:12px;'>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/members/api [getresidentinfo]</small></h2>
			<iframe name='getresidentinfo' id='getresidentinfo' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/members/api' target='getresidentinfo' id='getresidentinfo'>
				action : <select name='action'>
							<option value='getresidentinfo'>getresidentinfo</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				<br/><span style='color:red;font-size:12px;'>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>



	<div class='flo'>
		<div class='inner' style='height:auto;max-height:auto;'>
			<h2><small>/members/api [setresidentinfo]</small></h2>
			<iframe name='setresidentinfo' id='setresidentinfo' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/members/api' target='setresidentinfo' id='setresidentinfof'>
				<b>＜必須＞</b><br/>
				action : <select name='action'>
							<option value='setresidentinfo'>setresidentinfo</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				<br/><br/>

				在留資格(visa_code) :  <input type='text' name='visa_code' value='' placeholder='01'/>
				在留期間(resident_expire) :  <input type='text' name='resident_expire' value='' placeholder='3'/> 1年、3年、5年、無期間は99を入力<br/>
				在留カード番号(resident_card) :  <input type='text' name='resident_card' value='' placeholder='123456789012'/>12桁
				在留カード番号(resident_card_expire) :  <input type='text' name='resident_card_expire' value='' placeholder='20230320'/>8桁<br/>
				表面写真(resident_photo_front) : <input type='file' name='resident_photo_front' style='width:200px;' value=''/>
				<br/>
				裏面写真(resident_photo_back) : <input type='file' name='resident_photo_back' style='width:200px;' value=''/>
				<br/>
				<span style='color:red;font-size:12px;'>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>



	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/members/api [getdepartlist]</small></h2>
			<iframe name='getdepartlist' id='getdepartlist' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/members/api' target='getdepartlist' id='getdepartlistf'>
				action : <select name='action'>
							<option value='getdepartlist'>getdepartlist</option>
						</select>
				<br/><span style='color:red;font-size:12px;'>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/members/api [getdepartmember]</small></h2>
			<iframe name='getdepartmember' id='getdepartmember' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/members/api' target='getdepartmember' id='getdepartlistf'>
				action : <select name='action'>
							<option value='getdepartmember'>getdepartmember</option>
						</select>
				depart_first_code :   <input type='text' name='depart_first_code' style="width: 140px;" value='' placeholder='数字３桁、入力必須'/>
				<br/>

				depart_second_code :  <input type='text' name='depart_second_code' style="width: 140px;" value='' placeholder='数字３桁、空白も可能'/>
				depart_third_code :  <input type='text' name='depart_third_code' style="width: 140px;" value='' placeholder='数字３桁、空白も可能'/>
				depart_forth_code :  <input type='text' name='depart_forth_code' style="width: 140px;" value='' placeholder='数字３桁、空白も可能'/>

				<br/><span style='color:red;font-size:12px;'>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				<span style='color:red;font-weight:bold;'>
				.<br/>
				</span>
				</p>
			</form>
		</div>
	</div>



	<p class='clearfix'></p>
</div>




<div class='topbox'>
	<h1>承認機能 <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo'>
		<div class='inner' style='height:300px;'>
			<h2>承認件の承認者情報<small>/system/consentapi [getConsenter]</small>
				<br/>最初登録する時はログインする時の情報(employee->consenter)を使う。
				<br/>これは中間承認者が中間承認した時最後承認者を選択する時や、
				<br/>代理承認機能の可能な承認者リストをもらうため</h2>
			<iframe name='getConsenter' id='getConsenter' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/consentapi' target='getConsenter' id='getConsenterf'>
				action : <select name='action'>
							<option value='getConsenter'>getConsenter</option>
						</select>
				consent_idx : <input type='text' style='width:30px;' name='consent_idx' value='1' placeholder=''/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo' style='<?php if(time()<strtotime("2022-07-01 00:00:00")){ echo "display:block;";}?>'>
		<div class='inner' style='height:300px;'>
			<h2><small>/system/consentapi [getConsentList]</small></h2>
			<iframe name='getConsentList' id='getConsentList' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/consentapi' target='getConsentList' id='getConsentListf'>
				action : <select name='action'>
							<option value='getConsentList'>getConsentList</option>
						</select>
				consent_id（申請者） :  <input type='text' style='width:130px;' name='consent_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				consent_type : <select name='consent_type'>
							<option value=''>すべては空白で送信</option>
							<option value='01'>01 勤怠報告</option>
							<option value='02'>02 休暇申請</option>
							<option value='03'>03 交通費・定期券</option>
							<option value='04'>04 図書購入</option>
							<option value='05'>05 社員情報修正</option>
						</select>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo' style='<?php if(time()<strtotime("2022-07-01 00:00:00")){ echo "display:block;";}?>'>
		<div class='inner' style='height:300px;'>
			<h2><small>/system/consentapi [getConsentImage]</small></h2>
			<iframe name='getConsentImage' id='getConsentImage' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/consentapi' target='getConsentImage' id='getConsentImagef'>
				action : <select name='action'>
							<option value='getConsentImage'>getConsentImage</option>
						</select>
				consent_idx : <input type='text' style='width:30px;' name='consent_idx' value='1' placeholder=''/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<div class='flo' style='<?php if(time()<strtotime("2024-04-01 00:00:00")){ echo "display:block;";}?>'>
		<div class='inner' style='height:570px;'>
			<h2><small>/system/consentapi [registerConsent]</small></h2>
			<iframe name='registerConsent' id='registerConsent' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/consentapi' target='registerConsent' id='registerConsentf'>
				action : <select name='action'>
							<option value='registerConsent'>registerConsent</option>
						</select>
				consent_idx(新規は未入力、入力したら変更になる、変更は再承認ステータスに変わる) : <input type='text' style='width:100px;' name='consent_idx' value='' placeholder='数字'/>
				<br/>
				consent_type : <select name='consent_type'>
							<option value='01'>01 勤怠報告</option>
							<option value='02'>02 休暇申請</option>
							<option value='03'>03 交通費・定期券</option>
							<option value='04'>04 図書購入</option>
							<option value='05'>05 社員情報修正</option>
							<option value='11'>11 新勤怠報告(2024)</option>
						</select>
				consent_id（申請者） :  <input type='text' style='width:130px;' name='consent_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				cancel_yn (申請者からのキャンセル) : <select name='cancel_yn'>
							<option value=''>未入力動作しない</option>
							<option value='y'>y がキャンセル</option>
						</select>
				<br/>
				mid_consent_id（選択した中間承認者） : <input type='text' style='width:30px;' name='mid_consent_id' value='3' placeholder='employee_idx 数字キー'/>
				last_consent_id（選択した最終承認者、<span style='color:red'>中間承認者が無い場合のみ</span>） : <input type='text' style='width:30px;' name='last_consent_id' value='3' placeholder='employee_idx 数字キー'/>
				<br/>
				inside_column1 : <input type='text' name='inside_column1' value=''/>
				inside_column2 : <input type='text' name='inside_column2' value=''/>
				inside_column3 : <input type='text' name='inside_column3' value=''/>
				<br/>
				inside_column4 : <input type='text' name='inside_column4' value=''/>
				inside_column5 : <input type='text' name='inside_column5' value=''/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
					勤怠報告(01)の場合inside_column1に報告する年月(202005)を入力,inside_column2にcom_id(0とか),inside_column4に理由を入力<br/>
					休暇申請(02)の場合inside_column1に休暇開始日(20200501)を,inside_column2に休暇終了日(20200503)を,inside_column3に休暇タイプ(10,11,12,20等一つ)を,inside_column4に理由を入力<br/>
					<span style='color:red;'>（2024新規APP）休暇申請(02)の場合inside_column1に休暇開始日(20200501)を,inside_column2に休暇終了日(20200503)を,inside_column3に休暇タイプ(10,11,12,20等一つ)を,inside_column4に理由を入力,inside_column5に代休日・振替休暇日を入力</span><br/>
				<br/>
					交通費・定期券申請(03)の場合<br/>
					　　inside_column1にbill_type(0:定期券、1:交通費)を,<br/>
					　　inside_column2にカテゴリー|出発地|経由地|到着地|利用年月|登録日（YYYYMMDD）|開始日|満了日（例：電車|新橋||田町|20240301|3|2024-03-01|2024-06-30）を,<br/>
					　　inside_column3に金額（25000）を,<br/>
					　　inside_column4に理由を入力<br/>
				<br/>
					<span style='color:red;'>
						新勤怠報告(2024)の場合<br/>
						inside_column1に報告する年月(202005)を入力,inside_column2にcom_id(0とか),inside_column4に理由を入力,
						<br/>inside_column5にJSONタイプで全体報告内容を入力
					</span>

				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:470px;'>
			<h2><small>/system/consentapi [setConsentStatus]</small></h2>
			<iframe name='setConsentStatus' id='setConsentStatus' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/consentapi' target='setConsentStatus' id='registerConsentf'>
				action : <select name='action'>
							<option value='setConsentStatus'>setConsentStatus</option>
						</select>
				consent_idx（承認データ番号） :  <input type='text' style='width:60px;' name='consent_idx' value='1' placeholder='数字'/>
				consent_action : <select name='consent_action'>
							<option value='midok'>midok (中間承認）</option>
							<option value='midno'>midno（中間承認却下）</option>
							<option value='lastok'>lastok（最終承認）</option>
							<option value='lastno'>lastno（最終承認却下）</option>
							<option value='lastcancel'>lastcancel（最終承認後、取り消し）</option>
							<option value='cancelconfirm'>cancelconfirm（取り消し承認中）</option>
							<option value='cancelconfirmok'>cancelconfirmok（取り消し申込承認）</option>
							<option value='cancelconfirmno'>cancelconfirmno（取り消し申込却下）</option>
						</select>
				<br/>
				my_id（今処理してる処理者メールアドレス） : <input type='text' style='width:140px;' name='my_id' value='' placeholder='test@gngs.co.jp'/>
				last_consenter_id（中間承認時、最終承認者EMPキーを入力） : <input type='text' style='width:30px;' name='last_consenter_id' value='4' placeholder='数字'/>
				<br/>

				consent_comment (却下、中間承認、キャンセルする時必要) : <textarea name='consent_comment'></textarea>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<div class='flo'>
		<div class='inner' style='height:300px;'>
			<h2><small>/system/consentapi [setConsentBadge]</small></h2>
			<iframe name='setConsentBadge' id='setConsentBadge' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/consentapi' target='setConsentBadge' id='setConsentBadgef'>
				action : <select name='action'>
							<option value='setConsentBadge'>setConsentBadge</option>
						</select>
				consent_idx（承認データ番号） :  <input type='text' style='width:60px;' name='consent_idx' value='1' placeholder='数字'/>
				my_id（読んだ人のID、メルアドかEMPLOYEE_IDXかどっちも可能） : <input type='text' style='width:140px;' name='my_id' value='' placeholder='test@gngs.co.jp'/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>
	<div class='flo'>
		<div class='inner' style='height:300px;'>
			<h2><small>/system/consentapi [setConsentSurrogate]</small></h2>
			<iframe name='setConsentSurrogate' id='setConsentSurrogate' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/consentapi' target='setConsentSurrogate' id='setConsentSurrogatef'>
				action : <select name='action'>
							<option value='setConsentSurrogate'>setConsentSurrogate</option>
						</select>
				consent_idx（承認データ番号） :  <input type='text' style='width:60px;' name='consent_idx' value='1' placeholder='数字'/>
				my_id（今処理してる処理者メールアドレス） : <input type='text' style='width:140px;' name='my_id' value='' placeholder='test@gngs.co.jp'/>
				change_id（変更する中間承認社の番号を入力） : <input type='text' style='width:30px;' name='change_id' value='4' placeholder='数字'/>
				<br/>
				consent_comment (理由) : <textarea name='consent_comment'></textarea>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:300px;'>
			<h2><small>/system/consentapi [getConsentHistory]</small></h2>
			<iframe name='getConsentHistory' id='getConsentHistory' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/consentapi' target='getConsentHistory' id='getConsentHistoryf'>
				action : <select name='action'>
							<option value='getConsentHistory'>getConsentHistory</option>
						</select>
				consent_idx（承認データ番号） :  <input type='text' style='width:60px;' name='consent_idx' value='1' placeholder='数字'/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<p class='clearfix'></p>
</div>

<div class='topbox'>
	<h1>申請 <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo' style='<?php if(time()<strtotime("2022-06-01 00:00:00")){ echo "display:block;";}?>'>
		<div class='inner' style='height:300px;'>
			<h2>書類発行申請<small>/system/consentapi [setecertificate]</small><span style='margin-left:10px;color:gray;font-size:12px;font-family:arial;'>2022-05</span></h2>
			<iframe name='setecertificate' id='setecertificate' style='width:100%;height:120px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/consentapi' target='setecertificate' id='setecertificate'>
				action : <select name='action'>
							<option value='setecertificate'>setecertificate</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				idx : <input type='text' name='idx' value=''/>
				wdate : <input type='text' name='wdate' value='2022-05-12'/>
				<br/>
				kubun :  <select name='kubun'>
							<option value='1'>1 在職証明書</option>
							<option value='2'>2 源泉徴収票</option>
						</select>
				from :  <select name='from'>
							<option value='2018'>2018</option>
							<option value='2019'>2019</option>
							<option value='2020' selected>2020</option>
							<option value='2021'>2021</option>
							<option value='2022'>2022</option>
							<option value='2023'>2023</option>
							<option value='2024'>2024</option>
							<option value='2025'>2025</option>
							<option value='2026'>2026</option>
							<option value='2027'>2027</option>
							<option value='2028'>2028</option>
							<option value='2029'>2029</option>
							<option value='2030'>2030</option>
						</select>
				to :  <select name='to'>
							<option value='2018'>2018</option>
							<option value='2019'>2019</option>
							<option value='2020'>2020</option>
							<option value='2021' selected>2021</option>
							<option value='2022'>2022</option>
							<option value='2023'>2023</option>
							<option value='2024'>2024</option>
							<option value='2025'>2025</option>
							<option value='2026'>2026</option>
							<option value='2027'>2027</option>
							<option value='2028'>2028</option>
							<option value='2029'>2029</option>
							<option value='2030'>2030</option>
						</select>

				comment : <input type='text' name='comment' value='自宅ローン用'/>
				del_flg :  <select name='del_flg'>
							<option value='n'>n 削除しない</option>
							<option value='y'>y 削除</option>
						</select>
				<br/>
				<span style='color:red;'>(idxは修正の時入力、del_flgは修正時のみ対応)</span>
				<br/>
				<span style='color:red;'>ステータスが完了(3)になったら修正・削除不可、却下(4)になったら修正不可</span>
				<br/>取得ステータス説明：1[申請],2[保留],3[完了],4[却下]
				<br/><span style='color:red;'>fromからtoまで最大３年（データがない場合エラー表示）</span>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo' style='<?php if(time()<strtotime("2022-06-01 00:00:00")){ echo "display:block;";}?>'>
		<div class='inner'>
			<h2>書類発行申請一覧<small>/system/consentapi [getecertificate]</small><span style='margin-left:10px;color:gray;font-size:12px;font-family:arial;'>2022-05</span></h2>
			<iframe name='getecertificate' id='getecertificate' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/consentapi' target='getecertificate' id='getecertificate'>
				action : <select name='action'>
							<option value='getecertificate'>getecertificate</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				idx : <input type='text' name='idx' value='1'/>
				<br/>
				kubun :  <select name='kubun'>
							<option value=''>空白の場合全て</option>
							<option value='1'>1 在職証明書</option>
							<option value='2'>2 源泉徴収票</option>
						</select>
				<span style='color:red;'>(idxは指定レシートのデータ取得が必要の時、空白の場合全てのレシート情報を取得可、del_flgがyのレシートは入らない)</span>
				<br/>取得ステータス説明：1[申請],2[保留],3[完了],4[却下]

				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<p class='clearfix'></p>
</div>




<p class='clearfix'></p>


<p class='clearfix'></p>
<div class='topbox'>
	<h1>ログイン関連 <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [getversion]</small></h2>
			<iframe name='getversion' id='getversion' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='getversion' id='getversionf'>
				action : <select name='action'>
							<option value='getversion'>getversion</option>
						</select>
				os : <select name='os'>
							<option value='ANDROID'>ANDROID</option>
							<option value='IOS'>IOS</option>
						</select>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo' style='<?php if(time()<strtotime("2024-06-01 00:00:00")){ echo "display:block;";}?>'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [mySalary]</small></h2>
			<iframe name='applogin' id='applogin' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='mySalary' id='mySalary'>
				action : <select name='action'>
							<option value='mySalary'>mySalary</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='gngs1234' placeholder='パスワード'/>
				<br/>
				<br/><span style='color:red;font-size:12px;'>HTML式で表示される
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo' style='<?php if(time()<strtotime("2024-06-01 00:00:00")){ echo "display:block;";}?>'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [appLogin]</small></h2>
			<iframe name='applogin' id='applogin' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='applogin' id='apploginf'>
				action : <select name='action'>
							<option value='appLogin'>appLogin</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='gngs1234' placeholder='パスワード'/>
				<br/>
				os :  <input type='text' name='os' value='' placeholder='iOS'/>
				app_version :  <input type='text' name='app_version' value='' placeholder='9.0'/>
				token :  <input type='text' name='token' value='' placeholder='8f9awe8f9a8f9waef89'/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
					<br/>JSON変数内容変更：
					<br/>com_full_name削除、
					<br/>lunch_start_time, lunch_end_time 追加（EX: lunch_start_time:1230, lunch_end_time:1330）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner'>
			<h2><small>/attendance/api [changePassword]</small></h2>
			<iframe name='changePassword' id='changePassword' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='changePassword'>
				action : <select name='action'>
							<option value='changePassword'>changePassword</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='' placeholder='test@gngs.co.jp'/>
				<br/>
				password :  <input type='password' name='password' value='' placeholder='旧パスワード'/>
				<br/>
				new_password :  <input type='password' name='new_password' value='' placeholder='新パスワード'/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner'>
			<h2><small>/attendance/api [today]</small></h2>
			<iframe name='today' id='today' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='today'>
				action : <select name='action'>
							<option value='today'>today</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				date :  <input type='text' name='date' value='' placeholder='20200117'/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>



	<div class='flo' style='display:block;'>
		<div class='inner'>
			<h2>ポイント保存<small>/benefits/api [setpointrecord]</small></h2>
			<iframe name='setpointrecord' id='setpointrecord' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/benefits/api' target='setpointrecord'>
				action : <select name='action'>
							<option value='setpointrecord'>setpointrecord</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				<br/>
				point_title : <input type='text' name='point_title' value='勤怠登録、ログインなど'/>
				point_type : <select name='point_type'>
					<option value='save'>save : 保存</option>
					<option value='use'>use : 使用</option>
				</select>
				point_amount : <input type='text' name='point_amount' value='5'/>
				wdate : <input type='text' name='wdate' value='20240312115900'/>
				<br/>※point_typeが使用の場合でも、point_amountはintegerで入力（✕-5、〇5）
				<br/><input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>
	<div class='flo' style='display:block;'>
		<div class='inner'>
			<h2>合計ポイント<small>/benefits/api [getpointtotal]</small></h2>
			<iframe name='getpointtotal' id='getpointtotal' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/benefits/api' target='getpointtotal'>
				action : <select name='action'>
							<option value='getpointtotal'>getpointtotal</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				<br/><input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>
	<div class='flo' style='display:block;'>
		<div class='inner'>
			<h2>ポイント履歴<small>/benefits/api [getpointhistory]</small></h2>
			<iframe name='getpointhistory' id='getpointhistory' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/benefits/api' target='getpointhistory'>
				action : <select name='action'>
							<option value='getpointhistory'>getpointhistory</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				updatedate  :  <input type='text' name='updatedate' value='20240312000000' placeholder='20240312000000'/>
				<br/>※updatedateは空白の場合すべておを表示する。
				<br/><input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<p class='clearfix'></p>
</div>




<p class='clearfix'></p>
<div class='topbox'>
	<h1>お知らせ <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo'>
		<div class='inner'>
			<h2><small>/attendance/api [getnotice]</small></h2>
			<iframe name='getnoticef' id='getnoticef' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='getnoticef' id='getnotice'>
				action : <select name='action'>
							<option value='getnotice'>getnotice</option>
						</select>
				user_id : <input type='text' name='user_id' value='test@gngs.co.jp'/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>
	<div class='flo'>
		<div class='inner'>
			<h2><small>/attendance/api [setnoticestatus]</small></h2>
			<iframe name='setnoticeinfof' id='setnoticeinfof' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='setnoticeinfof' id='setnoticeinfo'>
				action : <select name='action'>
							<option value='setnoticestatus'>setnoticestatus</option>
						</select>
				user_id : <input type='text' name='user_id' value='test@gngs.co.jp'/>
				idx : <input type='text' name='idx' value='1'/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<p class='clearfix'></p>
</div>



<p class='clearfix'></p>
<div class='topbox'>
	<h1>試験 <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo'>
		<div class='inner'>
			<h2><small>/system/examapi [getexamlist]</small></h2>
			<iframe name='getexamlist' id='getexamlist' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/examapi' target='getexamlist' id='getexamlistf'>
				action : <select name='action'>
							<option value='getexamlist'>getexamlist</option>
						</select>
				<br/>employee_idx : <input type='text' name='employee_idx' value='134'/>
				<br/><input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>
	<div class='flo'>
		<div class='inner'>
			<h2><small>/system/examapi [getexamdata]</small></h2>
			<iframe name='getexamdata' id='getexamdata' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/examapi' target='getexamdata' id='getexamdataf'>
				action : <select name='action'>
							<option value='getexamdata'>getexamdata</option>
						</select>
				<br/>test_id : <input type='text' name='test_id' value='1'/>
				<br/><input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>
	<div class='flo'>
		<div class='inner'>
			<h2><small>/system/examapi [setexamresult]</small></h2>
			<iframe name='setexamresult' id='setexamresult' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/examapi' target='setexamresult' id='setexamresult'>
				action : <select name='action'>
							<option value='setexamresult'>setexamresult</option>
						</select>
				<br/>employee_idx : <input type='text' name='employee_idx' value='134'/>
				<br/>test_id : <input type='text' name='test_id' value='1'/>
				<br/>educated_date : <input type='text' name='educated_date' value='20230405'/>
				<br/>tested_date : <input type='text' name='tested_date' value='20230405'/>
				<br/><input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<p class='clearfix'></p>
</div>


<p class='clearfix'></p>
<div class='topbox'>
	<h1>勤怠 <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>


	<div class='flo' style='display:block;'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [setcustomprojectinfo]</small></h2>
			<iframe name='setcustomprojectinfo' id='setcustomprojectinfo' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='setcustomprojectinfo'>
				action : <select name='action'>
							<option value='setcustomprojectinfo'>setcustomprojectinfo</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				com_id :  <input type='text' name='com_id' value='000162' placeholder='000162'/>
				start_date :  <input type='text' name='start_date' value='20140301' placeholder='20140301'/>
				end_date :  <input type='text' name='end_date' value='20370101' placeholder='20370101'/>
				work_start_time :  <input type='text' name='work_start_time' value='0930' placeholder='0930'/>
				work_end_time :  <input type='text' name='work_end_time' value='1830' placeholder='1830'/>
				break_start_time :  <input type='text' name='break_start_time' value='1300' placeholder='1300'/>
				break_end_time :  <input type='text' name='break_end_time' value='1400' placeholder='1400' />
				break_start_time_2 :  <input type='text' name='break_start_time_2' value=''/>
				break_end_time_2 :  <input type='text' name='break_end_time_2' value=''/>
				break_start_time_3 :  <input type='text' name='break_start_time_3' value=''/>
				break_end_time_3 :  <input type='text' name='break_end_time_3' value=''/>
				break_start_time_4 :  <input type='text' name='break_start_time_4' value=''/>
				break_end_time_4 :  <input type='text' name='break_end_time_4' value=''/><br/>

				project_place :  <input type='text' name='project_place' value='田町'/>
				flex_time : <select name='flex_time'>
							<option value='y'>y : FLEXする</option>
							<option value='n'>n : しない</option>
						</select>
				telework : <select name='telework'>
							<option value='y'>y : テレワーク</option>
							<option value='n'>n : しない</option>
						</select>


				<br/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo' style='display:block;'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [getcustomprojectinfo]</small></h2>
			<iframe name='getcustomprojectinfo' id='getcustomprojectinfo' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='getcustomprojectinfo'>
				action : <select name='action'>
							<option value='getcustomprojectinfo'>getcustomprojectinfo</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				com_id :  <input type='text' name='com_id' value=''/>
				start_date :  <input type='text' name='start_date' value='20140301' placeholder='20140301'/>
				end_date :  <input type='text' name='end_date' value='20370101' placeholder='20370101'/>

				<br/><input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>



	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [loadWorkRecord]</small></h2>
			<iframe name='loadWorkRecord' id='loadWorkRecord' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='loadWorkRecord'>
				action : <select name='action'>
							<option value='loadWorkRecord'>loadWorkRecord</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				com_id :  <input type='text' name='com_id' value='0'/><br/>
				year :  <input type='text' name='year' value='' placeholder='2020'/>
				month :  <input type='text' name='month' value='' placeholder='01'/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [loadWorkRecord]</small></h2>
			<iframe name='loadWorkRecord' id='loadWorkRecord' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='loadWorkRecord'>
				action : <select name='action'>
							<option value='loadWorkRecord'>loadWorkRecord</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				com_id :  <input type='text' name='com_id' value='0'/><br/>
				year :  <input type='text' name='year' value='' placeholder='2020'/>
				month :  <input type='text' name='month' value='' placeholder='01'/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [editWorkRecord]</small></h2>
			<iframe name='editWorkRecord' id='editWorkRecord' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='editWorkRecord'>
				action : <select name='action'>
							<option value='editWorkRecord'>editWorkRecord</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				com_id :  <input type='text' name='com_id' value='0'/>
				<br/>
				idx :  <input type='text' name='idx' value=''/>
				delete :  <select name='delete'>
					<option value='0'>登録・修正</option>
					<option value='1'>削除</option>
				</select>
				<br/>
				date :  <input type='text' name='date' value='20200117' placeholder='20200117'/>
				time :  <input type='text' name='time' value='093000' placeholder='093000'/>
				act_type :  <select name='act_type'>
					<option value='1'>出勤</option>
					<option value='2'>退勤</option>
				</select>
				<br/>
				location :  <input type='text' name='location' value='' placeholder='場所'/>
				lat :  <input type='text' name='lat' value='' placeholder=''/>
				lon :  <input type='text' name='lon' value='' placeholder=''/>
				<br/>
				reason :  <input type='text' name='reason' value='' placeholder=''/>
				edit_reason :  <input type='text' name='edit_reason' value='' placeholder='修正理由'/>
				<br/>
				reg_time :  <input type='text' name='reg_time' value='' placeholder=''/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）

				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<div class='flo' style='display:block;'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [editWorkRecord2024]</small></h2>
			<iframe name='editWorkRecord2024' id='editWorkRecord2024' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='editWorkRecord2024'>
				action : <select name='action'>
							<option value='editWorkRecord2024'>editWorkRecord2024</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				<br/>
				json : <textarea name='json'>[{"com_id":"000162","delete":"0","date":"20240313","start_at":"093000","end_at":"183000","reason":"riyuu1","is_telework":"y","is_late":"n","is_early":"n","is_notwork":"n","work_time_mins":"480","rest_time_mins":"60","in_legal_overtime_mins":"0","out_legal_overtime_mins":"0","night_overtime_mins":"0","holiday_overtime_mins":"0","legal_holiday_overtime_mins":"0","holiday_night_overtime_mins":"0"},{"com_id":"000162","delete":"0","date":"20240314","start_at":"092501","end_at":"203000","reason":"riyuu1","is_telework":"y","is_late":"n","is_early":"n","is_notwork":"n","work_time_mins":"480","rest_time_mins":"60","in_legal_overtime_mins":"0","out_legal_overtime_mins":"0","night_overtime_mins":"0","holiday_overtime_mins":"0","legal_holiday_overtime_mins":"0","holiday_night_overtime_mins":"0"}]</textarea>
				<br/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo' style='display:block;'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [loadWorkRecord2024]</small></h2>
			<iframe name='loadWorkRecord2024' id='loadWorkRecord2024' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='loadWorkRecord2024'>
				action : <select name='action'>
							<option value='loadWorkRecord2024'>loadWorkRecord2024</option>
						</select>
				user_id :  <input type='text' name='user_id' value='drapiece@gngs.co.jp'/>
				com_id :  <input type='text' name='com_id' value='000162'/>
				<br/>
				month :  <input type='text' name='month' value='202403'/>
				<br/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<p class='clearfix'></p>
</div>




<p class='clearfix'></p>
<div class='topbox'>
	<h1>新交通費・定期券/レシート請求 <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/benefits/api [loadBill]</small></h2>
			<iframe name='loadBill' id='loadBill' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/benefits/api' target='loadBill'>
				action : <select name='action'>
							<option value='loadBill'>loadBill</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				<br/>
				year : <select name='year'>
							<option value='2017'>2017</option>
							<option value='2018'>2018</option>
							<option value='2019'>2019</option>
							<option value='2020' selected='selected'>2020</option>
							<option value='2021'>2021</option>
							<option value='2022'>2022</option>
							<option value='2023'>2023</option>
							<option value='2024'>2024</option>
							<option value='2025'>2025</option>
							<option value='2026'>2026</option>
							<option value='2027'>2027</option>
							<option value='2028'>2028</option>
							<option value='2029'>2029</option>
							<option value='2030'>2030</option>
						</select>
				<br/>
				month : <select name='month'>
							<option value='1'>1</option>
							<option value='2'>2</option>
							<option value='3'>3</option>
							<option value='4'>4</option>
							<option value='5'>5</option>
							<option value='6'>6</option>
							<option value='7'>7</option>
							<option value='8'>8</option>
							<option value='9'>9</option>
							<option value='10'>10</option>
							<option value='11'>11</option>
							<option value='12'>12</option>
						</select>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/benefits/api [editBill]</small></h2>
			<iframe name='editBill' id='editBill' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/benefits/api' target='editBill'>
				action : <select name='action'>
							<option value='editBill'>editBill</option>
						</select>
				<span style='color:red;font-weight:bold;'>bill_type : <select name='bill_type'>
							<option value='0'>0 : 定期券</option>
							<option value='1'>1 : 交通費</option>
							<option value='2'>2 : 宿泊費（予備）</option>
							<option value='3'>3 : 食費（予備）</option>
						</select>
					</span>
				delete : <select name='delete'>
							<option value='0'>0 = 登録・修正</option>
							<option value='1'>1 = 削除</option>
						</select>
				<br/>
				idx :  <input type='text' name='idx' value='' placeholder='数字'/>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				category :  <input type='text' name='category' value='' placeholder='10'/>
				<br/>
				from_location :  <input type='text' name='from_location' value='' placeholder='蓮田'/>
				to_location :  <input type='text' name='to_location' value='' placeholder='渋谷'/>
				use_date :  <input type='text' name='use_date' value='' placeholder='20180711'/>
				reg_date :  <input type='text' name='reg_date' value='' placeholder='20180711093929'/>
				<br/>
				reason :  <input type='text' name='reason' value='' placeholder='理由'/>
				price :  <input type='text' name='price' value='' placeholder='23000'/>
				ticket_img :  <input type='file' name='ticket_img' value='' placeholder=''/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<div class='flo'>
		<div class='inner'>
			<h2><small>/benefits/api [saveBillFiles]</small></h2>
			<iframe name='saveBillFiles' id='saveBillFiles' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/benefits/api' target='saveBillFiles' id='saveBillFiles'>
				action : <select name='action'>
							<option value='saveBillFiles'>saveBillFiles</option>
						</select>
				<br/>
				type :  <select name='type'>
							<option value='insert'>insert</option>
							<option value='delete'>delete</option>
						</select>
				<br/>
				primarykey : <input type='text' name='primarykey' value='20180621093600'/>
				<br/>
				ticketfile : <input type='file' name='ticketfile' style='width:200px;' value=''/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<p class='clearfix'></p>

	<div class='flo' style='<?php if(time()<strtotime("2022-06-01 00:00:00")){ echo "display:block;";}?>'>
		<div class='inner'>
			<h2>レシート登録<small>/application/api [saveReceipt]</small><span style='margin-left:10px;color:gray;font-size:12px;font-family:arial;'>2022-05</span></h2>
			<iframe name='saveReceipt' id='saveReceipt' style='width:100%;height:120px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/application/api' target='saveReceipt' id='saveReceipt'>
				action : <select name='action'>
							<option value='saveReceipt'>saveReceipt</option>
						</select>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				idx : <input type='text' name='idx' value=''/>
				wdate : <input type='text' name='wdate' value='2022-05-12'/>
				<br/>
				kubun :  <select name='kubun'>
							<option value='1'>1 : 食事代</option>
							<option value='2'>2 : 事務用品費</option>
							<option value='3'>3 : その他</option>
						</select>
				amount : <input type='text' name='amount' value='5000'/>
				<br/>
				receipt_photo : <input type='file' name='receipt_photo' style='width:200px;' value=''/>
				comment : <input type='text' name='comment' value='蓮田出張」昼食費'/>
				del_flg :  <select name='del_flg'>
							<option value='n'>n : 削除しない</option>
							<option value='y'>y : 削除</option>
						</select>
				<br/>
				<span style='color:red;'>(idxは修正の時入力、del_flgは修正時のみ対応)</span>
				<br/>
				<span style='color:red;'>ステータスが完了(3)になったら修正・削除不可、却下(4)になったら修正不可</span>
				<br/>取得ステータス説明：1[申請],2[保留],3[完了],4[却下]
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo' style='<?php if(time()<strtotime("2022-06-01 00:00:00")){ echo "display:block;";}?>'>
		<div class='inner'>
			<h2>レシート一覧<small>/application/api [getReceipt]</small><span style='margin-left:10px;color:gray;font-size:12px;font-family:arial;'>2022-05</span></h2>
			<iframe name='getReceipt' id='getReceipt' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/application/api' target='getReceipt' id='getReceipt'>
				action : <select name='action'>
							<option value='getReceipt'>getReceipt</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp' placeholder='test@gngs.co.jp'/>
				password :  <input type='password' name='password' value='' placeholder='パスワード'/>
				idx : <input type='text' name='idx' value='1'/>
				<br/>
				<span style='color:red;'>(idxは指定レシートのデータ取得が必要の時、空白の場合全てのレシート情報を取得可、del_flgがyのレシートは入らない)</span>
				<br/>取得ステータス説明：1[申請],2[保留],3[完了],4[却下]

				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<p class='clearfix'></p>
</div>







<p class='clearfix'></p>
<div class='topbox'>
	<h1>休暇管理 <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>


	<div class='flo'>
		<div class='inner' style='height:370px;'>
			<h2><small>/attendance/api [holidayTypeMaster]</small></h2>
			<iframe name='holidayTypeMaster' id='holidayTypeMaster' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='holidayTypeMaster'>
				action : <select name='action'>
							<option value='holidayTypeMaster'>holidayTypeMaster</option>
						</select>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
					holiday_type : paid(有休)、unpaid(無休)
					<br/>max_date : 最大選択期間日
					<br/>use_start : 使用できる休暇開始日
					<br/>use_end : 使用できる休暇最終日
					<br/>comment_flg : コメント入力必須
					<br/>show_member : real(正社員),free(フリーランス),all(両方)
					<br/>date_set : after7days(申請日基準１週間後から指定可能),allpastdays(過去日も指定可能（すべて）)
					<br/>description : 表示する説明文
				</p>
			</form>
		</div>
	</div>
	<div class='flo'>
		<div class='inner' style='height:370px;'>
			<h2><small>/attendance/api [loadHoliday]</small></h2>
			<iframe name='loadHoliday' id='loadHoliday' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='loadHoliday'>
				action : <select name='action'>
							<option value='loadHoliday'>loadHoliday</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				com_id :  <input type='text' name='com_id' value='0'/>
				<br/>
				year : <select name='year'>
							<option value='2017'>2017</option>
							<option value='2018'>2018</option>
							<option value='2019'>2019</option>
							<option value='2020' selected='selected'>2020</option>
							<option value='2021'>2021</option>
							<option value='2022'>2022</option>
							<option value='2023'>2023</option>
							<option value='2024'>2024</option>
							<option value='2025'>2025</option>
							<option value='2026'>2026</option>
							<option value='2027'>2027</option>
							<option value='2028'>2028</option>
							<option value='2029'>2029</option>
							<option value='2030'>2030</option>
						</select>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [editHoliday]</small></h2>
			<iframe name='editHoliday' id='editHoliday' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='editHoliday'>
				action : <select name='action'>
							<option value='editHoliday'>editHoliday</option>
						</select>
				delete : <select name='delete'>
							<option value='0'>0 = 登録・修正</option>
							<option value='1'>1 = 削除</option>
						</select>
				<br/>
				idx :  <input type='text' name='idx' value='' placeholder='数字'/>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				com_id :  <input type='text' name='com_id' value='0'/>
				<br/>
				start_date :  <input type='text' name='start_date' value='' placeholder='20180710'/>
				end_date :  <input type='text' name='end_date' value='' placeholder='20180711'/>
				<br/>
				holiday_type :  <select name='holiday_type'>
							<option value='10'>10 = 一日休憩</option>
							<option value='11'>11 = 午前半休</option>
							<option value='12'>12 = 午後半休</option>
							<option value='20'>20 = 病気休憩</option>
							<option value='99'>99 = その他</option>
						</select>
				<br/>
				reason :  <input type='text' name='reason' value='' placeholder='理由'/>
				uses_days :  <input type='text' name='uses_days' value='' placeholder='2'/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [calcHoliday]</small></h2>
			<iframe name='calcHoliday' id='calcHoliday' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='calcHoliday'>
				action : <select name='action'>
							<option value='calcHoliday'>calcHoliday</option>
						</select>
				start_date :  <input type='text' name='start_date' value='' placeholder='20200421'/>
				end_date :  <input type='text' name='end_date' value='' placeholder='20200430'/>
				<br/><span style='color:red;font-size:12px;'>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<p class='clearfix'></p>
</div>




<p class='clearfix'></p>
<div class='topbox' style='display:none;'>
	<h1>定期券（削除予定　２０２０-０７-０１） <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [loadTicket]</small></h2>
			<iframe name='loadTicket' id='loadTicket' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='loadTicket'>
				action : <select name='action'>
							<option value='loadTicket'>loadTicket</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				<br/>
				year : <select name='year'>
							<option value='2017'>2017</option>
							<option value='2018'>2018</option>
							<option value='2019'>2019</option>
							<option value='2020' selected='selected'>2020</option>
							<option value='2021'>2021</option>
							<option value='2022'>2022</option>
							<option value='2023'>2023</option>
							<option value='2024'>2024</option>
							<option value='2025'>2025</option>
							<option value='2026'>2026</option>
							<option value='2027'>2027</option>
							<option value='2028'>2028</option>
							<option value='2029'>2029</option>
							<option value='2030'>2030</option>
						</select>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [editTicket]</small></h2>
			<iframe name='editTicket' id='editTicket' style='width:100%;height:120px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='editTicket'>
				action : <select name='action'>
							<option value='editTicket'>editTicket</option>
						</select>
				delete : <select name='delete'>
							<option value='0'>0 = 内容登録・修正</option>
							<option value='1'>1 = 内容修正・写真削除</option>
						</select>
				<br/>
				idx :  <input type='text' name='idx' value='' placeholder='数字'/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				category :  <input type='text' name='category' value='' placeholder='電車'/>
				<br/>
				from_station :  <input type='text' name='from_station' value='' placeholder='蓮田'/>
				to_station :  <input type='text' name='to_station' value='' placeholder='渋谷'/>
				reg_date :  <input type='text' name='reg_date' value='' placeholder='20180711093929'/>
				<br/>
				start_date :  <input type='text' name='start_date' value='' placeholder='20180711'/>
				month_range :  <input type='text' name='month_range' value='' placeholder='2'/>
				price :  <input type='text' name='price' value='' placeholder='23000'/>
				<br/>
				ticket_img :  <input type='file' name='ticket_img' value='' placeholder=''/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）

				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner'>
			<h2><small>/attendance/api [saveTicketFiles]</small></h2>
			<iframe name='ticketfile' id='ticketfile' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='ticketfile' id='ticketfilef'>
				action : <select name='action'>
							<option value='saveTicketFiles'>saveTicketFiles</option>
						</select>
				<br/>
				type :  <select name='type'>
							<option value='insert'>insert</option>
							<option value='delete'>delete</option>
						</select>
				<br/>
				primarykey : <input type='text' name='primarykey' value='20180621093600'/>
				<br/>
				ticketfile : <input type='file' name='ticketfile' style='width:200px;' value=''/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<p class='clearfix'></p>
</div>


<p class='clearfix'></p>
<div class='topbox' style='display:none;'>
	<h1>交通費（削除予定　２０２０-０７－０１） <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [loadExpense]</small></h2>
			<iframe name='loadExpense' id='loadExpense' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='loadExpense'>
				action : <select name='action'>
							<option value='loadExpense'>loadExpense</option>
						</select>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				<br/>
				year : <select name='year'>
							<option value='2017'>2017</option>
							<option value='2018'>2018</option>
							<option value='2019'>2019</option>
							<option value='2020' selected='selected'>2020</option>
							<option value='2021'>2021</option>
							<option value='2022'>2022</option>
							<option value='2023'>2023</option>
							<option value='2024'>2024</option>
							<option value='2025'>2025</option>
							<option value='2026'>2026</option>
							<option value='2027'>2027</option>
							<option value='2028'>2028</option>
							<option value='2029'>2029</option>
							<option value='2030'>2030</option>
						</select>
				<br/>
				month : <select name='month'>
							<option value='1'>1</option>
							<option value='2'>2</option>
							<option value='3'>3</option>
							<option value='4'>4</option>
							<option value='5'>5</option>
							<option value='6'>6</option>
							<option value='7'>7</option>
							<option value='8'>8</option>
							<option value='9'>9</option>
							<option value='10'>10</option>
							<option value='11'>11</option>
							<option value='12'>12</option>
						</select>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/attendance/api [editExpense]</small></h2>
			<iframe name='editExpense' id='editExpense' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='editExpense'>
				action : <select name='action'>
							<option value='editExpense'>editExpense</option>
						</select>
				delete : <select name='delete'>
							<option value='0'>0 = 登録・修正</option>
							<option value='1'>1 = 削除</option>
						</select>
				<br/>
				idx :  <input type='text' name='idx' value='' placeholder='数字'/>
				<br/>
				user_id :  <input type='text' name='user_id' value='test@gngs.co.jp'/>
				category :  <input type='text' name='category' value='' placeholder='10'/>
				<br/>
				from_location :  <input type='text' name='from_location' value='' placeholder='蓮田'/>
				to_location :  <input type='text' name='to_location' value='' placeholder='渋谷'/>
				use_date :  <input type='text' name='use_date' value='' placeholder='20180711'/>
				reg_date :  <input type='text' name='reg_date' value='' placeholder='20180711093929'/>
				<br/>
				reason :  <input type='text' name='reason' value='' placeholder='理由'/>
				price :  <input type='text' name='price' value='' placeholder='23000'/>
				ticket_img :  <input type='file' name='ticket_img' value='' placeholder=''/>
				<br/><span style='color:red;font-size:12px;'>変更点： user_idはメールアドレスそのまま（.を_に変更しない。）
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>


	<div class='flo'>
		<div class='inner'>
			<h2><small>/attendance/api [saveExpenseFiles]</small></h2>
			<iframe name='ticketfile' id='ticketfile' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/attendance/api' target='ticketfile' id='ticketfilef'>
				action : <select name='action'>
							<option value='saveExpenseFiles'>saveExpenseFiles</option>
						</select>
				<br/>
				type :  <select name='type'>
							<option value='insert'>insert</option>
							<option value='delete'>delete</option>
						</select>
				<br/>
				primarykey : <input type='text' name='primarykey' value='20180621093600'/>
				<br/>
				ticketfile : <input type='file' name='ticketfile' style='width:200px;' value=''/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<p class='clearfix'></p>
</div>


<p class='clearfix'></p>
<div class='topbox'>
	<h1>マスター情報<button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/system/master [visa]</small></h2>
			<iframe name='visa' id='visa' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/master' target='visa'>
				action : <select name='action'>
							<option value='visa'>visa</option>
							<option value='holiday'>holiday</option>
						</select>
				<br/>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<p class='clearfix'></p>
</div>








<p class='clearfix'></p>
<div class='topbox'>
	<h1>名刺情報API（特別） <button class='pmbutton' onclick='opencloser(this);'>開ける</button></h1>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/optionalservice/api [getNameCardList]</small></h2>
			<iframe name='getNameCardList' id='getNameCardList' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/optionalservice/api' target='getNameCardList'>
				action : <select name='action'>
							<option value='getNameCardList'>getNameCardList</option>
						</select>
				<br/>
				auth_code :  <input type='text' name='auth_code' value='' placeholder='AFEWAF8AEW98FJA3O2F3AFFEWFADSF'/>
				<br/>
				data_select : <select name='data_select'>
							<option value='all'>all</option>
							<option value='newest'>newest</option>
						</select>
				<br/>
				update_regdate : <input type='text' name='update_regdate' value='' placeholder='20230607170300'/>
				<br/>

				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner' style='height:350px;'>
			<h2><small>/optionalservice/api [setNameCard]</small></h2>
			<iframe name='setNameCard' id='setNameCard' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/optionalservice/api' target='setNameCard'>
				action : <select name='action'>
							<option value='setNameCard'>setNameCard</option>
						</select>
				delete : <select name='delete'>
							<option value='0'>0 = 登録・修正</option>
							<option value='1'>1 = 削除</option>
						</select>
				<br/>
				regDate :  <input type='text' name='regDate' value='' placeholder='yyyyMMddHHmmss'/>
				auth_code :  <input type='text' name='auth_code' value='test@gngs.co.jp'/>
				<br/>
				relationship :  <input type='text' name='relationship' value='' placeholder='0'/>
				company :  <input type='text' name='company' value='' placeholder='蓮田'/>
				department :  <input type='text' name='department' value='' placeholder='渋谷'/>
				<br/>
				title :  <input type='text' name='title' value='' placeholder='20180711'/>
				name :  <input type='text' name='name' value='' placeholder='20180711093929'/>
				tel :  <input type='text' name='tel' value='' placeholder='理由'/>
				<br/>
				phone :  <input type='text' name='phone' value='' placeholder='23000'/>
				mail :  <input type='text' name='mail' value='' placeholder='23000'/>
				uRegdate :  <input type='text' name='uRegdate' value='' placeholder='23000'/>
				<br/>
				photo :  <input type='file' name='photo' value='' placeholder=''/>
				<br/><input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<p class='clearfix'></p>
</div>
















<p class='clearfix'></p>
<div class='topbox' style='display:none;'>
	<h1>절대사용금지</h1>
	<!--
	<div class='flo'>
		<div class='inner'>
			<h2><small>/system/usercopy</small></h2>
			<iframe name='usercopy' id='usercopy' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/usercopy' target='usercopy'>
				company_mail :  <input type='text' name='company_mail' value='test@gngs.co.jp'/>
				new_mail :  <input type='text' name='new_mail' value='test3@gngs.co.jp'/>
				password :  <input type='text' name='password' value='gngs1234'/>
				<br/><span style='color:red;font-size:12px;'>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>

	<div class='flo'>
		<div class='inner'>
			<h2><small>/system/userdelete</small></h2>
			<iframe name='userdelete' id='userdelete' style='width:100%;height:150px;border:1px solid black;'></iframe>
			<form method='post' enctype='multipart/form-data' action='/system/userdelete' target='userdelete'>
				company_mail :  <input type='text' name='company_mail' value='test3@gngs.co.jp'/>
				employee_idx :  <input type='text' name='employee_idx' value=''/>
				<br/><span style='color:red;font-size:12px;'>
				<input type='submit' value='送信'/>
				<br/><p style='font-size:11px;line-height:13px;'>
				</p>
			</form>
		</div>
	</div>
	-->

	<p class='clearfix'></p>
</div>


</body>
</html>