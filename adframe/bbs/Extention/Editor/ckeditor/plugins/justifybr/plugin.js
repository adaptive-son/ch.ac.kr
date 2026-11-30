/*
 * 261130 문단 정렬 버튼 꺼짐 보완
 * - CKEditor 4.7.3 내장 정렬(justify)은 엔터가 <br>(config.enterMode = ENTER_BR)일 때
 *   커서나 선택 시작점이 글꼴·크기·글자색·굵게·자간 같은 꾸밈 글자(span·strong 등) 안에 있으면
 *   정렬 버튼 4개를 꺼 버린다(내장 refresh: 블록 없음 + 경로에 인라인 요소 있음 → 비활성).
 * - 그 경우에만 버튼을 다시 켠다. 정렬 동작(exec)은 내장 기능 그대로 - 해당 줄을 <div style="text-align:...">로 감쌈.
 * - 소스 모드·읽기 전용·필터가 div{text-align}을 막는 경우는 원래대로 꺼진 채로 둔다.
 */
( function() {
	var COMMANDS = [ 'justifyleft', 'justifycenter', 'justifyright', 'justifyblock' ];

	function wrapRefresh( command ) {
		if ( !command || !command.refresh ) {
			return;
		}
		var originalRefresh = command.refresh;

		command.refresh = function( editor, path ) {
			var result = originalRefresh.apply( this, arguments );

			if ( this.state == CKEDITOR.TRISTATE_DISABLED &&
				editor.mode == 'wysiwyg' &&
				!editor.readOnly &&
				path && !path.block &&
				path.blockLimit && path.blockLimit.equals( editor.editable() ) &&
				editor.activeFilter.check( 'div{text-align}' ) ) {
				this.setState( CKEDITOR.TRISTATE_OFF );
			}
			return result;
		};
	}

	CKEDITOR.plugins.add( 'justifybr', {
		requires: 'justify',
		init: function( editor ) {
			if ( editor.config.enterMode != CKEDITOR.ENTER_BR ) {
				return;
			}
			for ( var i = 0; i < COMMANDS.length; i++ ) {
				wrapRefresh( editor.getCommand( COMMANDS[ i ] ) );
			}
		}
	} );
} )();
