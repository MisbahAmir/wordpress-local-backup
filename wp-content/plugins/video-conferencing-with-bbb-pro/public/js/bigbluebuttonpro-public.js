var bbbProTranslate =
    window.wp && wp.i18n && typeof wp.i18n.__ === 'function'
        ? wp.i18n.__
        : function (text) {
              return text;
          };

/**
 * Copy text; Clipboard API when available, else execCommand fallback (HTTP / older browsers).
 */
function bbbProCopyText(text) {
    text = text == null ? '' : String(text);
    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
        try {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.left = '-9999px';
            ta.style.top = '0';
            document.body.appendChild(ta);
            ta.select();
            var ok = document.execCommand('copy');
            document.body.removeChild(ta);
            if (ok) {
                resolve();
            } else {
                reject(new Error('copy failed'));
            }
        } catch (e) {
            reject(e);
        }
    });
}
;(function ($) {
    window.addEventListener('load', function () {
        if (typeof bbb_pro_not_scroll_to_view === 'undefined') {
            const bbb_iframe = document.getElementsByClassName('bbb-iframe')
            if (
                typeof bbb_iframe[0] != 'undefined' &&
                bbb_iframe[0].length !== 0
            ) {
                bbb_iframe[0].scrollIntoView({
                    behavior: 'smooth',
                    block: 'end',
                })
            }
        }
    });
})(jQuery)

function copyToClipboard(elem) {
    var val = elem.getAttribute('data-value');
    bbbProCopyText(val).then(function () {
        jQuery(elem)
            .find('.invite-tooltip')
            .html(bbbProTranslate('Copied:', 'bigbluebuttonpro'));
        jQuery(elem)
            .find('.shortcode-tooltip')
            .html(bbbProTranslate('Copied:', 'bigbluebuttonpro'));
    });
}

function copyClipboardExit(elem) {
    jQuery(elem)
        .find('.invite-tooltip')
        .html(bbbProTranslate('Copy Invite URL', 'bigbluebuttonpro'));
    jQuery(elem)
        .find('.shortcode-tooltip')
        .html(bbbProTranslate('Copy Shortcode', 'bigbluebuttonpro'));
}

function copyToClipboardShortCode(elem) {
    var $el = jQuery(elem);
    var text = $el.text().trim();
    var fromParent = $el.closest('.bbb-tooltip').attr('data-value');
    if (!text && fromParent) {
        text = fromParent;
    }
    bbbProCopyText(text).then(function () {
        $el.siblings('.shortcode-tooltip').html(bbbProTranslate('Copied:', 'bigbluebuttonpro'));
    });
}

function ExitShortCode(elem) {
    jQuery(elem)
        .siblings('.shortcode-tooltip')
        .html(bbbProTranslate('Click to Copy Shortcode', 'bigbluebuttonpro'));
}



function joinBBBRoomFromPage(URL, fullscreen = 0, self) {
    var req_form = jQuery(self).parents('form')
    var username = req_form.find('input[name="bbb_meeting_username"]').val()
    var room_id = req_form.find('input[name="room_id"]').val()
    var target = fullscreen ? '_system' : '_self'

    if (!document.getElementById('joinroom' + room_id).reportValidity()) {
        return false
    }

    // Use form action (admin-post.php) to avoid permalink/rewrite 404s.
    var endpoint = req_form.attr('action') || URL
    var params = [
        'action=' + encodeURIComponent(req_form.find('input[name="action"]').val() || 'join_room'),
        'room_id=' + encodeURIComponent(room_id || ''),
        'vcbbb_join_room_meta_nonce=' + encodeURIComponent(req_form.find('input[name="vcbbb_join_room_meta_nonce"]').val() || ''),
        'current_page=' + encodeURIComponent(req_form.find('input[name="current_page"]').val() || window.location.href),
        'post_id=' + encodeURIComponent(req_form.find('input[name="post_id"]').val() || ''),
        'bbb_join_fullscreen=' + encodeURIComponent(fullscreen),
        'bbb_meeting_access_code=' + encodeURIComponent(req_form.find('input[name="bbb_meeting_access_code"]').val() || ''),
        'bbb_meeting_username=' + encodeURIComponent(username || ''),
    ]

    var finalURL = endpoint + (endpoint.indexOf('?') === -1 ? '?' : '&') + params.join('&')
    window.open(finalURL, target)
    return false
}

;(function ($) {
    $(function () {
        if (typeof vcbbb_php_vars !== 'undefined') {
            return
        }
        if (typeof bbb_pro_recording_ui === 'undefined' || !bbb_pro_recording_ui.ajax_url) {
            return
        }
        var ajaxUrl = bbb_pro_recording_ui.ajax_url
        var editLabel = bbb_pro_recording_ui.edit || 'Edit'

        $(document).on(
            'click',
            '.vcbbb_edit_recording_data, .bbb_edit_recording_data',
            function () {
                var $btn = $(this)
                var recordID = $btn.attr('data-record-id')
                var old_value = $btn.attr('data-record-value')
                if (typeof old_value === 'undefined') {
                    old_value = ''
                }
                var type = $btn.attr('data-record-type')
                var nonce = $btn.attr('data-meta-nonce')
                var form = '#bbb-recording-' + type + '-' + recordID
                var original_content = $(form).contents()

                $(form).empty()

                $('<input>', {
                    type: 'text',
                    id: 'submit-recording-' + type + '-' + recordID,
                    value: old_value,
                    class: 'bbb-recording-table-input',
                })
                    .appendTo(form)
                    .focus()

                $('#submit-recording-' + type + '-' + recordID).on(
                    'keydown',
                    function (e) {
                        var enter =
                            e.key === 'Enter' ||
                            e.which === 13 ||
                            e.keyCode === 13
                        var esc =
                            e.key === 'Escape' ||
                            e.which === 27 ||
                            e.keyCode === 27
                        if (enter) {
                            e.preventDefault()

                            if ($(this).data('vcbbbSubmitting')) {
                                return
                            }
                            $(this).data('vcbbbSubmitting', true)

                            var new_value = $(this).val()

                            var data = {
                                action: 'set_vcbbb_recording_edits',
                                post_type: 'POST',
                                meta_nonce: nonce,
                                record_id: recordID,
                                type: type,
                                value: new_value,
                            }

                            jQuery.post(
                                ajaxUrl,
                                data,
                                function (response) {
                                    if (response.success) {
                                        $(form).text(new_value)
                                        $('<i>', {
                                            class:
                                                'dashicons dashicons-edit bbb-icon vcbbb-icon vcbbb_edit_recording_data bbb_edit_recording_data',
                                            id:
                                                'edit-recording-' +
                                                type +
                                                '-' +
                                                recordID,
                                            title: editLabel,
                                            'data-record-id': recordID,
                                            'data-record-type': type,
                                            'data-record-value': new_value,
                                            'data-meta-nonce': nonce,
                                        }).appendTo(form)
                                    } else {
                                        $(form).empty().append(original_content)
                                    }
                                },
                                'json'
                            )
                        } else if (esc) {
                            e.preventDefault()
                            $(form).empty().append(original_content)
                        }
                    }
                )
            }
        )
    })
})(jQuery)
