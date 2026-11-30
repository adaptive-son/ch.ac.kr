CKEDITOR.editorConfig = function( config ) {

	config.toolbar = [
		{ name: 'document', items: [ 'Source' ] },
		{ name: 'clipboard', items: [ 'Undo', 'Redo' ] },
		{ name: 'basicstyles', items: [ 'Bold', 'Italic', 'Underline', 'Strike'] },
		{ name: 'paragraph', items: [ 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock' ] }, // 261130 문단 정렬
		{ name: 'links', items: [ 'Link', 'Unlink'] },
		{ name: 'insert', items: [ 'Table' ] },
		{ name: 'styles', items: [ 'Font', 'FontSize', 'LetterSpacing' ] }, // 261130 자간 추가
		{ name: 'colors', items: [ 'TextColor', 'BGColor' ] },
		{ items: [ 'Ajaximage'] },
		{ name: 'tools', items: [ 'Maximize'] },
	];

	config.extraPlugins = 'ajaximage,letterspacing,justifybr'; // 261130 letterspacing = 자간, justifybr = 꾸밈 글자 안에서 정렬 버튼 꺼짐 보완(둘 다 plugins/ 아래)
	config.extraAllowedContent = 'img[src,alt]'; // setData()에 img 허용
	config.font_defaultLabel = '맑은 고딕'; // 기본 폰트 지정
	config.font_names =  '맑은 고딕; 돋움; 바탕; 돋음; 궁서;'; // 폰트 목록
	config.fontSize_defaultLabel = '12px'; // 기본 폰트 크기 지정
	config.fontSize_sizes = '12/12px;14/14px;16/16px;'; // 폰트 크기
	config.letterSpacing_sizes = '-2px;-1px;-0.5px;0.5px;1px;2px;3px'; // 261130 자간 목록
	config.language = "ko"; // 언어타입
	config.resize_enabled = true; // 에디터 크기 조절 사용여부
	config.enterMode = CKEDITOR.ENTER_BR; // 엔터시 <br> 
	config.shiftEnterMode = CKEDITOR.ENTER_P; // 쉬프트+엔터시 <p>
	config.toolbarCanCollapse = false; // 툴바 클릭시 접히는 여부
	config.menu_subMenuDelay = 0; // 메뉴 클릭 할 때 딜레이 값
	config.autoParagraph = false;
	config.protectedSource.push(/<\?[\s\S]*?\?>?/g);
	config.height = 400;
	//config.startupFocus = true; // 글쓰기 시작시 포커스 사용여부
};