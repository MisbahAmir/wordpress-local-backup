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

jQuery(document).ready(function ($) {
    'use strict';

    $('#license-key-toggle').on('click', function () {
        var passwordInput = $('#bbb_pro_license_key')
        var passwordInputType = passwordInput.attr('type')
        var newPasswordInputType =
            passwordInputType === 'password' ? 'text' : 'password'
        passwordInput.attr('type', newPasswordInputType)
    })
});

function copyToClipboard(elem) {
    var val = elem.getAttribute('data-value');
    if (val === null) {
        return;
    }
    bbbProCopyText(val).then(function () {
        var $w = jQuery(elem);
        if ($w.find('.shortcode-tooltip').length) {
            $w.find('.shortcode-tooltip').html(bbbProTranslate('Copied:', 'bigbluebuttonpro'));
        }
        if ($w.find('.invite-tooltip').length) {
            $w.find('.invite-tooltip').html(bbbProTranslate('Copied:', 'bigbluebuttonpro'));
        }
    });
}

function copyClipboardExit(elem) {
    var $w = jQuery(elem);
    if ($w.find('.shortcode-tooltip').length) {
        $w.find('.shortcode-tooltip').html(bbbProTranslate('Copy Shortcode', 'bigbluebuttonpro'));
    }
    if ($w.find('.invite-tooltip').length) {
        $w.find('.invite-tooltip').html(bbbProTranslate('Copy Invite URL', 'bigbluebuttonpro'));
    }
}
