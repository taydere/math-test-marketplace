/**
 * Math Test Marketplace – Admin JavaScript
 *
 * Handles:
 * - Generator form combination counter
 * - Select All / Deselect All for subjects
 * - Import form feedback
 */

/* global mtmAdmin, jQuery */

(function ($) {
    'use strict';

    // ── Generator Combination Counter ─────────────────────────────────────────

    /**
     * Calculate and display the number of test combinations based on current
     * form selections.
     */
    function updateCombinationCount() {
        var $form     = $('#mtm-generator-form');
        if (!$form.length) return;

        var subjects      = $form.find('input[name="mtm_subjects[]"]:checked').length;
        var difficulties  = $form.find('input[name="mtm_difficulties[]"]:checked').length;
        var unitFrom      = parseInt($('#mtm_unit_from').val(), 10) || 1;
        var unitTo        = parseInt($('#mtm_unit_to').val(), 10)   || 1;

        // Clamp unit range.
        if (unitTo < unitFrom) unitTo = unitFrom;

        var units = unitTo - unitFrom + 1;
        var count = subjects * units * difficulties;

        var $counter = $('#mtm-combination-count');
        if ($counter.length) {
            $counter.text(count);

            // Colour hint based on count.
            $counter.css('background', count > 100 ? '#fce8e8' : count > 50 ? '#fef9e7' : '#dce8f5');
        }
    }

    // Bind to all combination input changes.
    $(document).on('change input', '.mtm-combination-input', updateCombinationCount);

    // Select / deselect all subjects.
    $(document).on('click', '#mtm-select-all-subjects', function (e) {
        e.preventDefault();
        $('input[name="mtm_subjects[]"]').prop('checked', true).trigger('change');
    });

    $(document).on('click', '#mtm-deselect-all-subjects', function (e) {
        e.preventDefault();
        $('input[name="mtm_subjects[]"]').prop('checked', false).trigger('change');
    });

    // Initial count calculation on page load.
    updateCombinationCount();

    // ── Import Form Feedback ───────────────────────────────────────────────────

    $('#mtm-import-form').on('submit', function () {
        var $btn = $('#mtm-import-submit');
        $btn.prop('disabled', true).text('Importing…');
    });

    // ── Generator Form Submit Confirmation ────────────────────────────────────

    $('#mtm-generator-form').on('submit', function () {
        var count = parseInt($('#mtm-combination-count').text(), 10) || 0;
        if (count > 50) {
            var msg = 'This will create up to ' + count + ' posts. Are you sure?';
            if (!window.confirm(msg)) {
                return false;
            }
        }
        $('#mtm-generate-submit').prop('disabled', true).text('Generating…');
    });

    // ── SEO Character Counters on Meta Box ────────────────────────────────────

    function initCharCounter($field, max, $counter) {
        if (!$field.length || !$counter.length) return;

        function update() {
            var len = $field.val().length;
            $counter.text(len + ' / ' + max + ' characters');
            $counter.css('color', len > max ? '#c0392b' : '#646970');
        }

        $field.on('input keyup', update);
        update();
    }

    initCharCounter(
        $('#mtm_seo_title'),
        60,
        $('#mtm_seo_title').closest('td').find('.description')
    );

    initCharCounter(
        $('#mtm_meta_description'),
        160,
        $('#mtm_meta_description').closest('td').find('.description')
    );

    // ── Seed Data AJAX ────────────────────────────────────────────────────────

    $(document).on('click', '#mtm-ajax-seed-btn', function (e) {
        e.preventDefault();

        if (!window.confirm(mtmAdmin.strings.seedConfirm)) return;

        var $btn = $(this);
        $btn.prop('disabled', true).text('Installing…');

        $.post(mtmAdmin.ajaxUrl, {
            action: 'mtm_seed_data',
            nonce:  mtmAdmin.nonce,
        })
        .done(function (response) {
            if (response.success) {
                $btn.after('<div class="notice notice-success inline"><p>' + response.data.message + '</p></div>');
                $btn.text(mtmAdmin.strings.seedSuccess);
            } else {
                $btn.after('<div class="notice notice-error inline"><p>' + mtmAdmin.strings.seedError + '</p></div>');
                $btn.prop('disabled', false).text('Try Again');
            }
        })
        .fail(function () {
            $btn.after('<div class="notice notice-error inline"><p>' + mtmAdmin.strings.seedError + '</p></div>');
            $btn.prop('disabled', false).text('Try Again');
        });
    });

}(jQuery));
