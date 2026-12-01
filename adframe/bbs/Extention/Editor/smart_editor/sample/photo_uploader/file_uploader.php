<?php
// default redirection
$url = 'callback.html?callback_func='.urlencode((string)$_REQUEST["callback_func"]);
$bSuccessUpload = isset($_FILES['Filedata']['tmp_name']) && is_uploaded_file($_FILES['Filedata']['tmp_name']);

// [보안] 허용 확장자 -> 실제 이미지 형식 매핑
$allowImageTypes = array(
	'jpg'  => array(IMAGETYPE_JPEG),
	'jpeg' => array(IMAGETYPE_JPEG),
	'png'  => array(IMAGETYPE_PNG),
	'bmp'  => array(IMAGETYPE_BMP),
	'gif'  => array(IMAGETYPE_GIF),
);

// SUCCESSFUL
if($bSuccessUpload) {
	$tmp_name = $_FILES['Filedata']['tmp_name'];
	$name = basename((string)$_FILES['Filedata']['name']);

	$filename_ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

	// [보안] 확장자 허용 목록 + 실제 이미지 내용 확인 + 이중 확장자(예: a.php.jpg) 차단
	$imgInfo = isset($allowImageTypes[$filename_ext]) ? @getimagesize($tmp_name) : false;
	$validImage = ($imgInfo !== false && in_array($imgInfo[2], $allowImageTypes[$filename_ext], true));
	$hasScriptExt = (bool)preg_match('/\.(php[0-9]?|phtml|pht|phar|inc|jsp|asp|aspx|cgi|pl|sh|htaccess)(\.|$)/i', $name);

	if(!$validImage || $hasScriptExt) {
		$url .= '&errstr='.urlencode($name);
	} else {
		$uploadDir = $_SERVER['DOCUMENT_ROOT']."/data/smartEditorUpload/";
		if(!is_dir($uploadDir)){
			mkdir($uploadDir, 0777);
		}

		// [보안] 저장 파일명은 서버가 생성 (원본 이름 사용 금지)
		$saveName = 'img_'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$filename_ext;
		$newPath = $uploadDir.$saveName;

		if(@move_uploaded_file($tmp_name, $newPath)){
			if(function_exists('img_limit_resiz')) img_limit_resiz($newPath,960);

			$url .= "&bNewLine=true";
			$url .= "&sFileName=".urlencode(urlencode($name));
			$url .= "&sFileURL=http://".$_SERVER['SERVER_NAME']."/data/smartEditorUpload/".urlencode(urlencode($saveName));
		} else {
			$url .= '&errstr=error';
		}
	}
}
// FAILED
else {
	$url .= '&errstr=error';
}

header('Location: '. $url);
?>
