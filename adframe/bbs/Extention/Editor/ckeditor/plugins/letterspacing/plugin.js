/*
 * 261130 자간(letter-spacing) 드롭다운
 * - CKEditor 4.7.3 내장 글꼴(font) 플러그인의 글꼴 크기 드롭다운과 같은 방식으로 동작.
 * - 선택한 글자를 <span style="letter-spacing:값">으로 감싼다.
 * - 값 목록: config.js 의 config.letterSpacing_sizes ("값;값;..." 또는 "이름/값;...")
 * - '기본'을 고르면 선택한 곳의 자간을 걷어낸다.
 * - 한글 문구는 페이지 문자셋과 상관없이 보이도록 \u 이스케이프로 씀(자간·기본·가나다).
 */
( function() {
	var LABEL = '자간', // 자간
		DEFAULT_NAME = '기본', // 기본
		PREVIEW_TEXT = '가나다라 ', // 가나다라 (목록 미리보기용)
		DEFAULT_SIZES = '-2px;-1px;-0.5px;0.5px;1px;2px;3px',
		DEFAULT_STYLE = { element: 'span', styles: { 'letter-spacing': '#(size)' } };

	// 커서만 있을 때 이전 자간 span을 나눈 뒤, 그 안에 있던 다른 꾸밈(굵게 등)을 커서 위치에 다시 만들어 줌 - 내장 font 플러그인과 같음
	function cloneSubtreeIntoRange( range, elements, matchingElement ) {
		var current = elements.pop();
		if ( !current ) {
			return;
		}
		if ( matchingElement ) {
			return cloneSubtreeIntoRange( range, elements, current.equals( matchingElement ) ? null : matchingElement );
		}
		var clone = current.clone();
		range.insertNode( clone );
		range.moveToPosition( clone, CKEDITOR.POSITION_AFTER_START );
		cloneSubtreeIntoRange( range, elements );
	}

	// 다른 값을 고를 때 이전 자간을 먼저 걷어냄 - 내장 font 플러그인 onClick 앞부분과 같음
	function removePreviousStyle( editor, previousStyle ) {
		var range = editor.getSelection().getRanges()[ 0 ];
		if ( !range ) {
			return;
		}
		if ( !range.collapsed ) {
			editor.removeStyle( previousStyle );
			return;
		}

		var path = editor.elementPath(),
			matching = path.contains( function( el ) {
				return previousStyle.checkElementRemovable( el );
			} );
		if ( !matching ) {
			return;
		}

		var startBoundary = range.checkBoundaryOfElement( matching, CKEDITOR.START ),
			endBoundary = range.checkBoundaryOfElement( matching, CKEDITOR.END ),
			node, bookmark;

		if ( startBoundary && endBoundary ) {
			// 빈 span이면 안쪽 요소만 남기고 span 제거
			bookmark = range.createBookmark();
			while ( ( node = matching.getFirst() ) ) {
				node.insertBefore( matching );
			}
			matching.remove();
			range.moveToBookmark( bookmark );
		} else {
			if ( startBoundary ) {
				range.moveToPosition( matching, CKEDITOR.POSITION_BEFORE_START );
			} else if ( endBoundary ) {
				range.moveToPosition( matching, CKEDITOR.POSITION_AFTER_END );
			} else {
				range.splitElement( matching );
				range.moveToPosition( matching, CKEDITOR.POSITION_AFTER_END );
			}
			cloneSubtreeIntoRange( range, path.elements.slice(), matching );
		}
		editor.getSelection().selectRanges( [ range ] );
	}

	CKEDITOR.plugins.add( 'letterspacing', {
		requires: 'richcombo',
		init: function( editor ) {
			var config = editor.config,
				styleDefinition = config.letterSpacing_style || DEFAULT_STYLE,
				entries = ( config.letterSpacing_sizes || DEFAULT_SIZES ).split( ';' ),
				style = new CKEDITOR.style( styleDefinition ),
				names = [],
				styles = {},
				i, parts, name;

			for ( i = 0; i < entries.length; i++ ) {
				if ( !entries[ i ] ) {
					continue;
				}
				parts = entries[ i ].split( '/' );
				name = parts[ 0 ];
				names.push( name );
				styles[ name ] = new CKEDITOR.style( styleDefinition, { size: parts[ 1 ] || name } );
				styles[ name ]._.definition.name = name;
			}

			editor.ui.addRichCombo( 'LetterSpacing', {
				label: LABEL,
				title: LABEL,
				toolbar: 'styles,50',
				allowedContent: style,
				requiredContent: style,

				panel: {
					css: [ CKEDITOR.skin.getPath( 'editor' ) ].concat( config.contentsCss ),
					multiSelect: false,
					attributes: { 'aria-label': LABEL }
				},

				init: function() {
					this.startGroup( LABEL );
					this.add( DEFAULT_NAME, '<span>' + DEFAULT_NAME + '</span>', DEFAULT_NAME );
					for ( var j = 0; j < names.length; j++ ) {
						this.add( names[ j ], styles[ names[ j ] ].buildPreview( PREVIEW_TEXT + names[ j ] ), names[ j ] );
					}
				},

				onClick: function( value ) {
					editor.focus();
					editor.fire( 'saveSnapshot' );

					var previousValue = this.getValue(),
						previousStyle = styles[ previousValue ],
						range, n;

					if ( value === DEFAULT_NAME ) {
						// 기본: 글자를 골랐으면 목록에 있는 자간을 모두 걷어내고, 커서만 있으면 지금 자간만 끔
						range = editor.getSelection().getRanges()[ 0 ];
						if ( range && !range.collapsed ) {
							for ( n in styles ) {
								editor.removeStyle( styles[ n ] );
							}
						} else if ( previousStyle ) {
							editor.removeStyle( previousStyle );
						}
					} else if ( styles[ value ] ) {
						if ( previousStyle && value != previousValue ) {
							removePreviousStyle( editor, previousStyle );
						}
						editor[ previousValue == value ? 'removeStyle' : 'applyStyle' ]( styles[ value ] );
					}

					editor.fire( 'saveSnapshot' );
				},

				onRender: function() {
					editor.on( 'selectionChange', function( ev ) {
						var currentValue = this.getValue(),
							elements = ev.data.path.elements,
							k, element, v;

						for ( k = 0; k < elements.length; k++ ) {
							element = elements[ k ];
							for ( v in styles ) {
								if ( styles[ v ].checkElementMatch( element, true, editor ) ) {
									if ( v != currentValue ) {
										this.setValue( v );
									}
									return;
								}
							}
						}
						// 자간이 없는 곳이면 '자간' 이름표만 보임
						this.setValue( '' );
					}, this );
				},

				refresh: function() {
					if ( !editor.activeFilter.check( style ) ) {
						this.setState( CKEDITOR.TRISTATE_DISABLED );
					}
				}
			} );
		}
	} );
} )();
