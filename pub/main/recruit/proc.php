<?php
	// 개별 페이지 실행 방지. 해당 문자열은 inc.constant.php에 정의된다.
	define("__AF__", TRUE);
	// adframe 템플릿 페이지 설정.
	include($_SERVER["DOCUMENT_ROOT"] . "/adframe/af_common.php");
	// PHP7 compatibility: mysql_* shim using PEAR DB
	if (!isset($HTTP_POST_FILES) || !is_array($HTTP_POST_FILES)) { $HTTP_POST_FILES = $_FILES; }
	if (!function_exists('mysql_query')) {
		function mysql_query($q) { global $adb; $r=$adb->query($q); return PEAR::isError($r)?false:$r; }
		function mysql_num_rows($r) { if(!$r)return 0; return method_exists($r,'numRows')?$r->numRows():0; }
		function mysql_insert_id() { global $adb; return (int)$adb->getOne('SELECT LAST_INSERT_ID()'); }
		function mysql_fetch_array($r,$t=0) { if(!$r)return false; return $r->fetchRow(DB_FETCHMODE_ASSOC); }
	}


	function Error( $msg ) {
		echo "<script> alert('".$msg."'); history.back(); </script>";
		exit;
	}

	// 업로드 용량 초과 안내
	// post_max_size 초과 시 $_POST/$_FILES 가 통째로 비어서 넘어온다.
	if (empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
		Error("첨부파일 용량이 초과되었습니다. (최대 ".ini_get('upload_max_filesize').")");
	}
	// upload_max_filesize / MAX_FILE_SIZE 초과 시 error 값만 세팅되고 size 는 0 으로 온다.
	if (isset($_FILES['file1']) && in_array($_FILES['file1']['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE))) {
		Error("첨부파일 용량이 초과되었습니다. (최대 ".ini_get('upload_max_filesize').")");
	}

	$j = $_POST["j"];
	// [보안] SQL/스크립트에 쓰이는 식별값 정규화
	if (isset($wr_id)) $wr_id = (int)$wr_id;
	if (isset($pass_check)) $pass_check = rawurlencode((string)$pass_check);

	$id = date("Ymd");

	$reg_date = time();

	if($HTTP_POST_FILES[file1]) {
		$file1 = $HTTP_POST_FILES[file1][tmp_name];
		$file1_name = $HTTP_POST_FILES[file1][name];
		$file1_size = $HTTP_POST_FILES[file1][size];
		$file1_type = $HTTP_POST_FILES[file1][type];
	}

	if($file1_size>0&&$file1) {

		if(!is_uploaded_file($file1)) Error("정상적인 방법으로 업로드 해주세요");
		$file1_size=filesize($file1);

		// 업로드 금지
		if($file1_size>0) {
			$s_file_name1 = $file1_name;
			$temp1=explode(".",$file1_name);
			// 업로드 금지 확장자(웹쉘/실행 가능 파일 등). 이중 확장자(shell.php.jpg) 우회를 막기 위해
			// 파일명의 모든 '.' 구간을 검사한다.
			$denied_ext = array(
				'php','php3','php4','php5','php7','php8','phtml','pht','phps','phar','inc','module',
				'asp','aspx','asa','asax','ascx','ashx','asmx','cer','cdx','jsp','jspx','jspf','jsw','jsv',
				'cgi','pl','py','pyc','rb','sh','bash','lua','exe','com','bat','cmd','dll','so','msi','scr','vbs','vbe','wsf','wsh','ps1',
				'htm','html','xhtml','shtml','shtm','htaccess','htpasswd','ini','user','js','jar','war','svg','swf'
			);
			if (count($temp1) < 2) { Error("허용되지 않는 파일 형식입니다."); }
			foreach ($temp1 as $k => $seg) {
				if ($k == 0) continue;
				// 공백, 널바이트, 끝의 점 등 우회 문자 제거 후 비교
				$seg = strtolower(trim(str_replace("\0", "", $seg)));
				if ($seg === '' || in_array($seg, $denied_ext)) { Error("허용되지 않는 파일 형식입니다."); }
			}
			if (strpos($file1_name, "\0") !== false) { Error("허용되지 않는 파일 형식입니다."); }
			$ext1 = strtolower(preg_replace('/[^A-Za-z0-9]/', '', end($temp1)));
			if ($ext1 === '') { Error("허용되지 않는 파일 형식입니다."); }
			$temp1_name = $reg_date.'.'.$ext1;

			$file1 = preg_replace("/\\\\\\\\/","\\\\", $file1);
			$s_file_name1 = str_replace(" ","_",$s_file_name1);
			$s_file_name1 = str_replace("-","_",$s_file_name1);

			// 디렉토리를 검사함
			// apache 계정이 ch 그룹에도 속해있어(/etc/group), 소유자가 ch인 디렉토리/파일은
			// "그룹" 권한으로 검사된다(더 널널한 "기타" 권한은 적용 안 됨). 그룹 권한을 비워두던
			// 기존 0706/0707 로는 apache가 쓰기(및 접근) 자체가 막혀 업로드가 항상 실패했다.
			if(!is_dir("./file_data/".$id)) {
				@mkdir("./file_data/".$id,0777);
				@chmod("./file_data/".$id,0777);
			}

			// 중복파일이 있을때;;
			if(file_exists("./file_data/$id/".$temp1_name)) {
				@mkdir("./file_data/$id/".$reg_date,0777);
				if(!move_uploaded_file($file1,"./file_data/$id/".$reg_date."/".$temp1_name)) Error("파일업로드가 제대로 되지 않았습니다");
				$file_name1 = "/recruit/file_data/$id/".$reg_date."/".$temp1_name;
				@chmod($file_name1,0777);
				@chmod("./file_data/$id/".$reg_date,0777);
			} else {
				if(!move_uploaded_file($file1,"./file_data/$id/".$temp1_name)) Error("파일업로드가 제대로 되지 않았습니다");
				$file_name1 = "/recruit/file_data/$id/".$temp1_name;
				@chmod($file_name1,0777);
			}
		}
	}


	if($apply_major == "간호학과"){
		$apply_num_1 = "간호";
		$apply_num_etcIdx = "02";
	}elseif($apply_major=="작업치료과"){
		$apply_num_1 = "작치";
		$apply_num_etcIdx = "";
	}else{
		$apply_num_1 = str_replace("과","",$apply_major);
		$apply_num_etcIdx = "";
	}

//################################################
// 접수번호 수정내용
$apply_num_2 = "(2019-1)";



//################################################

/*
	if($gubun=="정년과정"){
		$apply_num_2 = "(정)";
	}elseif($gubun=="비정년과정"){
		$apply_num_2 = "(비)";
	}

*/
/*
	if($type_gubun == "정신간호학"){
		$apply_num_3 = "-정신-";
	}else{
		$apply_num_3 = "-간호-";
	}
*/
	$kor_name = trim($_POST["kor_name"]);
	$phone = $phone1."-".$phone2."-".$phone3;

	// 중복 지원 방지: 이름+전화번호+resume_num이 일치하는 지원서가 이미 있으면
	// 새로 만들지 않고 그 지원서를 수정(UPDATE)하도록 전환한다.
	// (private.php의 사전 중복확인을 못 거치고 곧장 들어온 경우를 위한 안전장치)
	if ( $j == "" ) {
		$dup_check_sql = " select wr_id from recruit_copy where kor_name = '".addslashes($kor_name)."' and phone = '".addslashes($phone)."' and resume_num = '".addslashes($resume_num)."' ";
		$dup_check_rs = mysql_query($dup_check_sql);
		if ( $dup_check_rs && mysql_num_rows($dup_check_rs) > 0 ) {
			$dup_row = mysql_fetch_assoc($dup_check_rs);
			$wr_id = $dup_row['wr_id'];
			$j = "u";
			$dup_redirect_to_list = true;
		}
	}

// [보안] 수정(update) 요청은 대상 지원서의 비밀번호가 일치할 때만 허용 (타인 지원서 변조 방지)
if ( $j == "u" ) {
	$__chk = ($_POST["pass"] !== "") ? mysql_query("SELECT wr_id FROM recruit1 WHERE parent='".addslashes($wr_id)."' AND password='".addslashes($_POST["pass"])."'") : false;
	if ( !$__chk || mysql_num_rows($__chk) == 0 ) {
		if ( isset($dup_redirect_to_list) && $dup_redirect_to_list ) Error("이미 접수된 지원서가 있습니다. 기존 비밀번호로 수정해 주세요.");
		Error("비밀번호가 올바르지 않습니다.");
	}
}

	$apply_count=mysql_num_rows(mysql_query("SELECT * FROM recruit_copy WHERE resume_num='$resume_num'"));

	if($apply_count < 10){
		$apply_count = $apply_count + 1;
		$apply_count = "0".$apply_count;
	}else{
		$apply_count = $apply_count+1;
	}

	if($j==""){
		$apply_num = $apply_num_1.$apply_num_2."-".$apply_num_etcIdx."-";
	}elseif($j=="u"){

		$resume_data = mysql_fetch_array(mysql_query("SELECT apply_num FROM recruit1 WHERE wr_id='$wr_id'"));
		$apply_count_u = explode("-",$resume_data[apply_num]);
		$apply_count_u_idx = count($apply_count_u) - 1;

		$apply_num = $apply_num_1.$apply_num_2."-".$apply_num_etcIdx."-".$apply_count_u[$apply_count_u_idx];

	}

	$birth = $bYear."-".$bMonth."-".$bDay;
	if($hTel1 && $hTel2 && $hTel3){$hTel = $hTel1."-".$hTel2."-".$hTel3;}
	if($jTel1 && $jTel2 && $jTel3){$jTel = $jTel1."-".$jTel2."-".$jTel3;}
	$zip = $zip1."-".$zip2;
	$hPeriod = $hPeriod1."~".$hPeriod2;

	$cPeriod = $cPeriod1."~".$cPeriod2;

	$cPeriod1 = $cPeriod1_1."~".$cPeriod1_2;

	$uPeriod = $uPeriod1."~".$uPeriod2;

	$uPeriod1 = $uPeriod1_1."~".$uPeriod1_2;

	$mPeriod = $mPeriod1."~".$mPeriod2;

	$mPeriod1 = $mPeriod1_1."~".$mPeriod1_2;

	$dPeriod = $dPeriod1."~".$dPeriod2;

	$dPeriod1 = $dPeriod1_1."~".$dPeriod1_2;

	$jpsParts1 = array_filter(array($jpsYear1,$jpsMonth1,$jpsDate1),'strlen'); if($jpsParts1)$jpsPeriod1 = implode("-",$jpsParts1);
	$jpeParts1 = array_filter(array($jpeYear1,$jpeMonth1,$jpeDate1),'strlen'); if($jpeParts1)$jpePeriod1 = implode("-",$jpeParts1);
	//if($jobYear1 && $jobMonth1){$jobPeriod1 = $jobYear1."-".$jobMonth1;}
	if($jobYear1 || $jobMonth1){$jobPeriod1 = $jobYear1."-".$jobMonth1;}
	$jpsParts2 = array_filter(array($jpsYear2,$jpsMonth2,$jpsDate2),'strlen'); if($jpsParts2)$jpsPeriod2 = implode("-",$jpsParts2);
	$jpeParts2 = array_filter(array($jpeYear2,$jpeMonth2,$jpeDate2),'strlen'); if($jpeParts2)$jpePeriod2 = implode("-",$jpeParts2);
	//if($jobYear2 && $jobMonth2){$jobPeriod2 = $jobYear2."-".$jobMonth2;}
	if($jobYear2 || $jobMonth2){$jobPeriod2 = $jobYear2."-".$jobMonth2;}
	$jpsParts3 = array_filter(array($jpsYear3,$jpsMonth3,$jpsDate3),'strlen'); if($jpsParts3)$jpsPeriod3 = implode("-",$jpsParts3);
	$jpeParts3 = array_filter(array($jpeYear3,$jpeMonth3,$jpeDate3),'strlen'); if($jpeParts3)$jpePeriod3 = implode("-",$jpeParts3);
	//if($jobYear3 && $jobMonth3){$jobPeriod3 = $jobYear3."-".$jobMonth3;}
	if($jobYear3 || $jobMonth3){$jobPeriod3 = $jobYear3."-".$jobMonth3;}
	$jpsParts4 = array_filter(array($jpsYear4,$jpsMonth4,$jpsDate4),'strlen'); if($jpsParts4)$jpsPeriod4 = implode("-",$jpsParts4);
	$jpeParts4 = array_filter(array($jpeYear4,$jpeMonth4,$jpeDate4),'strlen'); if($jpeParts4)$jpePeriod4 = implode("-",$jpeParts4);
	//if($jobYear4 && $jobMonth4){$jobPeriod4 = $jobYear4."-".$jobMonth4;}
	if($jobYear4 || $jobMonth4){$jobPeriod4 = $jobYear4."-".$jobMonth4;}
	$jpsParts5 = array_filter(array($jpsYear5,$jpsMonth5,$jpsDate5),'strlen'); if($jpsParts5)$jpsPeriod5 = implode("-",$jpsParts5);
	$jpeParts5 = array_filter(array($jpeYear5,$jpeMonth5,$jpeDate5),'strlen'); if($jpeParts5)$jpePeriod5 = implode("-",$jpeParts5);
	//if($jobYear5 && $jobMonth5){$jobPeriod5 = $jobYear5."-".$jobMonth5;}
	if($jobYear5 || $jobMonth5){$jobPeriod5 = $jobYear5."-".$jobMonth5;}
	$jpsParts6 = array_filter(array($jpsYear6,$jpsMonth6,$jpsDate6),'strlen'); if($jpsParts6)$jpsPeriod6 = implode("-",$jpsParts6);
	$jpeParts6 = array_filter(array($jpeYear6,$jpeMonth6,$jpeDate6),'strlen'); if($jpeParts6)$jpePeriod6 = implode("-",$jpeParts6);
	//if($jobYear6 && $jobMonth6){$jobPeriod6 = $jobYear6."-".$jobMonth6;}
	if($jobYear6 || $jobMonth6){$jobPeriod6 = $jobYear6."-".$jobMonth6;}
	$jpsParts7 = array_filter(array($jpsYear7,$jpsMonth7,$jpsDate7),'strlen'); if($jpsParts7)$jpsPeriod7 = implode("-",$jpsParts7);
	$jpeParts7 = array_filter(array($jpeYear7,$jpeMonth7,$jpeDate7),'strlen'); if($jpeParts7)$jpePeriod7 = implode("-",$jpeParts7);
	//if($jobYear7 && $jobMonth7){$jobPeriod7 = $jobYear7."-".$jobMonth7;}
	if($jobYear7 || $jobMonth7){$jobPeriod7 = $jobYear7."-".$jobMonth7;}
	$jpsParts8 = array_filter(array($jpsYear8,$jpsMonth8,$jpsDate8),'strlen'); if($jpsParts8)$jpsPeriod8 = implode("-",$jpsParts8);
	$jpeParts8 = array_filter(array($jpeYear8,$jpeMonth8,$jpeDate8),'strlen'); if($jpeParts8)$jpePeriod8 = implode("-",$jpeParts8);
	//if($jobYear8 && $jobMonth8){$jobPeriod8 = $jobYear8."-".$jobMonth8;}
	if($jobYear8 || $jobMonth8){$jobPeriod8 = $jobYear8."-".$jobMonth8;}
	$jpsParts9 = array_filter(array($jpsYear9,$jpsMonth9,$jpsDate9),'strlen'); if($jpsParts9)$jpsPeriod9 = implode("-",$jpsParts9);
	$jpeParts9 = array_filter(array($jpeYear9,$jpeMonth9,$jpeDate9),'strlen'); if($jpeParts9)$jpePeriod9 = implode("-",$jpeParts9);
	//if($jobYear9 && $jobMonth9){$jobPeriod9 = $jobYear9."-".$jobMonth9;}
	if($jobYear9 || $jobMonth9){$jobPeriod9 = $jobYear9."-".$jobMonth9;}
	$jpsParts10 = array_filter(array($jpsYear10,$jpsMonth10,$jpsDate10),'strlen'); if($jpsParts10)$jpsPeriod10 = implode("-",$jpsParts10);
	$jpeParts10 = array_filter(array($jpeYear10,$jpeMonth10,$jpeDate10),'strlen'); if($jpeParts10)$jpePeriod10 = implode("-",$jpeParts10);
	//if($jobYear10 && $jobMonth10){$jobPeriod10 = $jobYear10."-".$jobMonth10;}
	if($jobYear10 || $jobMonth10){$jobPeriod10 = $jobYear10."-".$jobMonth10;}
	$jpsParts11 = array_filter(array($jpsYear11,$jpsMonth11,$jpsDate11),'strlen'); if($jpsParts11)$jpsPeriod11 = implode("-",$jpsParts11);
	$jpeParts11 = array_filter(array($jpeYear11,$jpeMonth11,$jpeDate11),'strlen'); if($jpeParts11)$jpePeriod11 = implode("-",$jpeParts11);
	//if($jobYear11 && $jobMonth11){$jobPeriod11 = $jobYear11."-".$jobMonth11;}
	if($jobYear11 || $jobMonth11){$jobPeriod11 = $jobYear11."-".$jobMonth11;}
	$jpsParts12 = array_filter(array($jpsYear12,$jpsMonth12,$jpsDate12),'strlen'); if($jpsParts12)$jpsPeriod12 = implode("-",$jpsParts12);
	$jpeParts12 = array_filter(array($jpeYear12,$jpeMonth12,$jpeDate12),'strlen'); if($jpeParts12)$jpePeriod12 = implode("-",$jpeParts12);
	//if($jobYear12 && $jobMonth12){$jobPeriod12 = $jobYear12."-".$jobMonth12;}
	if($jobYear12 || $jobMonth12){$jobPeriod12 = $jobYear12."-".$jobMonth12;}
	$jpsParts13 = array_filter(array($jpsYear13,$jpsMonth13,$jpsDate13),'strlen'); if($jpsParts13)$jpsPeriod13 = implode("-",$jpsParts13);
	$jpeParts13 = array_filter(array($jpeYear13,$jpeMonth13,$jpeDate13),'strlen'); if($jpeParts13)$jpePeriod13 = implode("-",$jpeParts13);
	//if($jobYear13 && $jobMonth13){$jobPeriod13 = $jobYear13."-".$jobMonth13;}
	if($jobYear13 || $jobMonth13){$jobPeriod13 = $jobYear13."-".$jobMonth13;}
	$jpsParts14 = array_filter(array($jpsYear14,$jpsMonth14,$jpsDate14),'strlen'); if($jpsParts14)$jpsPeriod14 = implode("-",$jpsParts14);
	$jpeParts14 = array_filter(array($jpeYear14,$jpeMonth14,$jpeDate14),'strlen'); if($jpeParts14)$jpePeriod14 = implode("-",$jpeParts14);
	//if($jobYear14 && $jobMonth14){$jobPeriod14 = $jobYear14."-".$jobMonth14;}
	if($jobYear14 || $jobMonth14){$jobPeriod14 = $jobYear14."-".$jobMonth14;}
	$jpsParts15 = array_filter(array($jpsYear15,$jpsMonth15,$jpsDate15),'strlen'); if($jpsParts15)$jpsPeriod15 = implode("-",$jpsParts15);
	$jpeParts15 = array_filter(array($jpeYear15,$jpeMonth15,$jpeDate15),'strlen'); if($jpeParts15)$jpePeriod15 = implode("-",$jpeParts15);
	//if($jobYear15 && $jobMonth15){$jobPeriod15 = $jobYear15."-".$jobMonth15;}
	if($jobYear15 || $jobMonth15){$jobPeriod15 = $jobYear15."-".$jobMonth15;}

	$apply_major = addslashes($apply_major);
	$major = addslashes($major);
	$gubun = addslashes($gubun);
	$kor_name = addslashes($kor_name);
	$eng_name = addslashes($eng_name);
	$chi_name = addslashes($chi_name);
	$sex = addslashes($sex);
	$country = addslashes($country);
	$married = addslashes($married);
	$army = addslashes($army);
	$birth = addslashes($birth);
	$age = addslashes($age);
	$hTel = addslashes($hTel);
	$jTel = addslashes($jTel);
	$phone = addslashes($phone);
	$email = addslashes($email);
	$zip = addslashes($zip);
	$zonecode = addslashes($zonecode);
	$addr1 = addslashes($addr1);
	$addr2 = addslashes($addr2);
	$company = addslashes($company);
	$hPeriod = addslashes($hPeriod);
	$hSchool = addslashes($hSchool);
	$cPeriod = addslashes($cPeriod);
	$colleage = addslashes($colleage);
	$cMajor = addslashes($cMajor);
	$cDegree = addslashes($cDegree);
	$cDegree_date = addslashes($cDegree_date);
	$cScore = addslashes($cScore);
	$cTotal = addslashes($cTotal);
	$cPeriod1 = addslashes($cPeriod1);
	$colleage1 = addslashes($colleage1);
	$cMajor1 = addslashes($cMajor1);
	$cDegree1 = addslashes($cDegree1);
	$cDegree_date1 = addslashes($cDegree_date1);
	$cScore1 = addslashes($cScore1);
	$cTotal1 = addslashes($cTotal1);
	$uPeriod = addslashes($uPeriod);
	$univ = addslashes($univ);
	$uMajor = addslashes($uMajor);
	$uDegree = addslashes($uDegree);
	$uDegree_date = addslashes($uDegree_date);
	$uScore = addslashes($uScore);
	$uTotal = addslashes($uTotal);
	$uPeriod1 = addslashes($uPeriod1);
	$univ1 = addslashes($univ1);
	$uMajor1 = addslashes($uMajor1);
	$uDegree1 = addslashes($uDegree1);
	$uDegree_date1 = addslashes($uDegree_date1);
	$uScore1 = addslashes($uScore1);
	$uTotal1 = addslashes($uTotal1);
	$mPeriod = addslashes($mPeriod);
	$master = addslashes($master);
	$mMajor = addslashes($mMajor);
	$mDegree = addslashes($mDegree);
	$mDegree_date = addslashes($mDegree_date);
	$mScore = addslashes($mScore);
	$mTotal = addslashes($mTotal);
	$mPeriod1 = addslashes($mPeriod1);
	$master1 = addslashes($master1);
	$mMajor1 = addslashes($mMajor1);
	$mDegree1 = addslashes($mDegree1);
	$mDegree_date1 = addslashes($mDegree_date1);
	$mScore1 = addslashes($mScore1);
	$mTotal1 = addslashes($mTotal1);
	$dPeriod = addslashes($dPeriod);
	$doctor = addslashes($doctor);
	$dMajor = addslashes($dMajor);
	$dDegree = addslashes($dDegree);
	$dDegree_date = addslashes($dDegree_date);
	$dScore = addslashes($dScore);
	$dTotal = addslashes($dTotal);
	$dPeriod1 = addslashes($dPeriod1);
	$doctor1 = addslashes($doctor1);
	$dMajor1 = addslashes($dMajor1);
	$dDegree1 = addslashes($dDegree1);
	$dDegree_date1 = addslashes($dDegree_date1);
	$dScore1 = addslashes($dScore1);
	$dTotal1 = addslashes($dTotal1);
	$jpsPeriod1 = addslashes($jpsPeriod1);
	$jpePeriod1 = addslashes($jpePeriod1);
	$jobPeriod1 = addslashes($jobPeriod1);
	$jobCompany1 = addslashes($jobCompany1);
	$jobDegree1 = addslashes($jobDegree1);
	$jpsPeriod2 = addslashes($jpsPeriod2);
	$jpePeriod2 = addslashes($jpePeriod2);
	$jobPeriod2 = addslashes($jobPeriod2);
	$jobCompany2 = addslashes($jobCompany2);
	$jobDegree2 = addslashes($jobDegree2);
	$jpsPeriod3 = addslashes($jpsPeriod3);
	$jpePeriod3 = addslashes($jpePeriod3);
	$jobPeriod3 = addslashes($jobPeriod3);
	$jobCompany3 = addslashes($jobCompany3);
	$jobDegree3 = addslashes($jobDegree3);
	$jpsPeriod4 = addslashes($jpsPeriod4);
	$jpePeriod4 = addslashes($jpePeriod4);
	$jobPeriod4 = addslashes($jobPeriod4);
	$jobCompany4 = addslashes($jobCompany4);
	$jobDegree4 = addslashes($jobDegree4);
	$jpsPeriod5 = addslashes($jpsPeriod5);
	$jpePeriod5 = addslashes($jpePeriod5);
	$jobPeriod5 = addslashes($jobPeriod5);
	$jobCompany5 = addslashes($jobCompany5);
	$jobDegree5 = addslashes($jobDegree5);
	$jpsPeriod6 = addslashes($jpsPeriod6);
	$jpePeriod6 = addslashes($jpePeriod6);
	$jobPeriod6 = addslashes($jobPeriod6);
	$jobCompany6 = addslashes($jobCompany6);
	$jobDegree6 = addslashes($jobDegree6);
	$jpsPeriod7 = addslashes($jpsPeriod7);
	$jpePeriod7 = addslashes($jpePeriod7);
	$jobPeriod7 = addslashes($jobPeriod7);
	$jobCompany7 = addslashes($jobCompany7);
	$jobDegree7 = addslashes($jobDegree7);
	$jpsPeriod8 = addslashes($jpsPeriod8);
	$jpePeriod8 = addslashes($jpePeriod8);
	$jobPeriod8 = addslashes($jobPeriod8);
	$jobCompany8 = addslashes($jobCompany8);
	$jobDegree8 = addslashes($jobDegree8);
	$jpsPeriod9 = addslashes($jpsPeriod9);
	$jpePeriod9 = addslashes($jpePeriod9);
	$jobPeriod9 = addslashes($jobPeriod9);
	$jobCompany9 = addslashes($jobCompany9);
	$jobDegree9 = addslashes($jobDegree9);
	$jpsPeriod10 = addslashes($jpsPeriod10);
	$jpePeriod10 = addslashes($jpePeriod10);
	$jobPeriod10 = addslashes($jobPeriod10);
	$jobCompany10 = addslashes($jobCompany10);
	$jobDegree10 = addslashes($jobDegree10);
	$jpsPeriod11 = addslashes($jpsPeriod11);
	$jpePeriod11 = addslashes($jpePeriod11);
	$jobPeriod11 = addslashes($jobPeriod11);
	$jobCompany11 = addslashes($jobCompany11);
	$jobDegree11 = addslashes($jobDegree11);
	$jpsPeriod12 = addslashes($jpsPeriod12);
	$jpePeriod12 = addslashes($jpePeriod12);
	$jobPeriod12 = addslashes($jobPeriod12);
	$jobCompany12 = addslashes($jobCompany12);
	$jobDegree12 = addslashes($jobDegree12);
	$jpsPeriod13 = addslashes($jpsPeriod13);
	$jpePeriod13 = addslashes($jpePeriod13);
	$jobPeriod13 = addslashes($jobPeriod13);
	$jobCompany13 = addslashes($jobCompany13);
	$jobDegree13 = addslashes($jobDegree13);
	$jpsPeriod14 = addslashes($jpsPeriod14);
	$jpePeriod14 = addslashes($jpePeriod14);
	$jobPeriod14 = addslashes($jobPeriod14);
	$jobCompany14 = addslashes($jobCompany14);
	$jobDegree14 = addslashes($jobDegree14);
	$jpsPeriod15 = addslashes($jpsPeriod15);
	$jpePeriod15 = addslashes($jpePeriod15);
	$jobPeriod15 = addslashes($jobPeriod15);
	$jobCompany15 = addslashes($jobCompany15);
	$jobDegree15 = addslashes($jobDegree15);
	$etc1 = addslashes($etc1);
	$etc1_date = addslashes($etc1_date);
	$etc1_company = addslashes($etc1_company);
	$etc2 = addslashes($etc2);
	$etc2_date = addslashes($etc2_date);
	$etc2_company = addslashes($etc2_company);
	$etc3 = addslashes($etc3);
	$etc3_date = addslashes($etc3_date);
	$etc3_company = addslashes($etc3_company);
	$etc4 = addslashes($etc4);
	$etc4_date = addslashes($etc4_date);
	$etc4_company = addslashes($etc4_company);
	$etc5 = addslashes($etc5);
	$etc5_date = addslashes($etc5_date);
	$etc5_company = addslashes($etc5_company);
	$etc6 = addslashes($etc6);
	$etc6_date = addslashes($etc6_date);
	$etc6_company = addslashes($etc6_company);
	$etc7 = addslashes($etc7);
	$etc7_date = addslashes($etc7_date);
	$etc7_company = addslashes($etc7_company);
	$etc8 = addslashes($etc8);
	$etc8_date = addslashes($etc8_date);
	$etc8_company = addslashes($etc8_company);
	$etc9 = addslashes($etc9);
	$etc9_date = addslashes($etc9_date);
	$etc9_company = addslashes($etc9_company);
	$etc10 = addslashes($etc10);
	$etc10_date = addslashes($etc10_date);
	$etc10_company = addslashes($etc10_company);
	$etc11 = addslashes($etc11);
	$etc11_date = addslashes($etc11_date);
	$etc11_company = addslashes($etc11_company);
	$etc12 = addslashes($etc12);
	$etc12_date = addslashes($etc12_date);
	$etc12_company = addslashes($etc12_company);
	$etc13 = addslashes($etc13);
	$etc13_date = addslashes($etc13_date);
	$etc13_company = addslashes($etc13_company);
	$etc14 = addslashes($etc14);
	$etc14_date = addslashes($etc14_date);
	$etc14_company = addslashes($etc14_company);
	$etc15 = addslashes($etc15);
	$etc15_date = addslashes($etc15_date);
	$etc15_company = addslashes($etc15_company);
	$resume_num = addslashes($resume_num);
	$profile = addslashes($profile);
	$sub_title = addslashes($sub_title);
	$thesis1_school = addslashes($thesis1_school);
	$thesis1_postgraduate = addslashes($thesis1_postgraduate);
	$thesis1_degree = addslashes($thesis1_degree);
	$thesis1_major = addslashes($thesis1_major);
	$thesis1_tutor = addslashes($thesis1_tutor);
	$thesis1_subject = addslashes($thesis1_subject);
	$thesis1_content = addslashes($thesis1_content);
	$thesis2_school = addslashes($thesis2_school);
	$thesis2_postgraduate = addslashes($thesis2_postgraduate);
	$thesis2_degree = addslashes($thesis2_degree);
	$thesis2_major = addslashes($thesis2_major);
	$thesis2_tutor = addslashes($thesis2_tutor);
	$thesis2_subject = addslashes($thesis2_subject);
	$thesis2_content = addslashes($thesis2_content);
	$study1_gubun = addslashes($study1_gubun);
	$study1_subject = addslashes($study1_subject);
	$study1_content = addslashes($study1_content);
	$study1_date = addslashes($study1_date);
	$study1_mem = addslashes($study1_mem);
	$study1_book = addslashes($study1_book);
	$study1_author = addslashes($study1_author);
	$study2_gubun = addslashes($study2_gubun);
	$study2_subject = addslashes($study2_subject);
	$study2_content = addslashes($study2_content);
	$study2_date = addslashes($study2_date);
	$study2_mem = addslashes($study2_mem);
	$study2_book = addslashes($study2_book);
	$study2_author = addslashes($study2_author);
	$study3_gubun = addslashes($study3_gubun);
	$study3_subject = addslashes($study3_subject);
	$study3_content = addslashes($study3_content);
	$study3_date = addslashes($study3_date);
	$study3_mem = addslashes($study3_mem);
	$study3_book = addslashes($study3_book);
	$study3_author = addslashes($study3_author);
	$study4_gubun = addslashes($study4_gubun);
	$study4_subject = addslashes($study4_subject);
	$study4_content = addslashes($study4_content);
	$study4_date = addslashes($study4_date);
	$study4_mem = addslashes($study4_mem);
	$study4_book = addslashes($study4_book);
	$study4_author = addslashes($study4_author);
	$study5_gubun = addslashes($study5_gubun);
	$study5_subject = addslashes($study5_subject);
	$study5_content = addslashes($study5_content);
	$study5_date = addslashes($study5_date);
	$study5_mem = addslashes($study5_mem);
	$study5_book = addslashes($study5_book);
	$study5_author = addslashes($study5_author);
	$study6_gubun = addslashes($study6_gubun);
	$study6_subject = addslashes($study6_subject);
	$study6_content = addslashes($study6_content);
	$study6_date = addslashes($study6_date);
	$study6_mem = addslashes($study6_mem);
	$study6_book = addslashes($study6_book);
	$study6_author = addslashes($study6_author);
	$study7_gubun = addslashes($study7_gubun);
	$study7_subject = addslashes($study7_subject);
	$study7_content = addslashes($study7_content);
	$study7_date = addslashes($study7_date);
	$study7_mem = addslashes($study7_mem);
	$study7_book = addslashes($study7_book);
	$study7_author = addslashes($study7_author);
	$study8_gubun = addslashes($study8_gubun);
	$study8_subject = addslashes($study8_subject);
	$study8_content = addslashes($study8_content);
	$study8_date = addslashes($study8_date);
	$study8_mem = addslashes($study8_mem);
	$study8_book = addslashes($study8_book);
	$study8_author = addslashes($study8_author);
	$study9_gubun = addslashes($study9_gubun);
	$study9_subject = addslashes($study9_subject);
	$study9_content = addslashes($study9_content);
	$study9_date = addslashes($study9_date);
	$study9_mem = addslashes($study9_mem);
	$study9_book = addslashes($study9_book);
	$study9_author = addslashes($study9_author);
	$study10_gubun = addslashes($study10_gubun);
	$study10_subject = addslashes($study10_subject);
	$study10_content = addslashes($study10_content);
	$study10_date = addslashes($study10_date);
	$study10_mem = addslashes($study10_mem);
	$study10_book = addslashes($study10_book);
	$study10_author = addslashes($study10_author);
	$study11_gubun = addslashes($study11_gubun);
	$study11_subject = addslashes($study11_subject);
	$study11_content = addslashes($study11_content);
	$study11_date = addslashes($study11_date);
	$study11_mem = addslashes($study11_mem);
	$study11_book = addslashes($study11_book);
	$study11_author = addslashes($study11_author);
	$study12_gubun = addslashes($study12_gubun);
	$study12_subject = addslashes($study12_subject);
	$study12_content = addslashes($study12_content);
	$study12_date = addslashes($study12_date);
	$study12_mem = addslashes($study12_mem);
	$study12_book = addslashes($study12_book);
	$study12_author = addslashes($study12_author);
	$study13_gubun = addslashes($study13_gubun);
	$study13_subject = addslashes($study13_subject);
	$study13_content = addslashes($study13_content);
	$study13_date = addslashes($study13_date);
	$study13_mem = addslashes($study13_mem);
	$study13_book = addslashes($study13_book);
	$study13_author = addslashes($study13_author);
	$study14_gubun = addslashes($study14_gubun);
	$study14_subject = addslashes($study14_subject);
	$study14_content = addslashes($study14_content);
	$study14_date = addslashes($study14_date);
	$study14_mem = addslashes($study14_mem);
	$study14_book = addslashes($study14_book);
	$study14_author = addslashes($study14_author);
	$study15_gubun = addslashes($study15_gubun);
	$study15_subject = addslashes($study15_subject);
	$study15_content = addslashes($study15_content);
	$study15_date = addslashes($study15_date);
	$study15_mem = addslashes($study15_mem);
	$study15_book = addslashes($study15_book);
	$study15_author = addslashes($study15_author);
	$study16_gubun = addslashes($study16_gubun);
	$study16_subject = addslashes($study16_subject);
	$study16_content = addslashes($study16_content);
	$study16_date = addslashes($study16_date);
	$study16_mem = addslashes($study16_mem);
	$study16_book = addslashes($study16_book);
	$study16_author = addslashes($study16_author);
	$study17_gubun = addslashes($study17_gubun);
	$study17_subject = addslashes($study17_subject);
	$study17_content = addslashes($study17_content);
	$study17_date = addslashes($study17_date);
	$study17_mem = addslashes($study17_mem);
	$study17_book = addslashes($study17_book);
	$study17_author = addslashes($study17_author);
	$study18_gubun = addslashes($study18_gubun);
	$study18_subject = addslashes($study18_subject);
	$study18_content = addslashes($study18_content);
	$study18_date = addslashes($study18_date);
	$study18_mem = addslashes($study18_mem);
	$study18_book = addslashes($study18_book);
	$study18_author = addslashes($study18_author);
	$study19_gubun = addslashes($study19_gubun);
	$study19_subject = addslashes($study19_subject);
	$study19_content = addslashes($study19_content);
	$study19_date = addslashes($study19_date);
	$study19_mem = addslashes($study19_mem);
	$study19_book = addslashes($study19_book);
	$study19_author = addslashes($study19_author);
	$study20_gubun = addslashes($study20_gubun);
	$study20_subject = addslashes($study20_subject);
	$study20_content = addslashes($study20_content);
	$study20_date = addslashes($study20_date);
	$study20_mem = addslashes($study20_mem);
	$study20_book = addslashes($study20_book);
	$study20_author = addslashes($study20_author);
	$pass = addslashes($pass);
	$hSchool_addr = addslashes($hSchool_addr);
	$colleage_addr = addslashes($colleage_addr);
	$colleage1_addr = addslashes($colleage1_addr);
	$univ_addr = addslashes($univ_addr);
	$univ1_addr = addslashes($univ1_addr);
	$master_addr = addslashes($master_addr);
	$master1_addr = addslashes($master1_addr);
	$doctor_addr = addslashes($doctor_addr);
	$doctor1_addr = addslashes($doctor1_addr);

	$query1 = "	apply_major = '$apply_major',
							major = '$major',
							gubun = '$gubun',
							kor_name = '$kor_name',
							eng_name = '$eng_name',
							chi_name = '$chi_name',
							sex = '$sex',
							country = '$country',
							married = '$married',
							army = '$army',
							birth = '$birth',
							age = '$age',
							hTel = '$hTel',
							jTel = '$jTel',
							phone = '$phone',
							email = '$email',
							zip = '$zip',
							zonecode = '$zonecode',
							addr1 = '$addr1',
							addr2 = '$addr2',
							company = '$company',
							hPeriod = '$hPeriod',
							hSchool = '$hSchool',
							cPeriod = '$cPeriod',
							colleage = '$colleage',
							cMajor = '$cMajor',
							cDegree = '$cDegree',
							cDegree_date = '$cDegree_date',
							cScore = '$cScore',
							cTotal = '$cTotal',
							cPeriod1 = '$cPeriod1',
							colleage1 = '$colleage1',
							cMajor1 = '$cMajor1',
							cDegree1 = '$cDegree1',
							cDegree_date1 = '$cDegree_date1',
							cScore1 = '$cScore1',
							cTotal1 = '$cTotal1',
							uPeriod = '$uPeriod',
							univ = '$univ',
							uMajor = '$uMajor',
							uDegree = '$uDegree',
							uDegree_date = '$uDegree_date',
							uScore = '$uScore',
							uTotal = '$uTotal',
							uPeriod1 = '$uPeriod1',
							univ1 = '$univ1',
							uMajor1 = '$uMajor1',
							uDegree1 = '$uDegree1',
							uDegree_date1 = '$uDegree_date1',
							uScore1 = '$uScore1',
							uTotal1 = '$uTotal1',
							mPeriod = '$mPeriod',
							master = '$master',
							mMajor = '$mMajor',
							mDegree = '$mDegree',
							mDegree_date = '$mDegree_date',
							mScore = '$mScore',
							mTotal = '$mTotal',
							mPeriod1 = '$mPeriod1',
							master1 = '$master1',
							mMajor1 = '$mMajor1',
							mDegree1 = '$mDegree1',
							mDegree_date1 = '$mDegree_date1',
							mScore1 = '$mScore1',
							mTotal1 = '$mTotal1',
							dPeriod = '$dPeriod',
							doctor = '$doctor',
							dMajor = '$dMajor',
							dDegree = '$dDegree',
							dDegree_date = '$dDegree_date',
							dScore = '$dScore',
							dTotal = '$dTotal',
							dPeriod1 = '$dPeriod1',
							doctor1 = '$doctor1',
							dMajor1 = '$dMajor1',
							dDegree1 = '$dDegree1',
							dDegree_date1 = '$dDegree_date1',
							dScore1 = '$dScore1',
							dTotal1 = '$dTotal1',
							jpsPeriod1 = '$jpsPeriod1',
							jpePeriod1 = '$jpePeriod1',
							jobPeriod1 = '$jobPeriod1',
							jobCompany1 = '$jobCompany1',
							jobDegree1 = '$jobDegree1',
							jpsPeriod2 = '$jpsPeriod2',
							jpePeriod2 = '$jpePeriod2',
							jobPeriod2 = '$jobPeriod2',
							jobCompany2 = '$jobCompany2',
							jobDegree2 = '$jobDegree2',
							jpsPeriod3 = '$jpsPeriod3',
							jpePeriod3 = '$jpePeriod3',
							jobPeriod3 = '$jobPeriod3',
							jobCompany3 = '$jobCompany3',
							jobDegree3 = '$jobDegree3',
							jpsPeriod4 = '$jpsPeriod4',
							jpePeriod4 = '$jpePeriod4',
							jobPeriod4 = '$jobPeriod4',
							jobCompany4 = '$jobCompany4',
							jobDegree4 = '$jobDegree4',
							jpsPeriod5 = '$jpsPeriod5',
							jpePeriod5 = '$jpePeriod5',
							jobPeriod5 = '$jobPeriod5',
							jobCompany5 = '$jobCompany5',
							jobDegree5 = '$jobDegree5',
							jpsPeriod6 = '$jpsPeriod6',
							jpePeriod6 = '$jpePeriod6',
							jobPeriod6 = '$jobPeriod6',
							jobCompany6 = '$jobCompany6',
							jobDegree6 = '$jobDegree6',
							jpsPeriod7 = '$jpsPeriod7',
							jpePeriod7 = '$jpePeriod7',
							jobPeriod7 = '$jobPeriod7',
							jobCompany7 = '$jobCompany7',
							jobDegree7 = '$jobDegree7',
							jpsPeriod8 = '$jpsPeriod8',
							jpePeriod8 = '$jpePeriod8',
							jobPeriod8 = '$jobPeriod8',
							jobCompany8 = '$jobCompany8',
							jobDegree8 = '$jobDegree8',
							jpsPeriod9 = '$jpsPeriod9',
							jpePeriod9 = '$jpePeriod9',
							jobPeriod9 = '$jobPeriod9',
							jobCompany9 = '$jobCompany9',
							jobDegree9 = '$jobDegree9',
							jpsPeriod10 = '$jpsPeriod10',
							jpePeriod10 = '$jpePeriod10',
							jobPeriod10 = '$jobPeriod10',
							jobCompany10 = '$jobCompany10',
							jobDegree10 = '$jobDegree10',
							jpsPeriod11 = '$jpsPeriod11',
							jpePeriod11 = '$jpePeriod11',
							jobPeriod11 = '$jobPeriod11',
							jobCompany11 = '$jobCompany11',
							jobDegree11 = '$jobDegree11',
							jpsPeriod12 = '$jpsPeriod12',
							jpePeriod12 = '$jpePeriod12',
							jobPeriod12 = '$jobPeriod12',
							jobCompany12 = '$jobCompany12',
							jobDegree12 = '$jobDegree12',
							jpsPeriod13 = '$jpsPeriod13',
							jpePeriod13 = '$jpePeriod13',
							jobPeriod13 = '$jobPeriod13',
							jobCompany13 = '$jobCompany13',
							jobDegree13 = '$jobDegree13',
							jpsPeriod14 = '$jpsPeriod14',
							jpePeriod14 = '$jpePeriod14',
							jobPeriod14 = '$jobPeriod14',
							jobCompany14 = '$jobCompany14',
							jobDegree14 = '$jobDegree14',
							jpsPeriod15 = '$jpsPeriod15',
							jpePeriod15 = '$jpePeriod15',
							jobPeriod15 = '$jobPeriod15',
							jobCompany15 = '$jobCompany15',
							jobDegree15 = '$jobDegree15',
							etc1 = '$etc1',
							etc1_date = '$etc1_date',
							etc1_company = '$etc1_company',
							etc2 = '$etc2',
							etc2_date = '$etc2_date',
							etc2_company = '$etc2_company',
							etc3 = '$etc3',
							etc3_date = '$etc3_date',
							etc3_company = '$etc3_company',
							etc4 = '$etc4',
							etc4_date = '$etc4_date',
							etc4_company = '$etc4_company',
							etc5 = '$etc5',
							etc5_date = '$etc5_date',
							etc5_company = '$etc5_company',
							etc6 = '$etc6',
							etc6_date = '$etc6_date',
							etc6_company = '$etc6_company',
							etc7 = '$etc7',
							etc7_date = '$etc7_date',
							etc7_company = '$etc7_company',
							etc8 = '$etc8',
							etc8_date = '$etc8_date',
							etc8_company = '$etc8_company',
							etc9 = '$etc9',
							etc9_date = '$etc9_date',
							etc9_company = '$etc9_company',
							etc10 = '$etc10',
							etc10_date = '$etc10_date',
							etc10_company = '$etc10_company',
							etc11 = '$etc11',
							etc11_date = '$etc11_date',
							etc11_company = '$etc11_company',
							etc12 = '$etc12',
							etc12_date = '$etc12_date',
							etc12_company = '$etc12_company',
							etc13 = '$etc13',
							etc13_date = '$etc13_date',
							etc13_company = '$etc13_company',
							etc14 = '$etc14',
							etc14_date = '$etc14_date',
							etc14_company = '$etc14_company',
							etc15 = '$etc15',
							etc15_date = '$etc15_date',
							etc15_company = '$etc15_company',
							resume_num = '$resume_num'
	";
	$query2 = "profile = '$profile',
							resume_num = '$resume_num',
							sub_title= '$sub_title',
							thesis1_school = '$thesis1_school',
							thesis1_postgraduate = '$thesis1_postgraduate',
							thesis1_degree = '$thesis1_degree',
							thesis1_major = '$thesis1_major',
							thesis1_tutor = '$thesis1_tutor',
							thesis1_subject = '$thesis1_subject',
							thesis1_content = '$thesis1_content',
							thesis2_school = '$thesis2_school',
							thesis2_postgraduate = '$thesis2_postgraduate',
							thesis2_degree = '$thesis2_degree',
							thesis2_major = '$thesis2_major',
							thesis2_tutor = '$thesis2_tutor',
							thesis2_subject = '$thesis2_subject',
							thesis2_content = '$thesis2_content',
							study1_gubun = '$study1_gubun',
							study1_subject = '$study1_subject',
							study1_content = '$study1_content',
							study1_date = '$study1_date',
							study1_mem = '$study1_mem',
							study1_book = '$study1_book',
							study1_author = '$study1_author',
							study2_gubun = '$study2_gubun',
							study2_subject = '$study2_subject',
							study2_content = '$study2_content',
							study2_date = '$study2_date',
							study2_mem = '$study2_mem',
							study2_book = '$study2_book',
							study2_author = '$study2_author',
							study3_gubun = '$study3_gubun',
							study3_subject = '$study3_subject',
							study3_content = '$study3_content',
							study3_date = '$study3_date',
							study3_mem = '$study3_mem',
							study3_book = '$study3_book',
							study3_author = '$study3_author',
							study4_gubun = '$study4_gubun',
							study4_subject = '$study4_subject',
							study4_content = '$study4_content',
							study4_date = '$study4_date',
							study4_mem = '$study4_mem',
							study4_book = '$study4_book',
							study4_author = '$study4_author',
							study5_gubun = '$study5_gubun',
							study5_subject = '$study5_subject',
							study5_content = '$study5_content',
							study5_date = '$study5_date',
							study5_mem = '$study5_mem',
							study5_book = '$study5_book',
							study5_author = '$study5_author',
							study6_gubun = '$study6_gubun',
							study6_subject = '$study6_subject',
							study6_content = '$study6_content',
							study6_date = '$study6_date',
							study6_mem = '$study6_mem',
							study6_book = '$study6_book',
							study6_author = '$study6_author',
							study7_gubun = '$study7_gubun',
							study7_subject = '$study7_subject',
							study7_content = '$study7_content',
							study7_date = '$study7_date',
							study7_mem = '$study7_mem',
							study7_book = '$study7_book',
							study7_author = '$study7_author',
							study8_gubun = '$study8_gubun',
							study8_subject = '$study8_subject',
							study8_content = '$study8_content',
							study8_date = '$study8_date',
							study8_mem = '$study8_mem',
							study8_book = '$study8_book',
							study8_author = '$study8_author',
							study9_gubun = '$study9_gubun',
							study9_subject = '$study9_subject',
							study9_content = '$study9_content',
							study9_date = '$study9_date',
							study9_mem = '$study9_mem',
							study9_book = '$study9_book',
							study9_author = '$study9_author',
							study10_gubun = '$study10_gubun',
							study10_subject = '$study10_subject',
							study10_content = '$study10_content',
							study10_date = '$study10_date',
							study10_mem = '$study10_mem',
							study10_book = '$study10_book',
							study10_author = '$study10_author',
							study11_gubun = '$study11_gubun',
							study11_subject = '$study11_subject',
							study11_content = '$study11_content',
							study11_date = '$study11_date',
							study11_mem = '$study11_mem',
							study11_book = '$study11_book',
							study11_author = '$study11_author',
							study12_gubun = '$study12_gubun',
							study12_subject = '$study12_subject',
							study12_content = '$study12_content',
							study12_date = '$study12_date',
							study12_mem = '$study12_mem',
							study12_book = '$study12_book',
							study12_author = '$study12_author',
							study13_gubun = '$study13_gubun',
							study13_subject = '$study13_subject',
							study13_content = '$study13_content',
							study13_date = '$study13_date',
							study13_mem = '$study13_mem',
							study13_book = '$study13_book',
							study13_author = '$study13_author',
							study14_gubun = '$study14_gubun',
							study14_subject = '$study14_subject',
							study14_content = '$study14_content',
							study14_date = '$study14_date',
							study14_mem = '$study14_mem',
							study14_book = '$study14_book',
							study14_author = '$study14_author',
							study15_gubun = '$study15_gubun',
							study15_subject = '$study15_subject',
							study15_content = '$study15_content',
							study15_date = '$study15_date',
							study15_mem = '$study15_mem',
							study15_book = '$study15_book',
							study15_author = '$study15_author',
							study16_gubun = '$study16_gubun',
							study16_subject = '$study16_subject',
							study16_content = '$study16_content',
							study16_date = '$study16_date',
							study16_mem = '$study16_mem',
							study16_book = '$study16_book',
							study16_author = '$study16_author',
							study17_gubun = '$study17_gubun',
							study17_subject = '$study17_subject',
							study17_content = '$study17_content',
							study17_date = '$study17_date',
							study17_mem = '$study17_mem',
							study17_book = '$study17_book',
							study17_author = '$study17_author',
							study18_gubun = '$study18_gubun',
							study18_subject = '$study18_subject',
							study18_content = '$study18_content',
							study18_date = '$study18_date',
							study18_mem = '$study18_mem',
							study18_book = '$study18_book',
							study18_author = '$study18_author',
							study19_gubun = '$study19_gubun',
							study19_subject = '$study19_subject',
							study19_content = '$study19_content',
							study19_date = '$study19_date',
							study19_mem = '$study19_mem',
							study19_book = '$study19_book',
							study19_author = '$study19_author',
							study20_gubun = '$study20_gubun',
							study20_subject = '$study20_subject',
							study20_content = '$study20_content',
							study20_date = '$study20_date',
							study20_mem = '$study20_mem',
							study20_book = '$study20_book',
							study20_author = '$study20_author',
							password = '$pass'";

	$query3 = "
						hSchool_addr = '$hSchool_addr',
						colleage_addr = '$colleage_addr',
						colleage1_addr = '$colleage1_addr',
						univ_addr = '$univ_addr',
						univ1_addr = '$univ1_addr',
						master_addr = '$master_addr',
						master1_addr = '$master1_addr',
						doctor_addr = '$doctor_addr',
						doctor1_addr = '$doctor1_addr'
	";

	//$type_gubun = iconv("utf-8","euc-kr",$type_gubun);
	if($j==""){
		$sql = "INSERT recruit_copy SET apply_num='$apply_num',$query1 ,file_name='$file_name1', s_file_name='$s_file_name1'";
		$result = mysql_query($sql);
		$wr_ins_id = mysql_insert_id();
		$sql1 = "INSERT recruit1 SET parent = '$wr_ins_id',wr_datetime=now(),type_gubun='$type_gubun',$query2";
		if($_SERVER['REMOTE_ADDR']=="112.217.216.250"){
			//print_R($sql1);exit;
		}
		$result1 = mysql_query($sql1);
		if(!$result1) error_log("recruit/proc.php INSERT recruit1 실패 (wr_id=$wr_ins_id): ".mysql_error());
		$sql2 = "INSERT recruit_school_addr SET parent = '$wr_ins_id',$query3";
		$result2 = mysql_query($sql2);
		if(!$result2) error_log("recruit/proc.php INSERT recruit_school_addr 실패 (wr_id=$wr_ins_id): ".mysql_error());
		if($result && $result1 && $result2){

			echo "<script>alert('이력서가 정상적으로 접수되었습니다.');location.href='./resume.php?j=u&wr_id=$wr_ins_id&pass=".base64_encode($pass)."'</script>";
		}else{
			echo "<script>alert('이력서 접수 중 오류가 발생했습니다.');history.back();</script>";
		}
	}else if($j=="u"){

		if($s_file_name1){
			$query1 .= " ,file_name='$file_name1', s_file_name='$s_file_name1' ";
		}
		$query1 .= " WHERE wr_id='$wr_id'";
		$sql = "UPDATE recruit_copy SET apply_num='$apply_num', $query1 ";

		$result = mysql_query($sql);
		$sql1 = "UPDATE recruit1 SET type_gubun='$type_gubun',$query2 WHERE parent='$wr_id'";
		$result1 = mysql_query($sql1);
		if(!$result1) error_log("recruit/proc.php UPDATE recruit1 실패 (wr_id=$wr_id): ".mysql_error());
		$sql2 = "UPDATE recruit_school_addr SET $query3 WHERE parent='$wr_id'";
		//print_R($sql2);exit;
		$result2 = mysql_query($sql2);
		if(!$result2) error_log("recruit/proc.php UPDATE recruit_school_addr 실패 (wr_id=$wr_id): ".mysql_error());
		if($result && $result1 && $result2){
			// 신규 지원 시도였다가 중복 감지로 수정 처리된 경우, pass_check 값이 없으므로
			// 비밀번호 확인이 필요한 수정화면 대신 목록으로 보낸다.
			if ( isset($dup_redirect_to_list) && $dup_redirect_to_list ) {
				echo "<script>alert('이미 접수된 지원서가 있어 기존 지원서를 수정 처리했습니다.');location.href='./'</script>";
			} else {
				echo "<script>alert('이력서가 정상적으로 수정되었습니다.');location.href='./resume.php?j=u&wr_id=$wr_id&pass=$pass_check'</script>";
			}
		}else{
			echo "<script>alert('오류가 발생하였습니다.');history.back();</script>";
		}
	}
?>
