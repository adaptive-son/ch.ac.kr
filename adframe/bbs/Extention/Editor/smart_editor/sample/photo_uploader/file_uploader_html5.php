<?php

	$sFileInfo = '';
	$headers = array();

	foreach($_SERVER as $k => $v) {
		if(substr($k, 0, 9) == "HTTP_FILE") {
			$k = substr(strtolower($k), 5);
			$headers[$k] = $v;
		}
	}

	// [보안] 허용 확장자 -> 실제 이미지 형식 매핑
	$allowImageTypes = array(
		'jpg'  => array(IMAGETYPE_JPEG),
		'jpeg' => array(IMAGETYPE_JPEG),
		'png'  => array(IMAGETYPE_PNG),
		'bmp'  => array(IMAGETYPE_BMP),
		'gif'  => array(IMAGETYPE_GIF),
	);

	$origName = basename(rawurldecode((string)$headers['file_name']));
	$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
	$content = file_get_contents("php://input");

	// [보안] 확장자 허용 목록 + 실제 이미지 내용 확인 + 이중 확장자 차단
	$imgInfo = (isset($allowImageTypes[$ext]) && $content !== false && $content !== '') ? @getimagesizefromstring($content) : false;
	$validImage = ($imgInfo !== false && in_array($imgInfo[2], $allowImageTypes[$ext], true));
	$hasScriptExt = (bool)preg_match('/\.(php[0-9]?|phtml|pht|phar|inc|jsp|asp|aspx|cgi|pl|sh|htaccess)(\.|$)/i', $origName);

	if(!$validImage || $hasScriptExt) {
		echo "NOTALLOW_".htmlspecialchars($origName, ENT_QUOTES, 'UTF-8');
		exit;
	}

	$uploadDir = "/home/dev/data/smartEditorUpload/";
	if(!is_dir($uploadDir)){
		mkdir($uploadDir, 0777);
	}

	// [보안] 저장 파일명은 서버가 생성 (확장자는 검증된 이미지 확장자만 사용)
	$saveName = 'img_'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$ext;
	$newPath = $uploadDir.$saveName;

	if(file_put_contents($newPath, $content)) {
		$sFileInfo .= "&bNewLine=true";
		$sFileInfo .= "&sFileName=".$saveName;
		$sFileInfo .= "&sFileURL=/data/smartEditorUpload/".$saveName;
	}

	echo $sFileInfo;

?>
