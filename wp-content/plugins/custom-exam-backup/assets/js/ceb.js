jQuery(document).ready(function ($) {

    function setModalLoading(isLoading) {

        const modal = $('#ceb-modal');

        if (isLoading) {
            modal.addClass('is-loading');
            modal.find('input, button').prop('disabled', true);
        } else {
            modal.removeClass('is-loading');
            modal.find('input, button').prop('disabled', false);
        }
    }
    let persistedCategories = { top: [], middle: [], bottom: [] };

    /* ==================================================
     * CATEGORY RENDERING
     * ================================================== */
    function renderCategories(categories) {

        $('.ceb-category-list').empty();

        Object.entries(categories.top || {}).forEach(([name, count]) => {
            $('[data-category-level="top"]').append(categoryCheckbox('top', name, count));
        });

        Object.entries(categories.middle || {}).forEach(([name, count]) => {
            $('[data-category-level="middle"]').append(categoryCheckbox('middle', name, count));
        });

        Object.entries(categories.bottom || {}).forEach(([name, count]) => {
            $('[data-category-level="bottom"]').append(categoryCheckbox('bottom', name, count));
        });
    }

    function categoryCheckbox(level, name, count) {

        const disabled = count === 0 ? 'disabled' : '';

        return `
            <label class="ceb-checkbox ${disabled ? 'is-disabled' : ''}">
                <input type="checkbox"
                       class="ceb-category-checkbox"
                       data-level="${level}"
                       value="${name}"
                       ${disabled}>
                ${name}
                <span class="count">(${count})</span>
            </label>
        `;
    }

    /* ==================================================
     * POOL COUNTERS
     * ================================================== */
    function setPoolCount(type, value) {

        const $count = $('[data-pool-count="' + type + '"]');
        const $checkbox = $count.closest('label').find('input[type="checkbox"]');

        $count
            .removeClass('is-loading')
            .text(value);

        if (value === 0) {
            $checkbox.prop('checked', false);
            $checkbox.prop('disabled', true);
            $count.closest('label').addClass('is-disabled');
        } else {
            $checkbox.prop('disabled', false);
            $count.closest('label').removeClass('is-disabled');
        }
    }


    /* ==================================================
     * MODAL OPEN / CLOSE
     * ================================================== */
    const modal = $('#ceb-modal');

    // Open from any CEB trigger button OR an anchor with href="#popup" or href="#popup-ceb"
    $(document).on('click', '.ceb-open-trigger, a[href="#popup"], a[href="#popup-ceb"]', function (e) {
        e.preventDefault();
        persistedCategories = { top: [], middle: [], bottom: [] };
        modal.removeClass('is-hidden');
        loadInitialData();
        loadQuestionList();
    });

    $('.ceb-close, .ceb-modal-overlay').on('click', function () {
        modal.addClass('is-hidden');
    });

    /* ==================================================
     * INITIAL LOAD (NO FILTERS)
     * ================================================== */
    function loadInitialData() {

        $('[data-pool-count]').addClass('is-loading').text('—');

        $.post(cebData.ajaxurl, {
            action: 'ceb_filter_questions',
            nonce: cebData.nonce
        })
        .done(handleAjaxResponse)
        .fail(function () {
            // Unlock modal if something goes wrong
            setModalLoading(false);
        });

    }

    function escapeHtml(value) {
        return $('<div>').text(value || '').html();
    }

    function canCloneQuestions() {
        return typeof cebData !== 'undefined' && parseInt(cebData.canClone, 10) === 1;
    }

    function renderQuestionList(questions) {
        const $list = $('[data-ceb-question-list]');
        $list.empty();

        if (!Array.isArray(questions) || questions.length === 0) {
            $list.append('<p class="ceb-question-list-empty">No questions found.</p>');
            return;
        }

        questions.forEach(function (q) {
            const normalizedTitle = (q.title || ('Question #' + q.id)).trim().toLowerCase();
            if (seenTitles.has(normalizedTitle)) {
                return; // hide duplicate title in UI list
            }
            seenTitles.add(normalizedTitle);
        
            const cloneButton = canCloneQuestions()
                ? `<button type="button" class="ceb-clone-question" data-question-id="${q.id}">Clone Question</button>`
                : '';
        
            const row = `
                <div class="ceb-question-row" data-question-id="${q.id}">
                    <div class="ceb-question-main">
                        <strong>${escapeHtml(q.title || ('Question #' + q.id))}</strong>
                    </div>
                    ${cloneButton}
                </div>
            `;
            $list.append(row);
        });



    }

    function loadQuestionList() {
        const $list = $('[data-ceb-question-list]');
        $list.html('<p class="ceb-question-list-empty">Loading questions...</p>');

        $.post(cebData.ajaxurl, {
            action: 'ceb_get_questions',
            nonce: cebData.nonce
        })
        .done(function (response) {
            if (!response || !response.success) {
                $list.html('<p class="ceb-question-list-empty">Unable to load questions.</p>');
                return;
            }
            renderQuestionList(response.data);
        })
        .fail(function () {
            $list.html('<p class="ceb-question-list-empty">Unable to load questions.</p>');
        });
    }

    /* ==================================================
     * LIVE FILTER REFRESH (POOL + CATEGORIES)
     * ================================================== */
    function refreshFilteredCategories() {

        persistedCategories = getSelectedFilters().categories;
            // 🔄 Show loader while filtering
        $('[data-pool-count]')
            .addClass('is-loading')
            .text('—');

        $('.ceb-category-list')
            .addClass('is-loading');

        const filters = getSelectedFilters();

        $.post(cebData.ajaxurl, {
            action: 'ceb_filter_questions',
            nonce: cebData.nonce,
            pool: filters.pool,
            top: filters.categories.top,
            middle: filters.categories.middle,
            bottom: filters.categories.bottom
        })
        .done(handleAjaxResponse)
        .fail(function () {
            // Unlock modal if something goes wrong
            setModalLoading(false);
        });

    }

    /* ==================================================
     * AJAX RESPONSE HANDLER (SINGLE SOURCE)
     * ================================================== */
    function handleAjaxResponse(response) {

        if (!response || !response.success) return;

        const stats      = response.data.stats;
        const categories = response.data.categories;

        renderCategories(categories);

        // ✅ Restore previously selected categories (if still valid)
        $('.ceb-category-checkbox').each(function () {
            const level = $(this).data('level');
            const value = $(this).val();

            if (
                persistedCategories[level] &&
                persistedCategories[level].includes(value) &&
                !$(this).is(':disabled')
            ) {
                $(this).prop('checked', true);
            }
        });

        setPoolCount('unused', stats.unused);
        setPoolCount('incorrect', stats.incorrect);
        setPoolCount('correct', stats.correct);
        setPoolCount('flagged', stats.flagged);
        setPoolCount('all', stats.all);

        const total = response.data.count; // ✅ FILTERED count
        const input = $('.ceb-question-count');

        // 🔒 Cap at 100 maximum
        const maxAllowed = Math.min(total, 100);
        const defaultCount = maxAllowed;

        input.val(defaultCount).attr('max', maxAllowed);
        updateTime(defaultCount);

        // Update helper text to show the cap
        if (total > 100) {
            $('.ceb-helper .ceb-max-notice').remove(); // Remove old notice if exists
            $('.ceb-helper').append(' <span class="ceb-max-notice" style="color:#dc2626;">(Max: 100)</span>');
        } else {
            $('.ceb-helper .ceb-max-notice').remove();
        }

        $('.ceb-start').prop('disabled', total === 0);

        // ✅ Remove loader after data loads
        $('[data-pool-count]').removeClass('is-loading');
        $('.ceb-category-list').removeClass('is-loading');

    }

    /* ==================================================
     * FILTER COLLECTION
     * ================================================== */
    function getSelectedFilters() {

        const pool = [];
        $('.ceb-pool-filters input:checked').each(function () {
            const val = $(this).val();
            if (val !== 'all') {
                pool.push(val);
            }
        });

        const categories = { top: [], middle: [], bottom: [] };

        $('.ceb-category-checkbox:checked').each(function () {
            categories[$(this).data('level')].push($(this).val());
        });

        // Exam type options
        const reviewMode  = $('.ceb-toggle[data-type="tutor"]').is(':checked');
        const timed       = $('.ceb-toggle[data-type="timed"]').is(':checked');
        const timeLimit   = parseInt($('.ceb-time-limit').val(), 10) || 60;

        return { pool, categories, reviewMode, timed, timeLimit };
    }

    /* ==================================================
     * LIVE FILTER LISTENERS
     * ================================================== */
    $(document).on(
        'change',
        '.ceb-category-checkbox, .ceb-pool-filters input',
        refreshFilteredCategories
    );

    /* ==================================================
    * TIMED TOGGLE → SHOW/HIDE TIME INPUT
    * ================================================== */
    $(document).on('change', '.ceb-toggle[data-type="timed"]', function () {
        if ($(this).is(':checked')) {
            $('.ceb-time-input-wrap').css('display', 'flex');
            
            // Show timer message, hide estimate message
            $('.ceb-estimate-message').hide();
            $('.ceb-timer-message').show();
            
            // Update timer value display
            var timerValue = parseInt($('.ceb-time-limit').val(), 10) || 60;
            $('.ceb-timer-value').text(timerValue);
        } else {
            $('.ceb-time-input-wrap').css('display', 'none');
            
            // Show estimate message, hide timer message
            $('.ceb-estimate-message').show();
            $('.ceb-timer-message').hide();
        }
    });

    $(document).on('input', '.ceb-time-limit', function () {
        var timerValue = parseInt($(this).val(), 10) || 60;
        $('.ceb-timer-value').text(timerValue);
    });
    /* ==================================================
     * QUESTION COUNT → TIME ESTIMATE
     * ================================================== */
    $(document).on('input', '.ceb-question-count', function () {
        const $input = $(this);
        let value = parseInt($input.val(), 10);
        const max = parseInt($input.attr('max'), 10) || 100;
        
        // Validate: must not exceed 100 or the available total
        if (value > 100) {
            $input.addClass('ceb-input-error');
            
            // Show error message
            if (!$('.ceb-error-message').length) {
                $input.after('<p class="ceb-error-message" style="color:#dc2626; font-size:13px; margin-top:4px;">Maximum 100 questions allowed per test</p>');
            }
            
            // Disable the Create button
            $('.ceb-start').prop('disabled', true);
        } else if (value > max) {
            $input.addClass('ceb-input-error');
            
            // Show error message
            if (!$('.ceb-error-message').length) {
                $input.after('<p class="ceb-error-message" style="color:#dc2626; font-size:13px; margin-top:4px;">Only ' + max + ' questions available with current filters</p>');
            }
            
            // Disable the Create button
            $('.ceb-start').prop('disabled', true);
        } else if (value < 1) {
            $input.addClass('ceb-input-error');
            $('.ceb-error-message').remove();
            $('.ceb-start').prop('disabled', true);
        } else {
            // Valid value - remove error state
            $input.removeClass('ceb-input-error');
            $('.ceb-error-message').remove();
            $('.ceb-start').prop('disabled', false);
        }
        
        updateTime(value);
    });

    function updateTime(count) {
        $('.ceb-time-estimate').text(Math.ceil(count * 1.5));
    }

    $(document).on('click', '.ceb-clone-question', function () {
        const $btn = $(this);
        const questionId = parseInt($btn.data('question-id'), 10);

        if (!questionId || $btn.prop('disabled')) {
            return;
   
        }

        if (!canCloneQuestions()) {
            return;
        }

        $btn.prop('disabled', true).text('Cloning...');

        $.post(cebData.ajaxurl, {
            action: 'ceb_clone_question',
            nonce: cebData.nonce,
            question_id: questionId
        })
        .done(function (response) {
            if (!response || !response.success || !response.data) {
                alert('Unable to clone question.');
                $btn.prop('disabled', false).text('Clone Question');
                return;
            }

            const cloned = response.data;



            const cloneButton = canCloneQuestions()
    ? `<button type="button" class="ceb-clone-question" data-question-id="${cloned.id}">Clone Question</button>`
    : '';

const row = `
    <div class="ceb-question-row" data-question-id="${cloned.id}">
        <div class="ceb-question-main">
            <strong>${escapeHtml(cloned.title || ('Question #' + cloned.id))}</strong>
        </div>
        ${cloneButton}
    </div>
`;
            $('[data-ceb-question-list]').prepend(row);

            $btn.text('Cloned').addClass('is-cloned');
            setTimeout(function () {
                $btn.prop('disabled', false).removeClass('is-cloned').text('Clone Question');
            }, 1200);
        })
        .fail(function () {
            alert('Unable to clone question.');
            $btn.prop('disabled', false).text('Clone Question');
        });
    });

    /* ==================================================
     * CREATE EXAM (TEST MODE)
     * ================================================== */
    $(document).on('click', '.ceb-start', function () {
        // 🔒 Lock modal + show loader
        $('.ceb-start').prop('disabled', true).html(
            '<span class="ceb-spinner" style="width:16px;height:16px;border-width:2px;display:inline-block;vertical-align:middle;margin-right:8px;border-color:#fff;border-top-color:transparent;"></span>Generating your exam…'
        );
        // Show loader overlaying the button
        $('.ceb-footer')[0].scrollIntoView({ behavior: 'smooth', block: 'center' });

        const filters = getSelectedFilters();
        const total   = parseInt($('.ceb-question-count').val(), 10);

        if (!total || total <= 0) return;

        $.post(cebData.ajaxurl, {
            action: 'ceb_filter_questions',
            nonce: cebData.nonce,
            pool: filters.pool,
            top: filters.categories.top,
            middle: filters.categories.middle,
            bottom: filters.categories.bottom,
            total: total,
            review_mode: filters.reviewMode ? 1 : 0,
            timed:       filters.timed ? 1 : 0,
            time_limit:  filters.timeLimit
        })
        .done(function (response) {
            if (!response || !response.success) {
                $('.ceb-inline-loader').remove();
                $('.ceb-start').prop('disabled', false).html('Create Your Exam');
                return;
            }

            // Quiz created → redirect
            if (response.data && response.data.redirect) {
                window.location.href = response.data.redirect;
            }
        })
        .fail(function () {
            $('.ceb-inline-loader').remove();
            $('.ceb-start').prop('disabled', false).html('Create Your Exam');
        });


    });

});


/* ==================================================
 * ACCESS CONTROL (UNCHANGED)
 * ================================================== */
jQuery(document).ready(function ($) {

    if (typeof cebData === 'undefined') return;

    if (!parseInt(cebData.hasAccess)) {

        $('.ceb-cta-box, .custom-exam-cta, .create-custom-exam-section').hide();
        $('.ceb-open-trigger').hide();
        $('a:contains("Custom Exam Builder")').closest('li').hide();
        $('span.elementor-icon-list-text:contains("Custom Exam Builder")').closest('li').hide();
    }
});


document.addEventListener("DOMContentLoaded", function () {

    const links = document.querySelectorAll(
        'a.ld-lesson-item-preview-heading[href*="/lessons/generated-exams"]'
    );

    links.forEach(function(link) {
        link.removeAttribute("href");  // Completely disables link
        link.style.cursor = "default"; // Optional
    });

});