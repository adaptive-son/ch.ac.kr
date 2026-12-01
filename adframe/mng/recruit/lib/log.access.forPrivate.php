<?
	// 개인정보 열람관련 접속기록
	function log_Access_ForPrivate( $workValue ) {
		// [security] resolve account id (ID: SSO login, MEMBER_ID: admin login); skip logging if unknown (do not block the page)
		$__acc_id = $_SESSION['ID'] ? $_SESSION['ID'] : $_SESSION['MEMBER_ID'];
		if ( !$__acc_id ) return;
		$tb_name = "log_Access";
		$sql_sub = " acc_id = '".addslashes($__acc_id)."', acc_page = '".addslashes($_SERVER['PHP_SELF'])."', acc_date = now(), acc_ip = '".$_SERVER['REMOTE_ADDR']."', acc_work = '".addslashes($workValue)."' ";
		$sql = " insert into ".$tb_name." set ".$sql_sub;
		//echo $sql."<BR>";
		@sql_query($sql, FALSE); // ignore logging failure so the admin page keeps working
	}
	
	// 개인정보취급 페이지 
	$arr_page = array(
								// (관리자)  온라인 장학신청 
								"\/adm\/online_janghak",
								// (관리자)  교원채용
								"\/adm\/recruit", "\/adm\/recruit2", "/mng/employment", "/mng/recruit"
								);
	
	$pgidx = 0;
	foreach ( $arr_page as $k => $v ) {
		if ( preg_match("|".$v."|", $_SERVER['REQUEST_URI']) > 0 ) $pgidx++;
	}
	
	//if ( $pgidx > 0 ) log_Access_ForPrivate("show_content");

?>