/**
 * Essay prefill: fill essay textareas with last submission when quiz loads.
 *
 * @global ldEssayPrefill
 */
( function () {
	'use strict';

	if ( typeof ldEssayPrefill === 'undefined' ) {
		return;
	}

	var restUrl           = ldEssayPrefill.restUrl || '';
	var ajaxUrl           = ldEssayPrefill.ajaxUrl || '';
	var nonce             = ldEssayPrefill.nonce || '';
	var ajaxAction        = ldEssayPrefill.ajaxAction || 'ld_essay_prefill_get_answer';
	var proQuizId         = ldEssayPrefill.proQuizId || 0;
	var prefillByQuestion = ldEssayPrefill.prefillByQuestion || {};

	function getAnswerFromPrefill( proQuizIdNum, proQuestionId ) {
		if ( ! proQuizIdNum || ! prefillByQuestion[ proQuestionId ] ) {
			return null;
		}
		if ( Number( proQuizIdNum ) !== Number( proQuizId ) ) {
			return null;
		}
		return prefillByQuestion[ proQuestionId ];
	}

	function getAnswerViaFetch( proQuizIdNum, proQuestionId, callback ) {
		var url = restUrl + '?quiz_id=' + encodeURIComponent( proQuizIdNum ) + '&question_id=' + encodeURIComponent( proQuestionId );
		fetch( url, {
			method: 'GET',
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': nonce,
				'Accept': 'application/json'
			}
		} )
			.then( function ( r ) {
				if ( r.ok ) return r.json();
				var ajaxQuery = ajaxUrl + '?action=' + encodeURIComponent( ajaxAction ) + '&quiz_id=' + encodeURIComponent( proQuizIdNum ) + '&question_id=' + encodeURIComponent( proQuestionId );
				return fetch( ajaxQuery, { credentials: 'same-origin' } ).then( function ( r2 ) { return r2.json(); } );
			} )
			.then( function ( data ) {
				if ( data && typeof data.answer === 'string' ) {
					callback( data.answer );
				} else {
					callback( '' );
				}
			} )
			.catch( function () {
				var ajaxQuery = ajaxUrl + '?action=' + encodeURIComponent( ajaxAction ) + '&quiz_id=' + encodeURIComponent( proQuizIdNum ) + '&question_id=' + encodeURIComponent( proQuestionId );
				fetch( ajaxQuery, { credentials: 'same-origin' } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( data ) {
						callback( ( data && typeof data.answer === 'string' ) ? data.answer : '' );
					} )
					.catch( function () { callback( '' ); } );
			} );
	}

	function collectTextareas( root ) {
		root = root || document;
		var list = root.querySelectorAll ? root.querySelectorAll( 'textarea.wpProQuiz_questionEssay' ) : [];
		var out = [];
		for ( var i = 0; i < list.length; i++ ) {
			out.push( list[ i ] );
		}
		var iframes = root.querySelectorAll ? root.querySelectorAll( 'iframe' ) : [];
		for ( var j = 0; j < iframes.length; j++ ) {
			try {
				var doc = iframes[ j ].contentDocument;
				if ( doc && doc.querySelectorAll ) {
					var inner = doc.querySelectorAll( 'textarea.wpProQuiz_questionEssay' );
					for ( var k = 0; k < inner.length; k++ ) {
						out.push( inner[ k ] );
					}
				}
			} catch ( e ) {}
		}
		return out;
	}

	function fillEssayTextareas() {
		var textareas = collectTextareas();
		textareas.forEach( function ( textarea ) {
			var id = textarea.getAttribute( 'id' );
			if ( ! id ) return;
			var match = id.match( /wpProQuiz_questionEssay_question_(\d+)_(\d+)/ );
			if ( ! match ) return;
			var proQuizIdNum    = match[1];
			var proQuestionId   = match[2];
			if ( textarea.dataset.ldEssayPrefilled === '1' ) return;

			var inlineAnswer = getAnswerFromPrefill( proQuizIdNum, proQuestionId );
			if ( inlineAnswer !== null ) {
				textarea.value = inlineAnswer;
				textarea.dataset.ldEssayPrefilled = '1';
				return;
			}

			getAnswerViaFetch( proQuizIdNum, proQuestionId, function ( answer ) {
				if ( answer ) {
					textarea.value = answer;
					textarea.dataset.ldEssayPrefilled = '1';
				}
			} );
		} );
	}

	function runWhenReady() {
		fillEssayTextareas();
		setTimeout( fillEssayTextareas, 150 );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', runWhenReady );
	} else {
		runWhenReady();
	}

	var observer = new MutationObserver( function () {
		setTimeout( fillEssayTextareas, 100 );
	} );
	if ( document.body ) {
		observer.observe( document.body, { childList: true, subtree: true } );
	}
})();
