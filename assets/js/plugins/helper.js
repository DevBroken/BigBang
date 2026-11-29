/**
 * $.helper - Form field validation helper
 * Simplifies showing success/error/loading states on form fields
 * @requires dev.bundle.js
 */
import { $ } from '../dev.bundle.js';

const VALID_TYPES = ['success', 'error', 'loading'];

$.helper = function(type, options) {
    const config = $.extend({
        input: null,
        feedback: null,
        message: ''
    }, options);

    if (!VALID_TYPES.includes(type)) return;

    const $input = config.input ? (config.input.nodes ? config.input : $(config.input)) : null;
    const $feedback = config.feedback.nodes ? config.feedback : $(config.feedback);

    if ($feedback.length === 0) return;
    if ($input && $input.length === 0) return;

    switch (type) {
        case 'success':
            if ($input) $input.removeClass('field-error').addClass('field-success');
            $feedback.removeClass('feedback-error feedback-loading').addClass('feedback-success');
            break;
        case 'error':
            if ($input) $input.removeClass('field-success').addClass('field-error');
            $feedback.removeClass('feedback-success feedback-loading').addClass('feedback-error');
            break;
        case 'loading':
            $feedback.removeClass('feedback-success feedback-error').addClass('feedback-loading');
            break;
    }

    $feedback.text(config.message);
};

$.helper.success = function(options) { return $.helper('success', options); };
$.helper.error = function(options) { return $.helper('error', options); };
$.helper.loading = function(options) { return $.helper('loading', options); };

export { $ };
