define([
    'jquery',
    'jquery-ui-modules/widget',
    'mage/translate'
], function ($, widget, $t) {
    'use strict';

    $.widget('lingrong.configurableSwatches', {
        options: {
            customSizeLabel: 'Custom Size',
            jsonSwatchConfig: {},
            quoteRestore: {},
            colorGroups: {
                enabled: false,
                groups: [],
                attributeCode: ''
            }
        },

        _create: function () {
            this.$form = $('#product_addtocart_form');
            this.$color = this.element.find('[data-role=lcs-color]');
            this.$size = this.element.find('[data-role=lcs-size]');
            this.$custom = this.element.find('[data-role=lcs-custom]');
            this.$error = this.element.find('[data-role=lcs-error]');

            this.$isCustom = this.element.find('#lingrong_is_custom');
            this.$payload = this.element.find('#lingrong_custom_payload');
            this.$terms = this.element.find('#lingrong_custom_terms');
            this.customSizeLabel = this.element.data('custom-size-label') || this.options.customSizeLabel;

            this.useColorGroups = false;
            this.activeGroupId = null;
            this._groupedSearchQuery = '';
            this.colorPanelOpen = false;
            this._lastColorScrollSig = null;

            this._waitForConfigurable();
            this._bindSubmit();
            this._bindUnitSwitch();
            this._bindTermsSwitch();
        },

        _waitForConfigurable: function () {
            var tries = 0,
                self = this;

            function tick() {
                if (self.$form.data('mage-configurable')) {
                    self._initFromConfig();
                    return;
                }
                tries += 1;
                if (tries < 120) {
                    setTimeout(tick, 25);
                }
            }

            this.$form.one('configurable.initialized', function () {
                self._initFromConfig();
            });

            tick();
        },

        _initFromConfig: function () {
            if (this.inited) {
                return;
            }
            this.inited = true;

            this.spConfig = this.$form.data('mage-configurable').options.spConfig;
            this._resolveAttributes();
            this.useColorGroups = this._isColorGroupingActive();
            this._renderColor();
            this._renderSize();
            this._fillMeasureSelects('inch');
            this._sync();
            this._restoreFromQuote();

            this.$form.on('change', '.super-attribute-select', this._sync.bind(this));
            this.$color.on('click', '.lcs-color-option', this._onColorClick.bind(this));
            this.$size.on('click', '.lcs-size-option', this._onSizeClick.bind(this));
            if (this.useColorGroups) {
                this._bindColorDropdown();
                this.$color.on('input', '.lcs-color-search--dropdown input', this._onGroupedSearch.bind(this));
            } else {
                this.$color.on('input', '.lcs-color-search input', this._filterColors.bind(this));
            }
        },

        _isColorGroupingActive: function () {
            var cg = this.options.colorGroups || {},
                attr;
            if (!cg.enabled || !cg.groups || !cg.groups.length || !this.colorAttributeId) {
                return false;
            }
            attr = this.spConfig.attributes[this.colorAttributeId];
            if (!attr || String(attr.code || '') !== String(cg.attributeCode || '')) {
                return false;
            }
            return true;
        },

        _resolveAttributes: function () {
            var attrs = this.spConfig.attributes,
                self = this;

            this.sizeAttributeId = null;
            this.colorAttributeId = null;

            Object.keys(attrs).forEach(function (aid) {
                var attr = attrs[aid],
                    labels = (attr.options || []).map(function (opt) { return String(opt.label || '').toLowerCase(); });

                if (labels.indexOf(String(self.customSizeLabel).toLowerCase()) >= 0 || String(attr.code || '').toLowerCase() === 'size') {
                    self.sizeAttributeId = aid;
                }
            });

            Object.keys(attrs).forEach(function (aid) {
                if (aid !== self.sizeAttributeId && !self.colorAttributeId) {
                    self.colorAttributeId = aid;
                }
                if (Object.keys(self.options.jsonSwatchConfig[aid] || {}).length) {
                    self.colorAttributeId = aid;
                }
            });
        },

        _renderColor: function () {
            if (!this.colorAttributeId || !this.spConfig.attributes[this.colorAttributeId]) {
                this.$color.html('');
                return;
            }
            if (this.useColorGroups) {
                this._initActiveGroupFromSelection();
                this._renderColorGrouped();
            } else {
                this._renderColorFlat();
            }
        },

        _initActiveGroupFromSelection: function () {
            var sel = String(this.$form.find('#attribute' + this.colorAttributeId).val() || ''),
                gid,
                groups = this.options.colorGroups.groups || [];
            if (!groups.length) {
                this.activeGroupId = null;
                return;
            }
            if (sel) {
                gid = this._findGroupIdForOptionId(sel);
                if (gid !== null) {
                    this.activeGroupId = gid;
                    return;
                }
            }
            this.activeGroupId = groups[0].id;
        },

        _findGroupIdForOptionId: function (optId) {
            var oid = parseInt(String(optId), 10),
                groups = this.options.colorGroups.groups || [],
                i,
                g;
            if (!oid) {
                return null;
            }
            for (i = 0; i < groups.length; i++) {
                g = groups[i];
                if ((g.optionIds || []).indexOf(oid) !== -1) {
                    return g.id;
                }
            }
            return null;
        },

        _getActiveGroup: function () {
            var groups = this.options.colorGroups.groups || [],
                i;
            for (i = 0; i < groups.length; i++) {
                if (groups[i].id == this.activeGroupId) {
                    return groups[i];
                }
            }
            return groups[0] || null;
        },

        /**
         * Circular swatch buttons for every color option (flat grid + grouped “all colors” block).
         */
        _getAllColorSwatchButtonsHtml: function () {
            var attr = this.spConfig.attributes[this.colorAttributeId],
                html = '',
                self = this;

            (attr.options || []).forEach(function (opt) {
                var sw,
                    inner;
                if (!opt.id) {
                    return;
                }
                sw = self._getSwatchForOption(opt.id);
                inner = self._buildSwatchInnerHtml(sw, opt.label);
                html += '<button type="button" class="lcs-swatch lcs-color-option" ' +
                    'data-attr="' + self.colorAttributeId + '" ' +
                    'data-opt="' + self._esc(String(opt.id)) + '" ' +
                    'data-label="' + self._esc(opt.label) + '" ' +
                    'title="' + self._esc(opt.label) + '" ' +
                    'aria-label="' + self._esc(opt.label) + '">' +
                    inner + '</button>';
            });
            return html;
        },

        _renderColorFlat: function () {
            var html = '<div class="lcs-title">COLOR</div>' +
                '<div class="lcs-color-current" data-role="lcs-color-current"></div>' +
                '<div class="lcs-color-panel">' +
                '<div class="lcs-color-search"><input type="text" placeholder="' +
                $t('Search by color tone or keyword') + '" aria-label="' + $t('Search colors') + '"></div>' +
                '<div class="lcs-swatch-grid" data-role="lcs-swatch-grid">' +
                this._getAllColorSwatchButtonsHtml() +
                '</div></div>';
            this.$color.html(html);
        },

        _renderColorGrouped: function () {
            var html = '<div class="lcs-title">COLOR</div>' +
                '<div class="lcs-color-summary" data-role="lcs-color-summary"></div>' +
                '<div class="lcs-color-dropdown-wrap" data-role="lcs-color-dropdown-wrap">' +
                '<button type="button" class="lcs-color-dropdown-trigger" data-role="lcs-color-trigger" ' +
                'aria-expanded="false" aria-haspopup="listbox">' +
                '<span class="lcs-color-trigger-preview" data-role="lcs-color-trigger-preview"></span>' +
                '<span class="lcs-color-trigger-label" data-role="lcs-color-trigger-label">' + $t('Color') + '</span>' +
                '<span class="lcs-color-trigger-chevron" aria-hidden="true"></span>' +
                '</button>' +
                '<div class="lcs-color-dropdown-panel" data-role="lcs-color-panel" hidden>' +
                '<div class="lcs-color-search lcs-color-search--dropdown">' +
                '<span class="lcs-color-search-icon" aria-hidden="true"></span>' +
                '<input type="text" placeholder="' + $t('Search by color tone or keyword') + '" ' +
                'aria-label="' + $t('Search colors') + '">' +
                '</div>' +
                '<div class="lcs-color-dropdown-body">' +
                '<div class="lcs-color-groups-col" data-role="lcs-groups">' + this._buildGroupSidebarHtml() + '</div>' +
                '<div class="lcs-color-options-col">' +
                '<div class="lcs-color-options-scroll" data-role="lcs-group-options"></div>' +
                '</div></div></div></div>' +
                '<div class="lcs-color-full-grid-wrap">' +
                '<div class="lcs-color-panel lcs-color-panel--below">' +
                '<div class="lcs-swatch-grid lcs-swatch-grid--all" data-role="lcs-swatch-grid-all">' +
                this._getAllColorSwatchButtonsHtml() +
                '</div></div></div>';

            this.$color.html(html);
            this._renderActiveGroupOptions();
            this._closeColorPanel();
        },

        _buildGroupSidebarHtml: function () {
            var groups = this.options.colorGroups.groups || [],
                html = '',
                self = this,
                i,
                g,
                activeClass;
            for (i = 0; i < groups.length; i++) {
                g = groups[i];
                activeClass = g.id == this.activeGroupId ? ' active' : '';
                html += '<button type="button" class="lcs-color-group-tab' + activeClass + '" data-group-id="' +
                    g.id + '" data-role="lcs-color-group-tab">' +
                    '<span class="lcs-color-group-tab-swatch">' + self._groupSidebarPreviewHtml(g) + '</span>' +
                    '<span class="lcs-color-group-tab-label">' + self._esc(g.label) + '</span>' +
                    '</button>';
            }
            return html;
        },

        _groupSidebarPreviewHtml: function (group) {
            var rid = group.representativeOptionId,
                opt = rid ? this._findOptionById(rid) : null,
                inner;
            if (!opt) {
                opt = this._firstOptionInGroup(group);
            }
            if (!opt) {
                return '<span class="lcs-swatch-inner lcs-swatch-inner--empty lcs-swatch-inner--sidebar"></span>';
            }
            inner = this._buildSwatchInnerHtml(this._getSwatchForOption(opt.id), opt.label);
            return inner.replace(/class=\"lcs-swatch-inner/g, 'class="lcs-swatch-inner lcs-swatch-inner--sidebar');
        },

        _firstOptionInGroup: function (group) {
            var ids = group.optionIds || [],
                j;
            for (j = 0; j < ids.length; j++) {
                var o = this._findOptionById(ids[j]);
                if (o) {
                    return o;
                }
            }
            return null;
        },

        _findOptionById: function (id) {
            var attr = this.spConfig.attributes[this.colorAttributeId],
                sid = String(id),
                found = null;
            (attr.options || []).forEach(function (opt) {
                if (opt.id && String(opt.id) === sid) {
                    found = opt;
                }
            });
            return found;
        },

        _getGroupOptionRows: function (group) {
            if (!group) {
                return [];
            }
            var attr = this.spConfig.attributes[this.colorAttributeId],
                byId = {},
                ordered = [],
                self = this;
            (attr.options || []).forEach(function (o) {
                if (o.id) {
                    byId[String(o.id)] = o;
                }
            });
            (group.optionIds || []).forEach(function (oid) {
                var o = byId[String(oid)];
                if (o && o.id) {
                    ordered.push(o);
                }
            });
            return ordered;
        },

        _getAllOptionsMatching: function (q) {
            var attr = this.spConfig.attributes[this.colorAttributeId],
                out = [];
            if (!q) {
                return out;
            }
            (attr.options || []).forEach(function (o) {
                if (!o.id) {
                    return;
                }
                if (String(o.label || '').toLowerCase().indexOf(q) !== -1) {
                    out.push(o);
                }
            });
            return out;
        },

        _buildOptionRowsHtml: function (opts) {
            var html = '',
                self = this;
            (opts || []).forEach(function (opt) {
                var sw = self._getSwatchForOption(opt.id),
                    inner = self._buildSwatchInnerHtml(sw, opt.label);
                html += '<button type="button" class="lcs-color-row lcs-color-option" ' +
                    'data-attr="' + self.colorAttributeId + '" ' +
                    'data-opt="' + self._esc(String(opt.id)) + '" ' +
                    'data-label="' + self._esc(opt.label) + '" ' +
                    'title="' + self._esc(opt.label) + '">' +
                    '<span class="lcs-color-row-swatch">' +
                    inner.replace(/class=\"lcs-swatch-inner/g, 'class="lcs-swatch-inner lcs-swatch-inner--row') +
                    '</span>' +
                    '<span class="lcs-color-row-label">' + self._esc(opt.label) + '</span>' +
                    '</button>';
            });
            return html;
        },

        _renderActiveGroupOptions: function () {
            var $target = this.$color.find('[data-role=lcs-group-options]'),
                q = this._groupedSearchQuery,
                opts;
            if (!$target.length) {
                return;
            }
            if (q) {
                opts = this._getAllOptionsMatching(q);
            } else {
                opts = this._getGroupOptionRows(this._getActiveGroup());
            }
            $target.html(this._buildOptionRowsHtml(opts));
            this._syncOptions(this.$color, '.lcs-color-option');
            this._syncGroupedColorSummary();
        },

        _onGroupedSearch: function (e) {
            this._groupedSearchQuery = String($(e.currentTarget).val() || '').toLowerCase().trim();
            this._renderActiveGroupOptions();
            this._dimGroupsWithoutMatches();
        },

        _dimGroupsWithoutMatches: function () {
            var q = this._groupedSearchQuery,
                self = this;
            this.$color.find('.lcs-color-group-tab').each(function () {
                var $t = $(this),
                    gid = parseInt(String($t.data('group-id')), 10),
                    group = self._getGroupById(gid),
                    dim = false,
                    i,
                    o;
                if (!q || !group) {
                    $t.removeClass('lcs-color-group-tab--dimmed');
                    return;
                }
                dim = true;
                for (i = 0; i < (group.optionIds || []).length; i++) {
                    o = self._findOptionById(group.optionIds[i]);
                    if (o && String(o.label || '').toLowerCase().indexOf(q) !== -1) {
                        dim = false;
                        break;
                    }
                }
                $t.toggleClass('lcs-color-group-tab--dimmed', dim);
            });
        },

        _getGroupById: function (id) {
            var groups = this.options.colorGroups.groups || [],
                i;
            for (i = 0; i < groups.length; i++) {
                if (groups[i].id == id) {
                    return groups[i];
                }
            }
            return null;
        },

        _bindColorDropdown: function () {
            var self = this;
            this.$color.on('click', '[data-role=lcs-color-trigger]', function (e) {
                e.preventDefault();
                e.stopPropagation();
                self._toggleColorPanel();
            });
            this.$color.on('click', '.lcs-color-group-tab', function (e) {
                e.preventDefault();
                var gid = parseInt(String($(e.currentTarget).data('group-id')), 10);
                if (!gid) {
                    return;
                }
                self.activeGroupId = gid;
                self._groupedSearchQuery = '';
                self.$color.find('.lcs-color-search--dropdown input').val('');
                self.$color.find('.lcs-color-group-tab').removeClass('active');
                $(e.currentTarget).addClass('active');
                self.$color.find('.lcs-color-group-tab').removeClass('lcs-color-group-tab--dimmed');
                self._renderActiveGroupOptions();
            });
            $(document).on('click.lcsColorDd', function (e) {
                if (!self.colorPanelOpen) {
                    return;
                }
                if (!$(e.target).closest('[data-role=lcs-color-dropdown-wrap]').length) {
                    self._closeColorPanel();
                }
            });
        },

        _toggleColorPanel: function () {
            if (this.colorPanelOpen) {
                this._closeColorPanel();
            } else {
                this._openColorPanel();
            }
        },

        _openColorPanel: function () {
            var $p = this.$color.find('[data-role=lcs-color-panel]'),
                $t = this.$color.find('[data-role=lcs-color-trigger]');
            $p.removeAttr('hidden');
            $t.attr('aria-expanded', 'true');
            this.colorPanelOpen = true;
        },

        _closeColorPanel: function () {
            var $p = this.$color.find('[data-role=lcs-color-panel]'),
                $t = this.$color.find('[data-role=lcs-color-trigger]');
            $p.attr('hidden', 'hidden');
            $t.attr('aria-expanded', 'false');
            this.colorPanelOpen = false;
        },

        _getSwatchForOption: function (optionId) {
            var map = this.options.jsonSwatchConfig[this.colorAttributeId] || {},
                key = optionId;
            if (map[key]) {
                return map[key];
            }
            key = String(optionId);
            return map[key] || null;
        },

        _buildSwatchInnerHtml: function (sw, optLabel) {
            var type,
                innerClass = 'lcs-swatch-inner',
                label = String(optLabel || '');

            if (!sw || sw.type === undefined || sw.type === null) {
                return '<span class="' + innerClass + ' lcs-swatch-inner--empty" title="' +
                    this._esc($t('Empty')) + '"></span>';
            }
            type = parseInt(String(sw.type), 10);

            if (type === 3) {
                return '<span class="' + innerClass + ' lcs-swatch-inner--empty" title="' +
                    this._esc($t('Empty')) + '"></span>';
            }
            if (type === 1 && sw.value) {
                return '<span class="' + innerClass + ' lcs-swatch-inner--color" style="background-color:' +
                    this._esc(sw.value) + '"></span>';
            }
            if (type === 2 && (sw.value || sw.thumb)) {
                return '<span class="' + innerClass + ' lcs-swatch-inner--image">' +
                    '<img src="' + this._esc(String(sw.thumb || sw.value)) + '" alt="' + this._esc(label) + '" loading="lazy" /></span>';
            }
            if (type === 0 && sw.value) {
                return '<span class="' + innerClass + ' lcs-swatch-inner--text" title="' + this._esc(label) + '"><span>' +
                    this._esc(sw.value) + '</span></span>';
            }
            if (type === 0 && label) {
                return '<span class="' + innerClass + ' lcs-swatch-inner--text" title="' + this._esc(label) + '"><span>' +
                    this._esc(label) + '</span></span>';
            }
            return '<span class="' + innerClass + ' lcs-swatch-inner--empty" title="' + this._esc($t('Empty')) + '"></span>';
        },

        _renderSize: function () {
            var attr = this.spConfig.attributes[this.sizeAttributeId],
                html = '<div class="lcs-title-row"><span class="lcs-title">SIZE</span><a href="javascript:void(0)">' + $t('Size chart') + '</a></div><div class="lcs-size-grid">',
                self = this;

            (attr.options || []).forEach(function (opt) {
                if (!opt.id) {
                    return;
                }
                html += '<button type="button" class="lcs-size-option" data-attr="' + self.sizeAttributeId + '" data-opt="' + self._esc(String(opt.id)) + '" data-label="' + self._esc(opt.label) + '">' + self._esc(opt.label) + '</button>';
            });

            html += '</div>';
            this.$size.html(html);
        },

        _onColorClick: function (e) {
            e.preventDefault();
            var $b = $(e.currentTarget),
                self = this;
            if ($b.hasClass('disabled')) {
                return;
            }
            this._setSelect($b.data('attr'), $b.data('opt'));
            if (this.useColorGroups) {
                this._closeColorPanel();
                setTimeout(function () {
                    self._closeColorPanel();
                }, 0);
            }
        },

        _onSizeClick: function (e) {
            e.preventDefault();
            var $b = $(e.currentTarget);
            if ($b.hasClass('disabled')) {
                return;
            }
            this._setSelect($b.data('attr'), $b.data('opt'));
        },

        _setSelect: function (attrId, optId) {
            this.$form.find('#attribute' + attrId).val(String(optId)).trigger('change');
        },

        _sync: function () {
            this._syncOptions(this.$color, '.lcs-color-option');
            this._syncOptions(this.$size, '.lcs-size-option');
            this._syncColorCurrent();
            if (this.useColorGroups) {
                this._syncGroupedGroupSelection();
                this._scrollActiveFullGridSwatchIntoView();
            }
            this._syncCustomPanel();
        },

        /**
         * When color is chosen from the dropdown, scroll the matching swatch in the “all colors” grid into view.
         */
        _scrollActiveFullGridSwatchIntoView: function () {
            var $grid = this.$color.find('[data-role=lcs-swatch-grid-all]'),
                $active,
                sel;
            if (!$grid.length) {
                return;
            }
            sel = String(this.$form.find('#attribute' + this.colorAttributeId).val() || '');
            if (sel === this._lastColorScrollSig) {
                return;
            }
            this._lastColorScrollSig = sel;
            $active = $grid.find('.lcs-color-option.active').first();
            if ($active.length && typeof $active[0].scrollIntoView === 'function') {
                $active[0].scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
            }
        },

        _syncOptions: function ($root, selector) {
            $root.find(selector).each(function () {
                var $el = $(this),
                    aid = String($el.data('attr')),
                    oid = String($el.data('opt')),
                    $select = $('#attribute' + aid),
                    selected = String($select.val() || ''),
                    enabled = $select.find('option').filter(function () {
                        return String($(this).val()) === oid && !$(this).prop('disabled');
                    }).length > 0;

                $el.toggleClass('active', selected === oid);
                $el.toggleClass('disabled', !enabled);
            });
        },

        _syncGroupedGroupSelection: function () {
            var sel = String(this.$form.find('#attribute' + this.colorAttributeId).val() || ''),
                gid,
                prev = this.activeGroupId;
            if (!sel) {
                return;
            }
            gid = this._findGroupIdForOptionId(sel);
            if (gid === null) {
                return;
            }
            this.$color.find('.lcs-color-group-tab').removeClass('active');
            this.$color.find('.lcs-color-group-tab[data-group-id="' + gid + '"]').addClass('active');
            if (!this._groupedSearchQuery && gid !== prev) {
                this.activeGroupId = gid;
                this._renderActiveGroupOptions();
            } else {
                this.activeGroupId = gid;
                this._syncOptions(this.$color, '.lcs-color-option');
            }
        },

        _syncColorCurrent: function () {
            if (this.useColorGroups) {
                this._syncGroupedColorSummary();
                return;
            }
            var $active = this.$color.find('.lcs-color-option.active').first(),
                label = $active.length ? String($active.data('label')) : '';

            this.$color.find('[data-role=lcs-color-current]').text(label ? ($t('Color') + ': ' + label) : $t('Color'));
        },

        _syncGroupedColorSummary: function () {
            var sel = String(this.$form.find('#attribute' + this.colorAttributeId).val() || ''),
                opt = sel ? this._findOptionById(sel) : null,
                label = opt ? String(opt.label || '') : '',
                $sum = this.$color.find('[data-role=lcs-color-summary]'),
                $tl = this.$color.find('[data-role=lcs-color-trigger-label]'),
                $pv = this.$color.find('[data-role=lcs-color-trigger-preview]');

            $sum.text(label ? ($t('Color') + ': ' + label) : $t('Color'));
            $tl.text(label || $t('Color'));
            $pv.html(this._triggerPreviewHtml());
        },

        _triggerPreviewHtml: function () {
            var sel = String(this.$form.find('#attribute' + this.colorAttributeId).val() || ''),
                opt;
            if (!sel) {
                return '<span class="lcs-swatch-inner lcs-swatch-inner--empty lcs-swatch-inner--tiny"></span>';
            }
            opt = this._findOptionById(sel);
            if (!opt) {
                return '<span class="lcs-swatch-inner lcs-swatch-inner--empty lcs-swatch-inner--tiny"></span>';
            }
            return this._buildSwatchInnerHtml(this._getSwatchForOption(opt.id), opt.label)
                .replace(/class=\"lcs-swatch-inner/g, 'class="lcs-swatch-inner lcs-swatch-inner--tiny');
        },

        _syncCustomPanel: function () {
            var selectedSize = this._selectedLabel(this.sizeAttributeId),
                isCustom = String(selectedSize || '').toLowerCase() === String(this.customSizeLabel).toLowerCase();

            this.$isCustom.val(isCustom ? '1' : '0');
            this.$custom.prop('hidden', !isCustom);

            if (!isCustom) {
                this.$payload.val('');
                this.$terms.val('0');
                this.element.find('#lcs_confirm_terms').prop('checked', false);
            }
        },

        _selectedLabel: function (attrId) {
            var $select = this.$form.find('#attribute' + attrId),
                value = String($select.val() || ''),
                $opt = $select.find('option').filter(function () { return String($(this).val()) === value; });

            return ($opt.text() || '').trim();
        },

        _bindUnitSwitch: function () {
            this.element.on('change', 'input[name=lcs_unit]', function (e) {
                this._fillMeasureSelects(String($(e.currentTarget).val() || 'inch'));
            }.bind(this));
        },

        _bindTermsSwitch: function () {
            this.element.on('change', '#lcs_confirm_terms', function (e) {
                this.$terms.val($(e.currentTarget).prop('checked') ? '1' : '0');
            }.bind(this));
        },

        _fillMeasureSelects: function (unit) {
            var range = unit === 'cm'
                ? { min: 50, max: 220, step: 1, suffix: 'cm' }
                : { min: 20, max: 90, step: 0.5, suffix: 'in' };

            this.element.find('[data-measure]').each(function () {
                var $sel = $(this),
                    current = String($sel.val() || ''),
                    html = '<option value="">' + $t('Please Select') + '</option>',
                    n;

                for (n = range.min; n <= range.max; n += range.step) {
                    var v = range.step < 1 ? Number(n).toFixed(1) : String(n);
                    html += '<option value="' + v + '">' + v + ' ' + range.suffix + '</option>';
                }

                $sel.html(html);
                if ($sel.find('option[value="' + current + '"]').length) {
                    $sel.val(current);
                }
            });
        },

        _bindSubmit: function () {
            this.$form.on('submit.lcs', function (e) {
                if (this.$isCustom.val() !== '1') {
                    return;
                }

                if (this.$terms.val() !== '1') {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    this._setError($t('Please confirm custom size terms.'));
                    return false;
                }

                if (!this._validateMeasurements()) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    this._setError($t('Please complete required measurements.'));
                    return false;
                }

                this._setError('');
                this.$payload.val(JSON.stringify(this._collectCustomPayload()));
            }.bind(this));
        },

        _validateMeasurements: function () {
            var required = ['bust', 'waist', 'hips', 'hollow_to_floor', 'height'],
                ok = true,
                self = this;

            required.forEach(function (k) {
                if (!String(self.element.find('[data-measure="' + k + '"]').val() || '')) {
                    ok = false;
                }
            });
            return ok;
        },

        _collectCustomPayload: function () {
            var data = {
                unit: this.element.find('input[name=lcs_unit]:checked').val() || 'inch'
            };

            this.element.find('[data-measure]').each(function () {
                var $el = $(this);
                data[String($el.data('measure'))] = String($el.val() || '');
            });
            return data;
        },

        _restoreFromQuote: function () {
            var raw = this.options.quoteRestore,
                data,
                payload,
                self = this;

            if (!raw || raw === '{}' || raw === '') {
                return;
            }
            try {
                data = typeof raw === 'string' ? JSON.parse(raw) : raw;
            } catch (e) {
                return;
            }
            if (!data || String(data.is_custom) !== '1') {
                return;
            }
            try {
                payload = data.payload && typeof data.payload === 'string' ? JSON.parse(data.payload) : {};
            } catch (e2) {
                payload = {};
            }
            if (!payload || typeof payload !== 'object') {
                payload = {};
            }

            if (payload.unit) {
                this.element.find('input[name=lcs_unit][value="' + String(payload.unit) + '"]')
                    .prop('checked', true);
            }
            this._fillMeasureSelects(payload.unit || 'inch');

            ['bust', 'waist', 'hips', 'hollow_to_floor', 'height', 'extra_length'].forEach(function (k) {
                if (payload[k]) {
                    self.element.find('[data-measure="' + k + '"]').val(String(payload[k]));
                }
            });

            if (String(data.terms) === '1') {
                this.element.find('#lcs_confirm_terms').prop('checked', true);
                this.$terms.val('1');
            } else {
                this.element.find('#lcs_confirm_terms').prop('checked', false);
                this.$terms.val('0');
            }

            this.$isCustom.val('1');
            this.$custom.prop('hidden', false);
            this._sync();
        },

        _filterColors: function (e) {
            var q = String($(e.currentTarget).val() || '').toLowerCase();
            this.$color.find('.lcs-color-option').each(function () {
                var $btn = $(this),
                    label = String($btn.data('label') || '').toLowerCase();
                $btn.toggle(!q || label.indexOf(q) !== -1);
            });
        },

        _setError: function (text) {
            this.$error.text(text || '');
        },

        _esc: function (value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        },

        _destroy: function () {
            $(document).off('click.lcsColorDd');
            this._super();
        }
    });

    return $.lingrong.configurableSwatches;
});
