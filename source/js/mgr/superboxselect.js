var SuperBoxSelectTV = function (config) {
    config = config || {};
    SuperBoxSelectTV.superclass.constructor.call(this, config);
};

Ext.extend(SuperBoxSelectTV, Ext.Component, {
    page: {}, window: {}, grid: {}, tree: {}, panel: {}, combo: {}, config: {}, jquery: {}, form: {},
    /**
     * Convert a saved input option to 1 or 0. The options are passed as strings (e.g. '1' or '0') to the panels.
     */
    toBool: function (value, defaultValue) {
        if (value === 1 || value === true || value === '1' || value === 'true') {
            return 1;
        }
        if (value === 0 || value === false || value === '0' || value === 'false') {
            return 0;
        }
        return defaultValue;
    }
});
Ext.reg('superboxselecttv', SuperBoxSelectTV);

var SuperBoxSelect = new SuperBoxSelectTV();
