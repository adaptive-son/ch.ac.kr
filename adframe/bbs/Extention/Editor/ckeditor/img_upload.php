<?php
// 업로드된 파일 처리
$uploadDirBase = '/home/dev/data/smartEditorUpload/'; // 상대 경로

$fdate = date("Ym"); // Unix timestamp 기준 폴더명

// 업로드 폴더 생성
$uploadDir = $uploadDirBase . $fdate . '/';

if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
    // mkdir()의 모드는 프로세스 umask 영향을 받아 0777 그대로 적용되지 않을 수 있어서
    // (실제로 0755로 생성되어 업로드 계정 외에는 쓰기가 안 되는 문제가 있었음) 명시적으로 재적용.
    chmod($uploadDir, 0777);
}

// [보안] 허용 확장자(이미지)와 실제 이미지 형식 매핑
$allowedImageTypes = array(
    'jpg'  => array(IMAGETYPE_JPEG),
    'jpeg' => array(IMAGETYPE_JPEG),
    'png'  => array(IMAGETYPE_PNG),
    'gif'  => array(IMAGETYPE_GIF),
    'bmp'  => array(IMAGETYPE_BMP),
    'webp' => array(defined('IMAGETYPE_WEBP') ? IMAGETYPE_WEBP : -1),
);

$returnFiles = array();

if (!empty($_FILES['imgfile']) && is_array($_FILES['imgfile']['name'])) {
    // 다중 파일 처리
    $fileCount = count($_FILES['imgfile']['name']);

    for ($i = 0; $i < $fileCount; $i++) {
        if ($_FILES['imgfile']['error'][$i] !== UPLOAD_ERR_OK) continue;

        $tmpName = $_FILES['imgfile']['tmp_name'][$i];
        $originalName = $_FILES['imgfile']['name'][$i];
        $size = $_FILES['imgfile']['size'][$i];

        // 파일명과 확장자 분리 (확장자는 소문자로 비교)
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        // [보안] 허용된 이미지 확장자만 통과
        if (!isset($allowedImageTypes[$ext])) continue;

        // [보안] 확장자만이 아니라 실제 파일 내용도 이미지인지 확인
        $imgInfo = @getimagesize($tmpName);
        if ($imgInfo === false || !in_array($imgInfo[2], $allowedImageTypes[$ext], true)) continue;

        $newName = time() . ($i + 1) . '.' . $ext;
        $fullPath = $uploadDir . $newName;

        // 응답 문자열의 구분자(| ,)와 경로 문자를 제거한 표시용 원본 이름
        $safeOriginal = str_replace(array('|', ',', '/', '\\'), '_', basename($originalName));

        // 파일 업로드
        if (move_uploaded_file($tmpName, $fullPath)) {
            $returnFiles[] = $safeOriginal . '|' . $fdate . "/" . $newName;
        }
    }
}

// 결과 출력 (ASP처럼 문자열로 반환)
echo implode(',', $returnFiles);
?>
