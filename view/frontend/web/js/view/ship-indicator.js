define([
    'uiComponent',
    'Magento_Customer/js/customer-data'
], function (Component, customerData) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'DevScripts_ShipIndicator/ship-indicator'
        },

        initialize: function () {
            this._super();
            this.shipIndicator = customerData.get('ship_indicator');
        },

        getData: function () {
            return this.shipIndicator() || {};
        },

        canRender: function () {
            return Boolean(this.getData().can_render);
        },

        isEligible: function () {
            return Boolean(this.getData().is_eligible);
        },

        getProgress: function () {
            var progress = parseFloat(this.getData().progress);
            return isNaN(progress) ? 0 : Math.min(100, Math.max(0, progress));
        },

        getMinPrice: function () {
            return this.getData().min_price || '';
        },

        getMaxPrice: function () {
            return this.getData().max_price || '';
        },

        getDiffPrice: function () {
            return this.getData().diff_price || '';
        },

        getTextMessage: function () {
            return this.getData().text_message || '';
        },

        getEligibleTextMessage: function () {
            return this.getData().eligible_text_message || '';
        },

        isTaxIncluded: function () {
            return Boolean(this.getData().is_tax_included);
        },

        getTaxLabel: function () {
            return this.getData().tax_label || '';
        }
    });
});
