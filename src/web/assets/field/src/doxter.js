// ==========================================================================

// Doxter Plugin for Craft CMS
// Author: Verbb - https://verbb.io/

// ==========================================================================

var Doxter = function () { };

/**
 * Initialize and configure
 *
 * @param {String} id       The namespaced field id
 * @param {Object} settings Settings to use in editor configuration
 *
 * @returns {Doxter}
 */
Doxter.prototype.init = function (id, settings) {
    this.id = id;
    this.editor = {};
    this.config = this.configure(settings || {});

    return this;
};

/**
 * Creates a string with reference tags based on type and selected elements
 *
 * @param {String} type    The type of element (User, Entry, Asset, Tag)
 * @param {Array} elements The list of elements selected [1,2,3]
 *
 * @returns {string}
 */
Doxter.prototype.createReferenceTags = function (type, elements) {
    var tags = "", tag;

    for (var i = 0; i < elements.length; i++) {
        tag = type.toLowerCase() + ":" + elements[i].id;

        // Only add the site when it isn't the one being edited, so content can still be shared between sites. Users don't belong to a site.
        if (type !== 'User' && this.config.siteId && elements[i].siteId && elements[i].siteId != this.config.siteId) {
            tag = tag + "@" + elements[i].siteId;
        }

        tags = tags + "{" + tag + "}";
    }

    return tags;
};

/**
 * Replaces text selection within the editor
 *
 * @param {String} text
 */
Doxter.prototype.replaceSelection = function (text) {
    this.editor.codemirror.replaceSelection(text);
    this.editor.codemirror.focus();
};

/**
 * Creates an element selector modal for reference tag creation
 *
 * @param {String} type
 * @param {Object} criteria
 * @param {boolean} multiSelect
 */
Doxter.prototype.createSelectionModal = function (type, criteria, multiSelect) {
    var self = this;

    Craft.createElementSelectorModal('craft\\elements\\' + type, {
        multiSelect: !!multiSelect,
        criteria: criteria || {},
        // Open on the site being edited, which isn't always the control panel's current site
        defaultSiteId: this.config.siteId,
        // Garnish focuses this when the modal closes, instead of the toolbar button
        triggerElement: self.editor.codemirror.getInputField(),
        onSelect: function (elements) {
            var tags = self.createReferenceTags(type, elements);

            if (tags) {
                self.replaceSelection(tags);
            }
        }
    });
};

Doxter.prototype.selectEntry = function () {
    var self = this;

    return function () {
        self.createSelectionModal('Entry');
    }
};

Doxter.prototype.selectAsset = function () {
    var self = this;

    return function () {
        self.createSelectionModal('Asset');
    }
};

Doxter.prototype.selectUser = function () {
    var self = this;

    return function () {
        self.createSelectionModal('User');
    }
};

Doxter.prototype.selectTag = function () {
    var self = this;

    return function () {
        self.createSelectionModal('Tag');
    }
};

/**
 * Adds a toggle class fullscreen in order to stay on top sidebar nav ( Craft )
 * Leverages jQuery to perform the toggleClass on #container element
 * Uses SimpleMDE building Fullscreen Action.
 * @param {SimpleMDE} Object
 *
 */
Doxter.prototype.fullScreen = function (SimpleMDE) {
    var $container = $('#main-container');

    /**
     * Listens to scape key to remove Class "fullscreen"
     * from $('#container')
     */
    $(window).on({
        keydown: function (evt) {
            if (evt.keyCode === 27) {
                $container.removeClass('fullscreen');
            }
        }
    });

    $container.toggleClass('fullscreen');

    // Built-in Method
    SimpleMDE.toggleFullScreen();
};

/**
 * Creates an array with the toolbar tools that are enabled
 *
 * @return {Array}
 */
Doxter.prototype.getToolbar = function (settings) {
    var self = this;

    if (!settings.showToolbar) {
        return [];
    }

    /**
     * ['bold', 'italic']
     *
     */
    var defaultToolbarIcons = [
        {
            name: 'bold',
            title: 'Bold (Ctrl+B',
            action: SimpleMDE.toggleBold,
            className: 'fa fa-bold',
        },
        {
            name: 'italic',
            action: SimpleMDE.toggleItalic,
            className: 'fa fa-italic',
            title: 'Italic (Ctrl+I)',
        },
        {
            name: 'quote',
            action: SimpleMDE.toggleBlockquote,
            className: 'fa fa-quote-left',
            title: 'Quote (Ctrl+\')',
        },
        {
            name: 'ordered-list',
            action: SimpleMDE.toggleOrderedList,
            className: 'fa fa-list-ol',
            title: 'Numbered List (Ctrl+Alt+L)',
        },
        {
            name: 'unordered-list',
            action: SimpleMDE.toggleUnorderedList,
            className: 'fa fa-list-ul',
            title: 'Generic List (Ctrl+L)',
        },
        {
            name: 'link',
            action: SimpleMDE.drawLink,
            className: 'fa fa-link',
            title: 'Create Link (Ctrl+K)',
        },
        {
            name: 'image',
            action: SimpleMDE.drawImage,
            className: 'fa fa-picture-o',
            title: 'Insert Image (Ctrl+Alt+I)',
        },
        {
            name: 'doxter-users',
            action: self.selectUser(),
            className: 'fa fa-users doxter-primary-icon',
            title: 'User Reference (Ctrl+Alt+1)',
        },
        {
            name: 'doxter-entries',
            action: self.selectEntry(),
            className: 'fa fa-newspaper-o doxter-primary-icon',
            title: 'Entry Reference (Ctrl+Alt+2)',
        },
        {
            name: 'doxter-assets',
            action: self.selectAsset(),
            className: 'fa fa-picture-o doxter-primary-icon',
            title: 'Asset Reference (Ctrl+Alt+3)',
        },
        {
            name: 'doxter-tags',
            action: self.selectTag(),
            className: 'fa fa-tags doxter-primary-icon',
            title: 'Tag Reference (Ctrl+Alt+4)',
        },
        /*{
            name: 'preview',
            action: SimpleMDE.togglePreview,
            className: 'fa fa-eye no-disable',
            title: 'Toggle Preview (Ctrl+P)',
        },
        {
            name: 'fullscreen',
            action: this.fullScreen, // Custom Full Screen
            className: 'fa fa-arrows-alt',
            title: 'Toggle Fullscreen (F11)',
        }*/
    ];

    return this.getEnabledToolbarIcons(defaultToolbarIcons, settings.enabledToolbarIconNames);
}

Doxter.prototype.getEnabledToolbarIcons = function (defaultToolbarIcons, enabledToolbarIconNames) {
    if (defaultToolbarIcons.length === enabledToolbarIconNames.length) {
        return defaultToolbarIcons;
    }

    var enabledToolbarIcons = [];

    // To be used inside looping construct
    var currentToolbarIcon = {};

    for (var i = 0; i < defaultToolbarIcons.length; i++) {
        currentToolbarIcon = defaultToolbarIcons[i];

        if (enabledToolbarIconNames.indexOf(currentToolbarIcon.name) !== -1) {
            enabledToolbarIcons.push(currentToolbarIcon);
        }
    }

    return enabledToolbarIcons;
};

Doxter.prototype.configure = function (settings) {
    var self = this;

    return {
        element: document.getElementById(self.id),
        siteId: settings.siteId,
        status: false,
        toolbarTips: true,
        toolbarGuideIcon: false,
        autofocus: false,
        lineWrapping: !!settings.enableLineWrapping,
        indentWithTabs: !!settings.indentWithTabs,
        tabSize: Number(settings.tabSize),
        forceSync: true,
        autoDownloadFontAwesome: false,
        spellChecker: false,
        nativeSpellcheck: !!settings.enableSpellChecker,
        // Use the selected text as the image's description, as links do. SimpleMDE adds it to the URL.
        insertTexts: {
            image: ['![', '](#url#)'],
        },
        // Preview and fullscreen controls are intentionally unavailable, so remove SimpleMDE's hidden keyboard entry points too.
        shortcuts: {
            toggleFullScreen: null,
            togglePreview: null,
            toggleSideBySide: null,
        },
        toolbar: self.getToolbar(settings)
    };
};

Doxter.prototype.setNativeSpellcheck = function () {
    var spellcheck = this.config.nativeSpellcheck ? 'true' : 'false';
    var codemirror = this.editor.codemirror;
    var input = codemirror.getInputField ? codemirror.getInputField() : null;
    var wrapper = codemirror.getWrapperElement ? codemirror.getWrapperElement() : null;

    if (input) {
        input.setAttribute('spellcheck', spellcheck);
    }

    if (wrapper) {
        wrapper.setAttribute('spellcheck', spellcheck);
    }
};

/**
 * Sets the sticky toolbar's offset for this field only, as a page can have many
 *
 * @param {String} container The selector for the scrolling area the field needs to be in
 * @param {Number} offset
 */
Doxter.prototype.setToolbarOffset = function (container, offset) {
    const $doxter = this.config.element.closest(`${container} .doxter`);
    const $toolbar = $doxter ? $doxter.querySelector('.editor-toolbar') : null;

    // There's no toolbar when it's been disabled for the field
    if ($toolbar) {
        $toolbar.style.top = `${$doxter.scrollTop + offset}px`;
    }
};

Doxter.prototype.updateFixedToolbar = function () {
    // console.log('updateFixedToolbar')
    let $header = document.querySelector('body.fixed-header #header');

    if ($header) {
        // Fields in slideouts and previews aren't covered by the header
        this.setToolbarOffset('#main', $header.offsetHeight);
    }
};

Doxter.prototype.updateFixedToolbarLivePreview = function () {
    console.log('updateFixedToolbarLivePreview')
    let $header = document.querySelector('.lp-editor-container .flex');

    if ($header) {
        let headerBuffer = $header.offsetHeight - parseFloat(window.getComputedStyle(document.querySelector('.lp-editor-container .lp-editor'), null).getPropertyValue('padding-top'));

        this.setToolbarOffset('.lp-editor', headerBuffer);
    }
};

Doxter.prototype.openLivePreviewCallback = function () {
    // Handle the Live Preview scroll
    const $livePreview = document.querySelector('.lp-editor-container .lp-editor');
    var self = this;

    if ($livePreview) {
        $livePreview.addEventListener('scroll', function () {
            self.updateFixedToolbarLivePreview();
        });

        $livePreview.addEventListener('resize', function () {
            self.updateFixedToolbarLivePreview();
        });
    }
};

/**
 * Connects the field's label to the editor, as SimpleMDE hides the input the label belongs to
 */
Doxter.prototype.connectLabel = function () {
    var codemirror = this.editor.codemirror;
    var label = this.config.element.labels[0];

    if (!label) {
        return;
    }

    if (label.id) {
        codemirror.getInputField().setAttribute('aria-labelledby', label.id);
    }

    label.addEventListener('click', function () {
        codemirror.focus();
    });
};

/**
 * Keeps the cursor's line clear of the toolbar and Craft's headers and footers, as CodeMirror only keeps it inside the window
 */
Doxter.prototype.keepCursorVisible = function () {
    var codemirror = this.editor.codemirror;
    var wrapper = codemirror.getWrapperElement();

    codemirror.on('scrollCursorIntoView', function (instance, event) {
        var panel = wrapper.closest('.slideout, .lp-editor-container');
        var covers = [
            wrapper.closest('.doxter').querySelector('.editor-toolbar'),
            panel ? panel.querySelector('header') : document.querySelector('body.fixed-header #header'),
        ];
        var footer = panel ? panel.querySelector('.so-footer, footer') : null;
        var container = wrapper.parentElement;

        while (container && container !== document.body && !(container.scrollHeight > container.clientHeight && /auto|scroll/.test(window.getComputedStyle(container).overflowY))) {
            container = container.parentElement;
        }

        if (!container || container === document.body) {
            container = window;
        }

        // The toolbar can move with the page near the end of a field, so check again after scrolling
        for (var i = 0; i < 3; i++) {
            var cursor = codemirror.cursorCoords(null, 'window');
            var top = Math.max.apply(null, covers.map(function (cover) {
                return cover ? cover.getBoundingClientRect().bottom : 0;
            }));
            var distance = Math.min(cursor.top - top, 0);

            if (distance > -1 && footer && footer.offsetHeight) {
                distance = Math.max(cursor.bottom - footer.getBoundingClientRect().top, 0);
            }

            if (Math.abs(distance) < 1) {
                break;
            }

            event.preventDefault();
            container.scrollBy({ top: distance, behavior: 'instant' });
        }
    });
};

/**
 * Render Doxter in all its beauty
 */
Doxter.prototype.render = function () {
    this.editor = new SimpleMDE(this.config);
    this.setNativeSpellcheck();
    this.keepCursorVisible();
    this.connectLabel();
    /*
        Refresh the editor when switching between tabs on the content-editor.
         More info: https://github.com/selvinortiz/craft-plugin-doxter/issues/14
    */
    var self = this;

    Garnish.$win.on("resize", function () {
        self.editor.codemirror.refresh();
    });

    // The editor can't draw its content while hidden, such as in a collapsed Matrix block, so refresh it once it's shown
    var wrapper = this.editor.codemirror.getWrapperElement();
    var wasHidden = !wrapper.offsetWidth;

    new ResizeObserver(function () {
        var isHidden = !wrapper.offsetWidth;

        if (wasHidden && !isHidden) {
            window.requestAnimationFrame(function () {
                self.editor.codemirror.refresh();
            });
        }

        wasHidden = isHidden;
    }).observe(wrapper);

    window.addEventListener('scroll', function () {
        self.updateFixedToolbar();
    });
    window.addEventListener('resize', function () {
        self.updateFixedToolbar();
    });

    Garnish.on(Craft.Preview, 'open', function () {
        self.openLivePreviewCallback();
    });

    Garnish.on(Craft.LivePreview, 'enter', function () {
        self.openLivePreviewCallback();
    });
};

// Preserve the classic-script constructor exposed by the previous CodeKit build.
window.Doxter = Doxter;
