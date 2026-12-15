define([
    'jquery',
    'jquery/colorpicker/js/colorpicker'
], function ($) {
    'use strict';

    return function (config, element) {
        var $el = $(element);
        var color = config.color || $el.val() || '';

        if (color) {
            $el.css('backgroundColor', color);
        }

        $el.ColorPicker({
            color: color,
            onChange: function (hsb, hex) {
                $el.css('backgroundColor', '#' + hex).val('#' + hex);
            }
        });
    };
});
