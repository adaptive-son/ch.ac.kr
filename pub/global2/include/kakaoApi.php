<style>
@supports (aspect-ratio: 1 / 1) {
	#daumRoughmapContainer1788760111843 .wrap_map { height: auto !important; aspect-ratio: 1090 / 545; }
}
#daumRoughmapContainer1788760111843 .cont { display: none; }	
</style>

<!-- * 카카오맵 - 지도퍼가기 -->
<!-- 1. 지도 노드 -->
<div id="daumRoughmapContainer1788760111843" class="root_daum_roughmap root_daum_roughmap_landing"></div>

<!--
	2. 설치 스크립트
	* 지도 퍼가기 서비스를 2개 이상 넣을 경우, 설치 스크립트는 하나만 삽입합니다.
-->
<script charset="UTF-8" class="daum_roughmap_loader_script" src="https://t1.kakaocdn.net/kakaomapweb/roughmap/loader/prod/roughmapLoader.js"></script>

<!-- 3. 실행 스크립트 -->
<script charset="UTF-8">
	new daum.roughmap.Lander({
		"timestamp" : "1788760111843",
		"key" : "2vqjv8nrgo4b",
//		"mapWidth" : "640",
		"mapHeight" : "545"
	}).render();
</script>