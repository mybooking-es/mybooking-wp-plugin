/**
 * Mybooking Checkout Form Builder
 *
 * Architecture
 * ────────────
 * - State-first: JS state is always the source of truth.
 * - Every user action mutates state, then calls render().
 * - render() replaces the container HTML and re-wires jQuery UI Sortable.
 * - HTML5 drag API handles field movement (palette → slot, slot → slot).
 * - jQuery UI Sortable handles row and section reordering.
 * - Event delegation (on a static parent) — no re-binding on re-render.
 *
 * Container:  <div id="mybooking-checkout-form-builder"
 *                  data-config="..." data-fields="..."
 *                  data-langs="[...]" data-default-lang="es_ES">
 * Output:     <input type="hidden" id="mybooking-checkout-form-config-input">
 *
 * Section title schema (new in P2B):
 *   title: {
 *     preset:   'customer_details' | ... | 'custom',
 *     fallback: string,  // used when preset='custom' and no by_lang override
 *     by_lang:  { locale: string }  // per-lang override; empty string = use preset/fallback
 *   }
 *
 * field_overrides structure (by_lang):
 *   {
 *     customer_name: {
 *       required: bool,
 *       by_lang: {
 *         es_ES: { label: 'Nombre', placeholder: 'Tu nombre' },
 *         en_US: { label: '', placeholder: '' }
 *       }
 *     }
 *   }
 */
(function ($) {
  'use strict';

  var BUILDER_ID = 'mybooking-checkout-form-builder';
  var INPUT_ID   = 'mybooking-checkout-form-config-input';

  var ROW_COLUMNS = { '1col': 1, '2col': 2, '3col': 3, '4col': 4 };
  var savedConfig;
  var collapsedSections = new Set();
  var fieldEditors = new Map();
  var sectionEditors = new Map();

  var PARENT_GROUP_ORDER = ['general', 'accommodation', 'driver', 'vehicles', 'boats', 'activities'];

  var CUSTOMER_DETAILS_STRINGS = [
    "Customer's details", "Dades del client", "Kundendaten", "Datos del cliente",
    "Kliendi andmed", "Asiakkaan tiedot", "Informations du client", "Dati del cliente",
    "Klantgegevens", "Dane klienta", "Dados do cliente", "Данные клиента"
  ];

  var state = {
    config:             null,  // { sections, field_overrides }
    defaultConfig:      null,  // parsed from data-default-config; never mutated
    sectionTemplates:   {},    // catalog from data-section-templates
    fields:             {},    // catalog keyed by field key
    strings:            {},    // i18n from window.mybookingCheckoutFormStrings
    langs:              [],    // available locale codes, e.g. ['es_ES', 'en_US']
    defaultLang:        '',    // current admin locale, e.g. 'es_ES'
    profile:            null,  // from data-profile (account profile object)
    profilePreferences: null,  // from data-profile-preferences (mode + engines + renting_business_line)
    engineRequired:     [],    // from data-engine-required (array of field keys forced required by engine)
    availableFields:    [],
    templatesOpen:      false,
    profileOpen:        true
  };

  // Monotonic counter for profile AJAX requests. Handlers increment before each request;
  // callbacks compare before applying state to discard stale responses.
  var _profileReqSeq = 0;

  // ── Basic utilities ─────────────────────────────────────────────────────────

  function uuid() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      var r = Math.random() * 16 | 0;
      return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
    });
  }

  function escHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function escAttr(str) {
    return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;');
  }

  function str(key, fallback) {
    return state.strings[key] || fallback;
  }

  function deepClone(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function normalizeLangMap(v) {
    return v && typeof v === 'object' && !Array.isArray(v) ? v : {};
  }

  // ── Language helpers ─────────────────────────────────────────────────────────

  var LANG_NAMES = {
    'ar':    'عربي',       'bg_BG': 'Български',  'ca':    'Català',
    'cs_CZ': 'Čeština',    'da_DK': 'Dansk',      'de_DE': 'Deutsch',
    'el':    'Ελληνικά',   'en_AU': 'English',    'en_CA': 'English (CA)',
    'en_GB': 'English',    'en_US': 'English',    'es_AR': 'Español',
    'es_ES': 'Español',    'es_MX': 'Español',    'et':    'Eesti',
    'et_EE': 'Eesti',      'fi':    'Suomi',       'fi_FI': 'Suomi',
    'fr_BE': 'Français',   'fr_FR': 'Français',   'hr':    'Hrvatski',
    'hu_HU': 'Magyar',     'it_IT': 'Italiano',   'ja':    '日本語',
    'nb_NO': 'Norsk',      'nl_BE': 'Nederlands', 'nl_NL': 'Nederlands',
    'pl_PL': 'Polski',     'pt_BR': 'Português',  'pt_PT': 'Português',
    'ro_RO': 'Română',     'ru_RU': 'Русский',    'sk_SK': 'Slovenčina',
    'sl_SI': 'Slovenščina','sv_SE': 'Svenska',    'tr_TR': 'Türkçe',
    'uk':    'Українська', 'zh_CN': '中文',        'zh_TW': '中文'
  };

  function langFriendlyName(locale) {
    return LANG_NAMES[locale] || locale;
  }

  function langShortCode(locale) {
    var parts = locale.split(/[-_]/);
    return (parts[0] || locale).toLowerCase().substring(0, 3);
  }

  function isLocked(fieldKey) {
    return !!(state.fields[fieldKey] && state.fields[fieldKey].removable === false);
  }

  // ── Profile helpers (P3.1) ──────────────────────────────────────────────────

  function computeActiveEngines() {
    return state.profile ? state.profile.engines : [];
  }

  function computeRentingBL() {
    return state.profile ? state.profile.renting_business_line : 'generic';
  }

  function isFieldVisible(fieldKey) {
    return state.availableFields.indexOf(fieldKey) !== -1;
  }

  function isTemplateVisible(tplKey) {
    var tpl = state.sectionTemplates[tplKey];
    if (!tpl) return false;
    if (tpl.always_visible) return computeActiveEngines().indexOf('renting') !== -1;
    return tpl.rows.some(function (row) {
      return row.some(function (fieldKey) {
        return fieldKey && isFieldVisible(fieldKey);
      });
    });
  }

  function isEngineForced(key) {
    return !!(state.engineRequired && state.engineRequired.indexOf(key) !== -1);
  }

  function isAccountRequired(key) {
    return !!(state.profile && state.profile.account_required_fields &&
      state.profile.account_required_fields.indexOf(key) !== -1);
  }

  function templateDisplayTitle(tplKey, tpl) {
    var byKey = state.strings['tmpl_' + tplKey] || '';
    if (byKey) return byKey;
    return str('preset_' + tpl.title_preset, tpl.title_preset);
  }

  function engineLabel(e) {
    var fromKey = str('engine_' + e, '');
    if (fromKey) return fromKey;
    return str('group_' + e, e);
  }

  function rentingFamilyLabel(bl) {
    var fromKey = str('family_' + bl, '');
    if (fromKey) return fromKey;
    var groupMap = { vehicle: 'group_vehicles', boat: 'group_boats', accommodation: 'group_accommodation', generic: 'family_generic' };
    return str(groupMap[bl] || ('family_' + bl), bl);
  }

  function applyProfileUpdate(newPrefs, newProfile, newEngineRequired, availableFields) {
    if (newPrefs) {
      state.profilePreferences = newPrefs;
    }
    if (newProfile) { state.profile = newProfile; }
    if (newEngineRequired) { state.engineRequired = newEngineRequired; }
    if (availableFields) { state.availableFields = availableFields; }
  }

  function saveProfilePreferences(nextPrefs) {
    var ajaxUrl = str('_ajax_url', '');
    var nonce   = str('_nonce_profile_prefs', '');
    if (!ajaxUrl || !nonce) return;

    // Snapshot of current AUTHORITATIVE state taken BEFORE any mutation.
    // Handlers must NOT mutate state.profilePreferences before calling this.
    var snapshot = {
      profilePreferences: state.profilePreferences ? deepClone(state.profilePreferences) : null,
      profile:            state.profile            ? deepClone(state.profile)            : null,
      engineRequired:     state.engineRequired     ? state.engineRequired.slice()        : []
    };

    var $toolbar = $('.mbcf-profile-toolbar');
    $toolbar.find('input, select, button').prop('disabled', true);

    var seq = ++_profileReqSeq;

    $.ajax({
      url:    ajaxUrl,
      method: 'POST',
      data:   { action: 'mbcf_save_profile_prefs', nonce: nonce, prefs: JSON.stringify(nextPrefs) },
      success: function (resp) {
        if (seq !== _profileReqSeq) return; // stale: a newer request already owns state
        if (resp && resp.success && resp.data) {
          applyProfileUpdate(resp.data.prefs, resp.data.profile, resp.data.engine_required, resp.data.available_fields);
        } else {
          // Server returned an invalid/failed response: restore authoritative snapshot
          state.profilePreferences = snapshot.profilePreferences;
          state.profile            = snapshot.profile;
          state.engineRequired     = snapshot.engineRequired;
          announce(str('profile_unavailable', 'Profile detection unavailable'));
        }
        render();
      },
      error: function () {
        if (seq !== _profileReqSeq) return; // stale error
        state.profilePreferences = snapshot.profilePreferences;
        state.profile            = snapshot.profile;
        state.engineRequired     = snapshot.engineRequired;
        render();
        announce(str('profile_unavailable', 'Profile detection unavailable'));
      }
    });
  }

  function fieldsInForm() {
    var used = [];
    state.config.sections.forEach(function (s) {
      s.rows.forEach(function (r) {
        r.fields.forEach(function (k) { if (k) used.push(k); });
      });
    });
    return used;
  }

  function atomicGroupKeys(fieldKey) {
    var field = state.fields[fieldKey];
    var group = field && field.atomic_group ? field.atomic_group : '';
    if (!group) return [fieldKey];
    return Object.keys(state.fields).filter(function (key) {
      return state.fields[key] && state.fields[key].atomic_group === group;
    });
  }

  function normalizeAtomicSelection(selectedFields, allowedFields) {
    var allowed = {};
    (allowedFields || []).forEach(function (key) { allowed[key] = true; });
    var selected = [];
    (selectedFields || []).forEach(function (key) {
      if (selected.indexOf(key) === -1) selected.push(key);
    });

    var touchedGroups = {};
    selected.slice().forEach(function (key) {
      var field = state.fields[key];
      var group = field && field.atomic_group ? field.atomic_group : '';
      if (group) touchedGroups[group] = true;
    });

    Object.keys(touchedGroups).forEach(function (group) {
      var members = Object.keys(state.fields).filter(function (key) {
        return state.fields[key] && state.fields[key].atomic_group === group;
      });
      var allAllowed = members.length > 0 && members.every(function (key) { return !!allowed[key]; });
      selected = selected.filter(function (key) {
        return !(state.fields[key] && state.fields[key].atomic_group === group);
      });
      if (allAllowed) {
        members.forEach(function (key) {
          if (selected.indexOf(key) === -1) selected.push(key);
        });
      }
    });

    return selected;
  }

  function syncAtomicCheckboxes($scope, fieldKey, checked) {
    var members = atomicGroupKeys(fieldKey);
    if (members.length <= 1) return;
    members.forEach(function (key) {
      $scope.find('.mbcf-tpl-field-check[data-field="' + key + '"]').prop('checked', checked);
    });
  }

  function cleanupEmptyRows() {
    state.config.sections.forEach(function (section) {
      section.rows = section.rows.filter(function (row) {
        return row.fields.some(function (key) { return key !== null; });
      });
    });
  }

  function clearAtomicGroupsForKeys(keys) {
    var groups = {};
    (keys || []).forEach(function (key) {
      var field = state.fields[key];
      var group = field && field.atomic_group ? field.atomic_group : '';
      if (group) groups[group] = true;
    });
    if (!Object.keys(groups).length) return;

    state.config.sections.forEach(function (section) {
      section.rows.forEach(function (row) {
        for (var i = 0; i < row.fields.length; i++) {
          var key = row.fields[i];
          if (!key || !state.fields[key]) continue;
          var group = state.fields[key].atomic_group || '';
          if (group && groups[group]) row.fields[i] = null;
        }
      });
    });
    cleanupEmptyRows();
  }

  function getSectionById(id) {
    return state.config.sections.find(function (s) { return s.id === id; }) || null;
  }

  function getRowContext(rowId) {
    for (var i = 0; i < state.config.sections.length; i++) {
      var section = state.config.sections[i];
      for (var j = 0; j < section.rows.length; j++) {
        if (section.rows[j].id === rowId) {
          return { section: section, row: section.rows[j] };
        }
      }
    }
    return null;
  }

  function comparableConfig(value) {
    if (Array.isArray(value)) return value.map(comparableConfig);
    if (!value || typeof value !== 'object') return value;
    var ordered = {};
    Object.keys(value).sort().forEach(function (key) {
      var child = comparableConfig(value[key]);
      if (child === '' || (child && !Array.isArray(child) && typeof child === 'object' && !Object.keys(child).length)) return;
      ordered[key] = child;
    });
    return ordered;
  }

  function sectionChanges(section, config, index) {
    var fields = section.rows.flatMap(function (row) { return row.fields.filter(Boolean); });
    var overrides = {};
    var custom = {};
    fields.forEach(function (key) {
      if (config.field_overrides[key]) overrides[key] = config.field_overrides[key];
      if (config.custom_fields && config.custom_fields[key]) custom[key] = config.custom_fields[key];
    });
    return JSON.stringify(comparableConfig({ section: section, overrides: overrides, custom: custom, index: index }));
  }

  function syncInput() {
    $('#' + INPUT_ID).val(JSON.stringify(state.config));
    if (!savedConfig) return;

    var previous = new Map(savedConfig.sections.map(function (section, index) {
      return [section.id, sectionChanges(section, savedConfig, index)];
    }));
    var elements = new Map();
    $('#' + BUILDER_ID + ' .mbcf-section').each(function () { elements.set($(this).data('section-id'), this); });
    var dirty = state.config.sections.length !== savedConfig.sections.length;
    state.config.sections.forEach(function (section, index) {
      var isNew = !previous.has(section.id);
      var changed = isNew || previous.get(section.id) !== sectionChanges(section, state.config, index);
      dirty = dirty || changed;
      $(elements.get(section.id)).toggleClass('mbcf-section--dirty', changed)
        .find('.mbcf-section-new').prop('hidden', !isNew).end()
        .find('.mbcf-section-dirty').prop('hidden', !changed || isNew);
    });
    $('#mbcf-unsaved').prop('hidden', !dirty);
  }

  // ── Section title helpers ────────────────────────────────────────────────────

  function migrateTitle(raw) {
    if (raw && typeof raw === 'object' && raw.preset !== undefined) {
      raw.by_lang = normalizeLangMap(raw.by_lang);
      return raw;
    }
    var s = typeof raw === 'string' ? raw : '';
    if (CUSTOMER_DETAILS_STRINGS.indexOf(s) !== -1) {
      return { preset: 'customer_details', fallback: '', by_lang: {} };
    }
    return { preset: 'custom', fallback: s, by_lang: {} };
  }

  function resolvedTitle(section, lang) {
    var title = section.title;
    if (!title || typeof title === 'string') return title || '';
    if (!title.preset) return title.fallback || '';
    var override = title.by_lang && lang ? (title.by_lang[lang] || '') : '';
    if (override && override.trim()) return override;
    if (title.fallback && title.fallback.trim()) return title.fallback;
    if (title.preset !== 'custom') {
      var presetName = str('preset_' + title.preset, title.preset);
      if (presetName) return presetName;
    }
    return title.fallback || '';
  }

  function hasLocalizedText(value) {
    return typeof value === 'string' && value.trim() !== '';
  }

  function buildLanguagePills(byLang, prop) {
    return state.langs.map(function (lang) {
      var value = byLang[lang];
      if (prop && value) value = value[prop];
      var hasValue = hasLocalizedText(value);
      var status = hasValue ? str('translated', 'Translated') : str('not_translated', 'Not translated');
      var description = langFriendlyName(lang) + ' — ' + status;
      return '<span class="mbcf-lang-pill mbcf-lang-pill--' + (hasValue ? 'set' : 'empty') + '"'
        + ' title="' + escAttr(description) + '" aria-label="' + escAttr(description) + '">'
        + escHtml(langShortCode(lang)) + '</span>';
    }).join('');
  }

  function includeSavedLanguages(config) {
    function include(byLang, isField) {
      Object.keys(byLang || {}).forEach(function (lang) {
        var value = byLang[lang];
        var translated = isField
          ? value && (hasLocalizedText(value.label) || hasLocalizedText(value.placeholder))
          : hasLocalizedText(value);
        if (translated && /^[a-z]{2,3}(?:[-_][a-z0-9]+)*$/i.test(lang) && state.langs.indexOf(lang) === -1) {
          state.langs.push(lang);
        }
      });
    }

    config.sections.forEach(function (section) {
      include(section.title.by_lang);
      include(section.subtitle.by_lang);
    });
    Object.keys(config.field_overrides).forEach(function (key) {
      var override = config.field_overrides[key];
      if (override) include(override.by_lang, true);
    });
  }

  function isSectionTitleCustomized(section) {
    var title = section.title;
    if (!title || typeof title !== 'object') return false;
    if (title.preset === 'custom') return true;
    if (title.fallback && title.fallback.trim()) return true;
    if (title.by_lang) {
      var langs = Object.keys(title.by_lang);
      for (var i = 0; i < langs.length; i++) {
        var val = title.by_lang[langs[i]];
        if (val && val.trim && val.trim()) return true;
      }
    }
    return false;
  }

  function isSectionSubtitleSet(section) {
    var sub = section.subtitle;
    if (!sub || typeof sub !== 'object') return false;
    if (sub.fallback && sub.fallback.trim()) return true;
    if (sub.by_lang) {
      var keys = Object.keys(sub.by_lang);
      for (var i = 0; i < keys.length; i++) {
        var val = sub.by_lang[keys[i]];
        if (val && val.trim && val.trim()) return true;
      }
    }
    return false;
  }

  function resolvedSubtitle(section, lang) {
    var sub = section.subtitle;
    if (!sub || typeof sub !== 'object') return (typeof sub === 'string' ? sub : '');
    var override = sub.by_lang && lang ? (sub.by_lang[lang] || '') : '';
    if (override && override.trim()) return override;
    return sub.fallback || '';
  }

  function migrateSubtitle(raw) {
    if (raw && typeof raw === 'object' && raw.fallback !== undefined) {
      raw.by_lang = normalizeLangMap(raw.by_lang);
      return raw;
    }
    var s = typeof raw === 'string' ? raw : '';
    return { fallback: s, by_lang: {} };
  }

  function normalizeConfigShape(config) {
    if (!config.field_overrides || Array.isArray(config.field_overrides)) {
      config.field_overrides = {};
    }
    Object.keys(config.field_overrides).forEach(function (key) {
      var ov = config.field_overrides[key];
      if (ov && !ov.by_lang && (ov.label !== undefined || ov.placeholder !== undefined)) {
        var lang = state.defaultLang || '';
        var migrated = { required: ov.required, by_lang: {} };
        if (ov.label || ov.placeholder) {
          migrated.by_lang[lang] = { label: ov.label || '', placeholder: ov.placeholder || '' };
        }
        config.field_overrides[key] = migrated;
      }
      if (config.field_overrides[key]) {
        config.field_overrides[key].by_lang = normalizeLangMap(config.field_overrides[key].by_lang);
      }
    });
    config.sections.forEach(function (sec) {
      sec.title = migrateTitle(sec.title);
      sec.subtitle = migrateSubtitle(sec.subtitle);
    });
    return config;
  }

  function announce(message) {
    if (window.wp && wp.a11y && typeof wp.a11y.speak === 'function') {
      wp.a11y.speak(message);
    }
  }

  function showResetNotice() {
    var msg = str('reset_notice', 'Default form restored in the editor. Save changes to apply.');
    var $existing = $('.mbcf-reset-notice');
    if ($existing.length) {
      $existing.stop(true, true).show();
      $existing.find('p').text(msg);
      setTimeout(function () { $existing.fadeOut(400, function () { $existing.remove(); }); }, 4000);
      return;
    }
    var $notice = $('<div class="notice notice-success mbcf-reset-notice is-dismissible"><p>' + escHtml(msg) + '</p></div>');
    $('#' + BUILDER_ID).before($notice);
    setTimeout(function () { $notice.fadeOut(400, function () { $notice.remove(); }); }, 4000);
  }

  function resetToDefault() {
    if (!state.defaultConfig) return;
    var $trigger = $('#mbcf-reset-default');
    var opener   = $trigger.length ? $trigger[0] : null;
    MyBookingAdminModal.confirm({
      title:       str('reset_default', 'Reset to default'),
      message:     str('reset_confirm', 'Restore the default checkout form? Unsaved builder changes will be replaced.'),
      confirmText: str('reset_default', 'Reset to default'),
      variant:     'danger',
      opener:      opener
    }).then(function (confirmed) {
      if (!confirmed) return;
      state.config = normalizeConfigShape(deepClone(state.defaultConfig));
      fieldEditors.clear();
      sectionEditors.clear();
      collapsedSections.clear();
      loadCustomFields();
      syncInput();
      render();
      showResetNotice();
      announce(str('reset_notice', 'Default form restored in the editor. Save changes to apply.'));
    });
  }

  // ── Override utilities (by_lang structure) ──────────────────────────────────

  function ensureOverride(key) {
    if (!state.config.field_overrides[key]) {
      state.config.field_overrides[key] = { by_lang: {} };
    }
    var ov = state.config.field_overrides[key];
    if (!ov.by_lang && (ov.label !== undefined || ov.placeholder !== undefined)) {
      var lang = state.defaultLang || '';
      var migrated = { required: ov.required, by_lang: {} };
      if (ov.label || ov.placeholder) {
        migrated.by_lang[lang] = {
          label:       ov.label       || '',
          placeholder: ov.placeholder || ''
        };
      }
      state.config.field_overrides[key] = migrated;
    }
    state.config.field_overrides[key].by_lang = normalizeLangMap(state.config.field_overrides[key].by_lang);
    return state.config.field_overrides[key];
  }

  function ensureByLang(key, lang) {
    var ov = ensureOverride(key);
    if (!ov.by_lang[lang]) {
      ov.by_lang[lang] = { label: '', placeholder: '' };
    }
    return ov.by_lang[lang];
  }

  function hasOverrideText(key, prop) {
    var ov = state.config.field_overrides[key];
    if (!ov || !ov.by_lang) return false;
    var langs = Object.keys(ov.by_lang);
    for (var i = 0; i < langs.length; i++) {
      if (ov.by_lang[langs[i]] && hasLocalizedText(ov.by_lang[langs[i]][prop])) return true;
    }
    return false;
  }

  // ── Mutations ───────────────────────────────────────────────────────────────

  function sectionHasLockedFields(section) {
    return section.rows.some(function (r) {
      return r.fields.some(function (k) { return k && isLocked(k); });
    });
  }

  function removeSection(sectionId, opener) {
    var section = getSectionById(sectionId);
    if (!section) return;
    if (sectionHasLockedFields(section)) return;
    MyBookingAdminModal.confirm({
      title:       str('remove_section', 'Remove section'),
      message:     str('remove_section_confirm', 'Remove this section? Its fields will become available again in Section templates. Changes will not be saved until you click Save Changes.'),
      confirmText: str('remove_section', 'Remove section'),
      variant:     'danger',
      opener:      opener || null
    }).then(function (confirmed) {
      if (!confirmed) return;
      var removedKeys = [];
      section.rows.forEach(function (row) {
        row.fields.forEach(function (key) { if (key) removedKeys.push(key); });
      });
      state.config.sections = state.config.sections.filter(function (s) { return s.id !== sectionId; });
      clearAtomicGroupsForKeys(removedKeys);
      render();
      var $sections = $('#mbcf-sections');
      var $last = $sections.children('.mbcf-section').last();
      if ($last.length) {
        $last.find('.mbcf-section-card__remove-btn, .mbcf-section-card__handle').first().focus();
      } else {
        var $sidebar = $('#' + BUILDER_ID).find('.mbcf-builder-sidebar');
        var $quickAdd = $sidebar.find('.mbcf-tpl-quick-add:not(:disabled)').first();
        if ($quickAdd.length) { $quickAdd.focus(); }
        else { $sidebar.find('.mbcf-tpl-configure-btn').first().focus(); }
      }
      announce(str('section_removed', 'Section removed.'));
    });
  }

  function addRow(sectionId, layout) {
    var section = getSectionById(sectionId);
    if (!section) return;
    var columns = ROW_COLUMNS[layout];
    if (!Number.isInteger(columns)) return;
    var slots = Array(columns).fill(null);
    section.rows.push({ id: uuid(), layout: layout, fields: slots });
    render();
  }

  function removeRow(rowId) {
    var ctx = getRowContext(rowId);
    if (!ctx) return;
    var hasLocked = ctx.row.fields.some(function (k) { return k && isLocked(k); });
    if (hasLocked) {
      // eslint-disable-next-line no-alert
      alert(str('cannot_remove_row', 'This row contains required fields and cannot be removed.'));
      return;
    }
    var removedKeys = ctx.row.fields.filter(function (key) { return !!key; });
    ctx.section.rows = ctx.section.rows.filter(function (r) { return r.id !== rowId; });
    clearAtomicGroupsForKeys(removedKeys);
    render();
  }

  function removeFieldFromSlot(rowId, slotIndex) {
    var ctx = getRowContext(rowId);
    if (!ctx) return;
    var key = ctx.row.fields[slotIndex];
    if (!key) return;
    if (isLocked(key)) {
      // eslint-disable-next-line no-alert
      alert(str('cannot_remove_field', 'This field is required and cannot be removed.'));
      return;
    }
    var atomicMembers = atomicGroupKeys(key);
    if (atomicMembers.length > 1) {
      clearAtomicGroupsForKeys([key]);
    } else {
      ctx.row.fields[slotIndex] = null;
    }
    render();
  }

  function moveFieldBetweenSlots(sourceRowId, sourceSlotIndex, targetRowId, targetSlotIndex) {
    var source = getRowContext(sourceRowId);
    var target = getRowContext(targetRowId);
    if (!source || !target || !Number.isInteger(sourceSlotIndex) || !Number.isInteger(targetSlotIndex)) return;
    if (sourceSlotIndex < 0 || sourceSlotIndex >= source.row.fields.length
      || targetSlotIndex < 0 || targetSlotIndex >= target.row.fields.length) return;

    var fieldKey = source.row.fields[sourceSlotIndex];
    if (!fieldKey) return;

    // A move into an occupied slot swaps positions, including fixed fields.
    source.row.fields[sourceSlotIndex] = target.row.fields[targetSlotIndex] || null;
    target.row.fields[targetSlotIndex] = fieldKey;
    render();
  }

  function sectionPrimaryLanguage() {
    return state.langs.find(function (locale) { return locale === 'es_ES'; })
      || state.langs.find(function (locale) { return langShortCode(locale) === 'es'; })
      || state.defaultLang;
  }

  function sectionTextByLanguage(text, lang) {
    var override = (text.by_lang || {})[lang];
    if (hasLocalizedText(override)) return override;
    return lang === sectionPrimaryLanguage() ? text.fallback || '' : '';
  }

  function setSectionText(sectionId, type, lang, value) {
    var section = getSectionById(sectionId);
    if (!section) return;
    var text = section[type];
    if (lang === sectionPrimaryLanguage()) {
      // The primary editor also supplies the existing fallback for untranslated locales.
      text.fallback = value;
      delete text.by_lang[lang];
    } else if (hasLocalizedText(value)) {
      text.by_lang[lang] = value;
    } else {
      delete text.by_lang[lang];
    }
    syncInput();
  }

  function reorderSections(newOrder) {
    var map = {};
    state.config.sections.forEach(function (s) { map[s.id] = s; });
    var reordered = newOrder.map(function (id) { return map[id]; }).filter(Boolean);
    if (reordered.length === state.config.sections.length) {
      state.config.sections = reordered;
      window.setTimeout(render, 0);
    }
  }

  function reorderRows(sectionId, newOrder) {
    var section = getSectionById(sectionId);
    if (!section) return;
    var map = {};
    section.rows.forEach(function (r) { map[r.id] = r; });
    var reordered = newOrder.map(function (id) { return map[id]; }).filter(Boolean);
    if (reordered.length === section.rows.length) {
      section.rows = reordered;
      syncInput();
    }
  }

  // ── Section template insertion ───────────────────────────────────────────────

  function visibleTemplateFields(templateKey) {
    var tpl = state.sectionTemplates[templateKey];
    if (!tpl) return [];
    var result = [];
    tpl.rows.forEach(function (row) {
      row.forEach(function (k) {
        if (k && state.fields[k] && isFieldVisible(k)) result.push(k);
      });
    });
    return result;
  }

  function templateFieldsInForm(templateKey) {
    var keys   = visibleTemplateFields(templateKey);
    var inForm = fieldsInForm();
    return keys.filter(function (k) { return inForm.indexOf(k) !== -1; });
  }

  function templateAvailableFields(templateKey) {
    var keys   = visibleTemplateFields(templateKey);
    var inForm = fieldsInForm();
    return keys.filter(function (k) { return inForm.indexOf(k) === -1; });
  }

  function existingTemplateSection(templateKey) {
    var preset = state.sectionTemplates[templateKey].title_preset;
    return state.config.sections.find(function (section) {
      return section.title.preset === preset;
    });
  }

  function insertSectionFromPlan(options) {
    var allowedFields  = options.allowedFields;
    var selectedFields = options.selectedFields;
    var rows           = options.rows;
    var title          = options.title;
    var uniqueSelected = [];
    var fieldCatalog   = state.fields;
    for (var si = 0; si < selectedFields.length; si++) {
      var sk = selectedFields[si];
      if (uniqueSelected.indexOf(sk) !== -1) { return; }
      if (allowedFields.indexOf(sk) === -1)  { return; }
      if (!fieldCatalog[sk])                 { return; }
      uniqueSelected.push(sk);
    }

    if (uniqueSelected.length === 0) { return; }

    var snapshot = deepClone(state.config);

    try {
      state.config.sections.forEach(function (section) {
        section.rows = section.rows.filter(function (row) {
          var movingFields = row.fields.some(function (key) { return uniqueSelected.indexOf(key) !== -1; });
          if (!movingFields) return true;
          row.fields = row.fields.map(function (key) { return uniqueSelected.indexOf(key) !== -1 ? null : key; });
          return row.fields.some(function (key) { return key !== null; });
        });
      });

      var newSection = {
        id:       uuid(),
        title:    title,
        subtitle: { fallback: '', by_lang: {} },
        rows:     rows
      };

      state.config.sections.push(newSection);

      var allInForm = fieldsInForm();
      var seen = {};
      for (var di = 0; di < allInForm.length; di++) {
        if (seen[allInForm[di]]) {
          state.config = snapshot;
          return;
        }
        seen[allInForm[di]] = true;
      }

      state.templatesOpen = false;
      syncInput();
      render();

      var $newSec = $('[data-section-id="' + newSection.id + '"]');
      if ($newSec.length) {
        $newSec.find('.mbcf-section-title-edit-btn').focus();
      }
      announce(str('section_added', 'Section added.'));

    } catch (e) {
      state.config = snapshot;
      if (window.console && console.error) {
        console.error('[mbcf] insertSectionFromPlan error:', e);
      }
    }
  }

  function insertSectionTemplate(templateKey, selectedFields) {
    var tpl = state.sectionTemplates[templateKey];
    if (!tpl) { return; }

    var tplVisibleKeys = visibleTemplateFields(templateKey);
    selectedFields = normalizeAtomicSelection(selectedFields.filter(function (key) {
      return tplVisibleKeys.indexOf(key) !== -1;
    }), tplVisibleKeys);

    var existing = existingTemplateSection(templateKey);
    if (existing) {
      var available = templateAvailableFields(templateKey);
      var current = existing.rows.flatMap(function (row) { return row.fields; });
      var additions = selectedFields.filter(function (key) {
        return available.indexOf(key) !== -1 && atomicGroupKeys(key).every(function (member) {
          return available.indexOf(member) !== -1 || current.indexOf(member) !== -1;
        });
      });
      if (!additions.length) return;

      appendFields(existing, additions);
      collapsedSections.delete(existing.id);
      syncInput();
      render();
      $('[data-section-id="' + existing.id + '"] .mbcf-add-field').focus();
      return;
    }

    var newRows = [];
    tpl.rows.forEach(function (catalogRow) {
      var picked = catalogRow.filter(function (k) {
        return k && isFieldVisible(k) && selectedFields.indexOf(k) !== -1;
      });
      if (picked.length === 0) { return; }
      newRows.push({ id: uuid(), layout: picked.length + 'col', fields: picked });
    });

    insertSectionFromPlan({
      allowedFields:   tplVisibleKeys,
      selectedFields:  selectedFields,
      rows:            newRows,
      title:           { preset: tpl.title_preset, fallback: '', by_lang: {} }
    });
  }

  function confirmAndInsertSection(selectedFields, insertFn, ctaEl) {
    var inForm = fieldsInForm();
    var hasConflict = selectedFields.some(function (k) { return inForm.indexOf(k) !== -1; });
    if (hasConflict) {
      MyBookingAdminModal.confirm({
        title:       str('move_selected_fields', 'Move selected fields'),
        message:     str('move_selected_confirm', 'Some selected fields are already in the form. They will be moved to the new section. Continue?'),
        confirmText: str('add_section', '+ Add section'),
        variant:     'default',
        opener:      ctaEl || null
      }).then(function (confirmed) { if (!confirmed) return; insertFn(); });
    } else {
      insertFn();
    }
  }

  function openTemplateConfigurator(templateKey) {
    var $b = $('#' + BUILDER_ID);
    $b.find('.mbcf-tpl-configurator').each(function () {
      if ($(this).data('tpl') !== templateKey) {
        $(this).hide();
        var $btn = $b.find('.mbcf-tpl-configure-btn[data-tpl="' + $(this).data('tpl') + '"]');
        $btn.attr('aria-expanded', 'false');
      }
    });
    var $panel = $b.find('.mbcf-tpl-configurator[data-tpl="' + templateKey + '"]');
    var $configBtn = $b.find('.mbcf-tpl-configure-btn[data-tpl="' + templateKey + '"]');
    $panel.show();
    $configBtn.attr('aria-expanded', 'true');
  }

  // ── Rendering ───────────────────────────────────────────────────────────────

  function fieldDisplayLabel(key) {
    if (!state.fields[key]) return key;
    if (key === 'number_of_adults' && computeRentingBL() === 'vehicle') {
      return str('field_number_of_people', 'Number of people');
    }
    return state.fields[key].label || key;
  }

  function renderFieldTranslationTags(key) {
    var override = state.config.field_overrides[key] || {};
    var byLang = override.by_lang || {};
    var tags = '';
    if (hasOverrideText(key, 'label')) {
      tags += '<span class="mbcf-slot-tag mbcf-slot-tag--label">'
        + escHtml(str('tag_label', 'Label')) + buildLanguagePills(byLang, 'label') + '</span>';
    }
    if (hasOverrideText(key, 'placeholder')) {
      tags += '<span class="mbcf-slot-tag mbcf-slot-tag--placeholder">'
        + escHtml(str('tag_placeholder', 'PH')) + buildLanguagePills(byLang, 'placeholder') + '</span>';
    }
    return tags;
  }

  function refreshFieldTranslationTags($input, key) {
    var $row = $input.closest('.mbcf-row');
    var $tags = $row.find('.mbcf-slot--filled').filter(function () {
      return $(this).data('field') === key;
    }).children('.mbcf-slot-tags');
    var override = state.config.field_overrides[key] || {};
    $input.closest('.mbcf-field-settings').find('.mbcf-lang-tab').each(function () {
      $(this).toggleClass('mbcf-lang-tab--translated', fieldHasTranslation((override.by_lang || {})[$(this).data('lang')]));
    });
    $tags.children('.mbcf-slot-tag--label, .mbcf-slot-tag--placeholder').remove();
    $tags.prepend(renderFieldTranslationTags(key));
    $tags.toggle($tags.children().length > 0);
  }

  function fieldHasTranslation(values) {
    return !!values && (hasLocalizedText(values.label) || hasLocalizedText(values.placeholder));
  }

  function renderLocTextEditor(section, type, localizedText, labelStr, getPlaceholder) {
    var primaryLang = sectionPrimaryLanguage();
    var langsToRender = [primaryLang].concat(state.langs.filter(function (locale) { return locale !== primaryLang; }));
    var editorState = sectionEditors.get(section.id) || {};
    var activeLang = editorState[type] || primaryLang;
    var primaryValue = sectionTextByLanguage(localizedText, primaryLang);

    var editorId = 'mbcf-section-' + type + '-editor-' + section.id;

    var html = '<div class="mbcf-section-text-editor mbcf-section-' + type + '-editor" id="' + escAttr(editorId) + '"'
      + (editorState[type] === undefined ? ' hidden' : '') + '>';

    if (langsToRender.length > 1) {
      html += '<div class="mbcf-lang-tabs">';
      langsToRender.forEach(function (lang) {
        var isActive = (lang === activeLang);
        html += '<button type="button"'
          + ' class="mbcf-section-' + type + '-tab mbcf-lang-tab'
          + (isActive ? ' mbcf-lang-tab--active' : '')
          + (hasLocalizedText(sectionTextByLanguage(localizedText, lang)) ? ' mbcf-lang-tab--translated' : '') + '"'
          + ' aria-pressed="' + isActive + '" data-section-' + type + '="' + escAttr(section.id) + '" data-lang="' + escAttr(lang) + '"'
          + ' title="' + escAttr(lang) + '">'
          + escHtml(langFriendlyName(lang))
          + '</button>';
      });
      html += '</div>';
    }

    var defaultPlaceholder = getPlaceholder();
    langsToRender.forEach(function (lang) {
      var isActive = lang === activeLang;
      var value = sectionTextByLanguage(localizedText, lang);
      var placeholder = lang !== primaryLang && hasLocalizedText(primaryValue) ? primaryValue : defaultPlaceholder;
      var languageName = langFriendlyName(lang);

      html += '<div class="mbcf-section-' + type + '-content mbcf-lang-content' + (isActive ? ' mbcf-lang-content--active' : '') + '"'
        + ' data-section-' + type + '="' + escAttr(section.id) + '" data-lang="' + escAttr(lang) + '">'
        + '<label class="mbcf-section-text-editor__field">'
          + '<span>' + escHtml(labelStr) + (languageName ? ' · ' + escHtml(languageName) : '') + '</span>'
          + '<input type="text" class="mbcf-section-text-editor__input"'
            + ' data-section="' + escAttr(section.id) + '" data-lang="' + escAttr(lang) + '"'
            + ' data-default-placeholder="' + escAttr(defaultPlaceholder) + '"'
            + ' value="' + escAttr(value) + '" placeholder="' + escAttr(placeholder) + '" />'
        + '</label>'
        + '</div>';
    });

    html += '<div class="mbcf-section-text-editor__actions">'
      + '<button type="button"'
        + ' class="mbcf-section-' + type + '-editor-close button button-small"'
        + ' data-section="' + escAttr(section.id) + '"'
        + ' data-editor-type="' + escAttr(type) + '">'
        + str('field_settings_done', '&#10003; Done') + '</button>'
      + '</div>'
      + '</div>';

    return html;
  }

  function renderSectionTitleEditor(section) {
    var title = (section.title && typeof section.title === 'object')
      ? section.title
      : { preset: 'custom', fallback: (section.title || ''), by_lang: {} };
    var isCustom = (title.preset === 'custom');
    return renderLocTextEditor(section, 'title', title, str('section_title_label', 'Title'), function () {
      return isCustom ? '' : str('preset_' + title.preset, title.preset);
    });
  }

  function renderSectionSubtitleEditor(section) {
    var sub = (section.subtitle && typeof section.subtitle === 'object')
      ? section.subtitle
      : { fallback: (typeof section.subtitle === 'string' ? section.subtitle : ''), by_lang: {} };
    return renderLocTextEditor(section, 'subtitle', sub, str('section_subtitle_ph', 'Subtitle (optional)'), function () {
      return '';
    });
  }

  function renderProfileToolbar() {
    var prefs     = state.profilePreferences || { mode: 'auto' };
    var mode      = prefs.mode || 'auto';
    var showAll   = !!(prefs.show_all);
    var p         = state.profile;
    var noProfile = !p || p.source === 'fallback';

    var html = '<details class="mbcf-sidebar-panel mbcf-profile-toolbar"' + (state.profileOpen ? ' open' : '') + '>'
      + '<summary>'
        + '<span class="mbcf-profile-title mbcf-sidebar-panel__title">'
          + escHtml(str('profile_business_profile', 'Business profile'))
          + '<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>'
        + '</span>'
        + '<span class="mbcf-profile-badges">'
          + '<span class="mbcf-pill mbcf-profile-dev">' + escHtml(str('development_only', 'Development only')) + '</span>';
    computeActiveEngines().forEach(function (engine) {
      var name = engineLabel(engine);
      if (engine === 'renting') name += ' · ' + rentingFamilyLabel(computeRentingBL());
      html += '<span class="mbcf-pill mbcf-profile-badge">' + escHtml(name) + '</span>';
    });
    if (mode === 'manual') {
      html += '<span class="mbcf-pill mbcf-profile-badge">' + escHtml(str('profile_manual', 'Manual override')) + '</span>';
    }
    html += '</span></summary><div class="mbcf-profile-body">';

    // Mode selector (2 radios only — show_all is a separate checkbox)
    html += '<div class="mbcf-profile-mode">';
    [
      { value: 'auto',   key: 'profile_auto',   fb: 'Automatic (MyBooking API)' },
      { value: 'manual', key: 'profile_manual',  fb: 'Manual override'           }
    ].forEach(function (opt) {
      html += '<label class="mbcf-profile-mode-opt">'
        + '<input type="radio" name="mbcf-profile-mode" class="mbcf-profile-mode-radio"'
          + ' value="' + escAttr(opt.value) + '"'
          + (mode === opt.value ? ' checked' : '')
          + ' /> '
        + escHtml(str(opt.key, opt.fb))
        + '</label>';
    });
    html += '</div>';

    // show_all: independent checkbox (not a mode)
    html += '<div class="mbcf-profile-show-all-row">'
      + '<label class="mbcf-profile-mode-opt">'
        + '<input type="checkbox" class="mbcf-profile-show-all-check"'
          + (showAll ? ' checked' : '')
          + ' /> '
        + escHtml(str('profile_show_all', 'Show all MyBooking fields'))
      + '</label>'
    + '</div>';

    if (mode === 'auto') {
      if (noProfile) {
        html += '<div class="mbcf-profile-unavailable">' + escHtml(str('profile_unavailable', 'Profile detection unavailable')) + '</div>';
      }
      html += '<div class="mbcf-profile-toolbar-actions">'
        + '<button type="button" class="mbcf-profile-refresh button button-small">'
        + escHtml(str('profile_refresh', 'Refresh profile')) + '</button></div>';
    }

    // Manual: engine checkboxes + renting business line select
    if (mode === 'manual') {
      var manualEngines = prefs.engines || [];
      var manualBL      = prefs.renting_business_line || 'generic';
      var hasRenting    = manualEngines.indexOf('renting') !== -1;

      html += '<div class="mbcf-profile-manual">';
      html += '<fieldset class="mbcf-profile-manual-engines"><legend>'
        + escHtml(str('profile_engines', 'Engines')) + '</legend>';
      [
        { value: 'renting',    key: 'engine_renting',   fb: 'Renting'    },
        { value: 'activities', key: 'group_activities',  fb: 'Activities' }
      ].forEach(function (eng) {
        html += '<label class="mbcf-profile-manual-engine">'
          + '<input type="checkbox" class="mbcf-profile-engine-check"'
            + ' value="' + escAttr(eng.value) + '"'
            + (manualEngines.indexOf(eng.value) !== -1 ? ' checked' : '')
            + ' /> '
          + escHtml(str(eng.key, eng.fb))
          + '</label>';
      });
      html += '</fieldset>';

      if (hasRenting) {
        html += '<div class="mbcf-profile-manual-bl">'
          + '<label class="mbcf-profile-manual-bl-label" for="mbcf-profile-family">'
            + escHtml(str('profile_renting_family', 'Renting family'))
          + '</label>'
          + '<select id="mbcf-profile-family" class="mbcf-profile-bl-select">';
        [
          { value: 'generic',       key: 'family_generic',       fb: 'Generic renting'  },
          { value: 'vehicle',       key: 'group_vehicles',       fb: 'Vehicles'          },
          { value: 'boat',          key: 'group_boats',          fb: 'Boats / skipper'   },
          { value: 'accommodation', key: 'group_accommodation',  fb: 'Accommodation'     }
        ].forEach(function (opt) {
          html += '<option value="' + escAttr(opt.value) + '"'
            + (manualBL === opt.value ? ' selected' : '')
            + '>' + escHtml(str(opt.key, opt.fb)) + '</option>';
        });
        html += '</select></div>';
      }
      html += '</div>';
    }

    html += '</div></details>';
    return html;
  }

  function renderFieldEditor(key, rowId) {
      var locked = isLocked(key);
      var f = state.fields[key];
      var override = state.config.field_overrides[key] || {};
      var byLang = override.by_lang || {};
      var typeBadges = '';
      if (f.type === 'date') typeBadges += '<span class="mbcf-badge mbcf-badge--date">' + escHtml(str('badge_date', 'date')) + '</span>';
      if (f.has_intl_tel) typeBadges += '<span class="mbcf-badge mbcf-badge--tel">' + escHtml(str('badge_tel', 'tel')) + '</span>';
      if (f.special) typeBadges += '<span class="mbcf-badge mbcf-badge--special" aria-hidden="true">&#9670;</span>';

      var forcedByEngine  = isEngineForced(key);
      var forcedByAccount = isAccountRequired(key);
      var forcedRequired  = locked || forcedByEngine || forcedByAccount;
      var savedRequired   = (override.required !== undefined) ? override.required : (f.required || false);
      var currentRequired = forcedRequired ? true : savedRequired;

      if (locked) {
        typeBadges += '<span class="mbcf-badge mbcf-badge--required-forced">'
          + escHtml(str('badge_fixed', 'Fixed field')) + '</span>';
      } else if (forcedByAccount) {
        typeBadges += '<span class="mbcf-badge mbcf-badge--required-forced">'
          + escHtml(str('badge_required_by_account', 'Required by account')) + '</span>';
      } else if (forcedByEngine) {
        typeBadges += '<span class="mbcf-badge mbcf-badge--required-forced">'
          + escHtml(str('badge_required_when_shown', 'Required if shown')) + '</span>';
      }
      var activeLang = fieldEditors.get(key) || state.defaultLang || (state.langs.length ? state.langs[0] : '');
      var langsToRender = state.langs.length ? state.langs : (activeLang ? [activeLang] : ['']);

      var tabsHtml = '';
      if (langsToRender.length > 1) {
        tabsHtml = '<div class="mbcf-lang-tabs">';
        langsToRender.forEach(function (lang) {
          var isActive = (lang === activeLang);
          tabsHtml += '<button type="button"'
            + ' class="mbcf-lang-tab' + (isActive ? ' mbcf-lang-tab--active' : '')
            + (fieldHasTranslation(byLang[lang]) ? ' mbcf-lang-tab--translated' : '') + '"'
            + ' aria-pressed="' + isActive + '" data-field="' + escAttr(key) + '" data-lang="' + escAttr(lang) + '"'
            + ' title="' + escAttr(lang) + '">'
            + escHtml(langFriendlyName(lang))
            + '</button>';
        });
        tabsHtml += '</div>';
      }

      var langContentsHtml = '';
      langsToRender.forEach(function (lang) {
        var lv = byLang[lang] || { label: '', placeholder: '' };
        var isActive = (lang === activeLang);
        langContentsHtml += '<div class="mbcf-lang-content' + (isActive ? ' mbcf-lang-content--active' : '') + '"'
          + ' data-field="' + escAttr(key) + '" data-lang="' + escAttr(lang) + '">'
          + '<div class="mbcf-field-settings-row">'
            + '<label class="mbcf-field-settings-label">'
            + escHtml(str('field_label', 'Label'))
            + '<input type="text" class="mbcf-field-label-override"'
              + ' data-field="' + escAttr(key) + '" data-lang="' + escAttr(lang) + '"'
              + ' value="' + escAttr(lv.label || '') + '"'
              + ' placeholder="' + escAttr(fieldDisplayLabel(key)) + '" /></label>'
          + '</div>'
          + '<div class="mbcf-field-settings-row">'
            + '<label class="mbcf-field-settings-label">'
            + escHtml(str('field_placeholder', 'Placeholder'))
            + '<input type="text" class="mbcf-field-placeholder-override"'
              + ' data-field="' + escAttr(key) + '" data-lang="' + escAttr(lang) + '"'
              + ' value="' + escAttr(lv.placeholder || '') + '"'
              + ' placeholder="' + escAttr(
                  key === 'number_of_adults' && computeRentingBL() === 'vehicle'
                    ? fieldDisplayLabel(key)
                    : (f.placeholder || '')
                ) + '" /></label>'
          + '</div>'
          + '</div>';
      });

      var requiredCheckHtml = '';
      if (!locked) {
        var checkDisabled = forcedByEngine || forcedByAccount;
        requiredCheckHtml = '<div class="mbcf-field-settings-row mbcf-field-settings-row--check">'
          + '<label>'
            + '<input type="checkbox" class="mbcf-field-required-override"'
              + ' data-field="' + escAttr(key) + '"'
              + (currentRequired ? ' checked' : '')
              + (checkDisabled ? ' disabled' : '')
              + ' />'
            + ' ' + str('field_required_label', 'Required field');
        if (checkDisabled) {
          // Precedence: account > engine (matches badge order above).
          var forcedNote = forcedByAccount
            ? str('badge_required_by_account', 'Required by account')
            : str('badge_required_when_shown', 'Required if shown');
          requiredCheckHtml += ' <em class="mbcf-forced-note">(' + escHtml(forcedNote) + ')</em>';
        }
        requiredCheckHtml += '</label></div>';
      }

      return '<div class="mbcf-field-settings" id="mbcf-field-editor-' + escAttr(rowId + '-' + key) + '"'
        + ' data-editor-for="' + escAttr(key) + '" draggable="false"' + (fieldEditors.has(key) ? '' : ' hidden') + '>'
        + '<div class="mbcf-field-settings-heading"><strong>' + escHtml(fieldDisplayLabel(key)) + '</strong>' + typeBadges + '</div>'
        + tabsHtml
        + langContentsHtml
        + requiredCheckHtml
        + (f.custom ? '<button type="button" class="mbcf-edit-meta button-link" data-field="' + escAttr(key) + '">'
          + escHtml(str('meta_edit', 'Edit custom field')) + '</button>' : '')
        + '<div class="mbcf-field-settings-row mbcf-field-settings-row--actions">'
          + '<button type="button" class="mbcf-field-settings-close button button-small">'
            + str('field_settings_done', '&#10003; Done') + '</button>'
        + '</div>'
        + '</div>';
  }

  function renderSlot(row, slotIndex) {
    var key = row.fields[slotIndex];
    if (key && state.fields[key]) {
      var locked = isLocked(key);
      var isOpen = fieldEditors.has(key);
      var removeFieldLabel = str('remove_field', 'Remove field');
      var removeBtn = locked
        ? '<span class="mbcf-locked dashicons dashicons-lock" title="' + escAttr(str('badge_fixed', 'Fixed field')) + '"></span>'
        : '<button type="button" class="mbcf-remove-field button-link"'
            + ' data-row="' + escAttr(row.id) + '" data-slot="' + slotIndex + '"'
            + ' title="' + escAttr(removeFieldLabel) + '" aria-label="' + escAttr(removeFieldLabel) + '">'
            + '<span class="dashicons dashicons-trash" aria-hidden="true"></span></button>';
      var tags = renderFieldTranslationTags(key);

      return '<div class="mbcf-slot mbcf-slot--filled' + (isOpen ? ' mbcf-slot--settings-open' : '') + '" draggable="' + !isOpen + '"'
        + ' data-row="' + row.id + '" data-slot="' + slotIndex + '" data-field="' + escAttr(key) + '">'
        + '<div class="mbcf-slot-header">'
          + '<span class="mbcf-drag-handle dashicons dashicons-move"></span>'
          + '<span class="mbcf-field-label' + (locked ? ' mbcf-field-label--locked' : '') + '">'
            + escHtml(fieldDisplayLabel(key))
          + '</span>'
          + '<span class="mbcf-field-tools">'
            + '<button type="button" class="mbcf-field-settings-btn button-link"'
            + ' data-field="' + escAttr(key) + '" aria-expanded="' + isOpen + '"'
            + ' aria-controls="mbcf-field-editor-' + escAttr(row.id + '-' + key) + '"'
            + ' title="' + escAttr(str('field_settings', 'Field settings')) + '"'
            + ' aria-label="' + escAttr(str('field_settings', 'Field settings') + ' — ' + fieldDisplayLabel(key)) + '">'
            + '<span class="dashicons dashicons-edit" aria-hidden="true"></span></button>'
            + removeBtn + '</span>'
        + '</div>'
        + '<div class="mbcf-slot-tags"' + (tags ? '' : ' style="display:none"') + '>' + tags + '</div>'
        + '</div>';
    }

    return '<div class="mbcf-slot mbcf-slot--empty"'
      + ' data-row="' + row.id + '" data-slot="' + slotIndex + '">'
      + '<span class="mbcf-slot-hint">' + str('drop_here', 'Drop field here') + '</span>'
      + '</div>';
  }

  function renderRow(row) {
    var slots = row.fields.map(function (key, index) { return renderSlot(row, index); }).join('');
    var editors = row.fields.filter(function (key) { return key && state.fields[key]; }).map(function (key) {
      return renderFieldEditor(key, row.id);
    }).join('');
    var locked = row.fields.some(function (key) { return key && isLocked(key); });
    var removeLabel = escAttr(str('remove_row', 'Remove row'));
    return '<div class="mbcf-row mbcf-row--' + escAttr(row.layout) + '" data-row-id="' + escAttr(row.id) + '">'
      + '<div class="mbcf-row-tools">'
        + '<span class="mbcf-row-handle dashicons dashicons-menu" title="' + escAttr(str('drag_reorder', 'Drag to reorder')) + '"></span>'
        + (locked ? '' : '<button type="button" class="mbcf-remove-row button-link" data-row="' + escAttr(row.id) + '"'
          + ' title="' + removeLabel + '" aria-label="' + removeLabel + '">'
          + '<span class="dashicons dashicons-trash" aria-hidden="true"></span></button>')
      + '</div>'
      + '<div class="mbcf-row-main">'
        + '<div class="mbcf-row-slots mbcf-row-slots--' + escAttr(row.layout) + '">' + slots + '</div>'
        + '<div class="mbcf-row-editors">' + editors + '</div>'
      + '</div></div>';
  }

  function renderSectionTextCard(section, type, expanded) {
    var isTitle = type === 'title';
    var text = isTitle ? resolvedTitle(section, state.defaultLang) : resolvedSubtitle(section, state.defaultLang);
    var isCustomized = isTitle ? isSectionTitleCustomized(section) : isSectionSubtitleSet(section);
    var isEmptySubtitle = !isTitle && !isCustomized;
    var editorId = 'mbcf-section-' + type + '-editor-' + section.id;
    var editLabel = isTitle
      ? str('edit_section_title', 'Edit section title')
      : str('edit_section_subtitle', 'Edit section subtitle');
    var subtitlePlaceholder = str('section_subtitle_ph', 'Subtitle (optional)');
    var button = '<button type="button" class="mbcf-section-' + type + '-edit-btn button-link'
      + (isEmptySubtitle ? ' mbcf-section-subtitle-add' : '') + '"'
      + ' data-section="' + escAttr(section.id) + '"'
      + ' aria-label="' + escAttr(editLabel) + '" aria-expanded="' + !!expanded + '"'
      + ' aria-controls="' + escAttr(editorId) + '">'
      + (isEmptySubtitle ? '<span class="mbcf-section-card__text mbcf-section-card__text--muted">'
          + escHtml(subtitlePlaceholder) + '</span> ' : '')
      + '<span class="dashicons dashicons-edit" aria-hidden="true"></span></button>';
    var localized = section[type];
    var primaryLang = sectionPrimaryLanguage();
    var byLang = Object.assign({}, localized.by_lang);
    byLang[primaryLang] = sectionTextByLanguage(localized, primaryLang);
    var pills = isCustomized ? buildLanguagePills(byLang) : '';

    return '<div class="mbcf-section-card mbcf-section-card--' + type
      + (isEmptySubtitle ? ' mbcf-section-card--subtitle-empty' : '') + '">'
      + (isEmptySubtitle ? button : '<div class="mbcf-section-card__meta">'
        + '<div class="mbcf-section-card__label">'
        + '<span class="mbcf-section-card__text' + (!isTitle && !text ? ' mbcf-section-card__text--muted' : '') + '">'
        + escHtml(text || (!isTitle ? subtitlePlaceholder : ''))
        + '</span>'
        + (pills ? '<div class="mbcf-section-' + type + '-langs">' + pills + '</div>' : '')
        + '</div>' + button + '</div>')
      + '</div>';
  }

  function refreshSectionTextCard($input, type) {
    var section = getSectionById($input.data('section'));
    if (!section) return;
    var $card = $input.closest('.mbcf-section').find('.mbcf-section-card--' + type);
    $card.replaceWith(renderSectionTextCard(section, type, true));
    var $editor = $input.closest('.mbcf-section-text-editor');
    var primaryLang = sectionPrimaryLanguage();
    var primaryValue = sectionTextByLanguage(section[type], primaryLang);
    $editor.find('.mbcf-lang-tab').each(function () {
      var locale = $(this).data('lang');
      $(this).toggleClass('mbcf-lang-tab--translated', hasLocalizedText(sectionTextByLanguage(section[type], locale)));
    });
    if ($input.data('lang') === primaryLang) {
      $editor.find('.mbcf-section-text-editor__input').not($input).each(function () {
        this.placeholder = hasLocalizedText(primaryValue) ? primaryValue : this.dataset.defaultPlaceholder;
      });
    }
  }

  function separatorButtonLabel(hasSeparator) {
    return hasSeparator ? str('remove_separator', 'Remove separator') : str('add_separator', 'Add separator');
  }

  function renderSection(section, index) {
    var id = escAttr(section.id);
    var hasSeparator = section.separator_before === true;
    var separator = index > 0
      ? '<div class="mbcf-section-separator">'
        + (hasSeparator ? '<hr />' : '')
        + '<button type="button" class="button button-secondary mbcf-toggle-separator"'
        + ' aria-pressed="' + hasSeparator + '" data-section="' + id + '">'
        + escHtml(separatorButtonLabel(hasSeparator)) + '</button></div>'
      : '';
    var hasLocked = sectionHasLockedFields(section);
    var fieldCount = section.rows.reduce(function (count, row) {
      return count + row.fields.filter(Boolean).length;
    }, 0);
    var closed = collapsedSections.has(section.id);
    var editors = sectionEditors.get(section.id) || {};
    var rowChoices = Object.keys(ROW_COLUMNS).map(function (layout) {
      var count = ROW_COLUMNS[layout];
      var choice = count === 1 ? str('row_one_column', '%d column') : str('row_multiple_columns', '%d columns');
      return '<button type="button" class="mbcf-add-row" data-section="' + id + '" data-layout="' + layout + '">'
        + escHtml(choice.replace('%d', count)) + '</button>';
    }).join('');

    return '<div class="mbcf-section' + (closed ? ' mbcf-section--collapsed' : '') + '" data-section-id="' + id + '">'
      + separator
      + '<div class="mbcf-section-surface">'
      + '<div class="mbcf-section-header inside">'
        + '<div class="mbcf-section-meta-cols">'
          + '<div class="mbcf-section-meta-col mbcf-section-title-line">' + renderSectionTextCard(section, 'title', editors.title !== undefined)
          + '<span class="mbcf-section-count">(' + fieldCount + ')</span>'
          + '<span class="mbcf-section-new mbcf-pill" hidden>' + escHtml(str('new_section', 'New')) + '</span>'
          + '<span class="mbcf-section-dirty mbcf-pill mbcf-unsaved-status" hidden>' + escHtml(str('unsaved_changes', 'Unsaved changes')) + '</span></div>'
          + '<div class="mbcf-section-meta-col mbcf-section-subtitle-line">' + renderSectionTextCard(section, 'subtitle', editors.subtitle !== undefined) + '</div>'
        + '</div>'
        + '<div class="mbcf-section-actions">'
        + '<button type="button" class="mbcf-section-toggle button-link" data-section="' + id + '"'
        + ' aria-expanded="' + !closed + '" aria-controls="mbcf-section-content-' + id + '">'
        + escHtml(str('configure', 'Configure')) + ' <span aria-hidden="true" class="dashicons dashicons-arrow-down-alt2"></span></button>'
        + '<span class="mbcf-section-handle dashicons dashicons-menu" title="' + escAttr(str('drag_reorder', 'Drag to reorder')) + '"></span></div>'
      + '</div>'
      + '<div id="mbcf-section-content-' + id + '" class="mbcf-section-content"' + (closed ? ' hidden' : '') + '>'
        + renderSectionTitleEditor(section)
        + renderSectionSubtitleEditor(section)
        + '<div class="mbcf-rows" data-section-id="' + id + '">' + section.rows.map(renderRow).join('') + '</div>'
        + '<div class="mbcf-section-footer inside">'
          + '<button type="button" class="mbcf-add-field button button-secondary" data-section="' + id + '">'
          + escHtml(str('field_add', 'Add field')) + '</button>'
          + '<details class="mbcf-add-row-menu"><summary class="button button-secondary">'
          + escHtml(str('add_row', 'Add row')) + ' <span aria-hidden="true" class="dashicons dashicons-arrow-down-alt2"></span></summary>'
          + '<div class="mbcf-row-choices">' + rowChoices + '</div></details>'
          + (hasLocked ? '' : '<button type="button" class="mbcf-section-card__remove-btn button button-secondary" data-section="' + id + '">'
            + '<span class="dashicons dashicons-trash" aria-hidden="true"></span> ' + escHtml(str('remove_section', 'Remove section')) + '</button>')
        + '</div>'
      + '</div></div></div>';
  }

  function renderSectionTemplatesPanel() {
    var templates = state.sectionTemplates;
    var keys = Object.keys(templates);
    if (!keys.length) return '';

    var html = '<div class="mbcf-sidebar-panel mbcf-section-templates-panel">'
      + '<h3 class="mbcf-sidebar-panel__title">' + escHtml(str('section_templates', 'Section templates')) + '</h3>';

    // Group template keys by parent_group
    var byGroup = {};
    PARENT_GROUP_ORDER.forEach(function (g) { byGroup[g] = []; });
    keys.forEach(function (key) {
      var g = templates[key].parent_group || 'general';
      if (!byGroup[g]) byGroup[g] = [];
      byGroup[g].push(key);
    });

    PARENT_GROUP_ORDER.forEach(function (groupKey) {
      var visibleTemplates = (byGroup[groupKey] || []).filter(function (key) {
        return isTemplateVisible(key);
      });
      if (!visibleTemplates.length) return;

      html += '<div class="mbcf-tpl-group">';
      html += '<div class="mbcf-tpl-group-label">' + escHtml(str('group_' + groupKey, groupKey)) + '</div>';

      visibleTemplates.forEach(function (key) {
        var tpl      = templates[key];
        var tplTitle = templateDisplayTitle(key, tpl);
        var placed   = templateFieldsInForm(key);
        var available = templateAvailableFields(key);
        var allPlaced = (available.length === 0);
        var allUnavailable = allPlaced && placed.length === 0;
        var existing = existingTemplateSection(key);
        var panelId   = 'mbcf-tpl-configurator-' + escAttr(key);

        html += '<div class="mbcf-tpl-card" data-tpl="' + escAttr(key) + '">';
        html += '<div class="mbcf-tpl-card__header">'
          + '<span class="mbcf-tpl-card__title">' + escHtml(tplTitle) + '</span>'
          + '<div class="mbcf-tpl-card__actions">';

        html += '<button type="button" class="mbcf-tpl-quick-add button button-secondary" data-tpl="' + escAttr(key) + '"'
          + (allUnavailable || (existing && allPlaced) ? ' disabled' : '') + '>'
          + '<span aria-hidden="true">+</span> ' + escHtml(str('add_template', 'Add')) + '</button>';
        html += '</div>'; // .mbcf-tpl-card__actions

        if (allUnavailable) {
          html += '<div class="mbcf-tpl-card__notice">' + escHtml(str('field_unavailable', 'Unavailable')) + '</div>';
        } else {
          html += '<button type="button" class="mbcf-tpl-configure-btn button-link" data-tpl="' + escAttr(key) + '"'
            + ' aria-expanded="false" aria-controls="' + escAttr(panelId) + '">'
            + escHtml(str('configure', 'Configure'))
            + ' <span class="mbcf-tpl-configure-caret dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>'
            + '</button>';
        }

        html += '</div>'; // .mbcf-tpl-card__header

        html += '<div class="mbcf-tpl-configurator" id="' + escAttr(panelId) + '" data-tpl="' + escAttr(key) + '" style="display:none">';
        html += '<div class="mbcf-tpl-field-list">';

        tpl.rows.forEach(function (row) {
          row.forEach(function (fieldKey) {
            if (!fieldKey || !state.fields[fieldKey]) return;
            var unavailable = !isFieldVisible(fieldKey);
            if (unavailable && !tpl.always_visible) return;
            var label      = fieldDisplayLabel(fieldKey);
            var isInForm   = (placed.indexOf(fieldKey) !== -1);
            var fieldLocked = isLocked(fieldKey);
            var checkId    = 'mbcf-tpl-chk-' + escAttr(key) + '-' + escAttr(fieldKey);

            html += '<div class="mbcf-tpl-field-row">'
              + '<label class="mbcf-tpl-field-label">'
                + '<input type="checkbox" class="mbcf-tpl-field-check"'
                  + ' id="' + escAttr(checkId) + '"'
                  + ' data-tpl="' + escAttr(key) + '"'
                  + ' data-field="' + escAttr(fieldKey) + '"'
                  + (unavailable || (existing && isInForm) ? ' disabled' : (isInForm ? '' : ' checked'))
                  + ' />'
                + '<span class="mbcf-tpl-field-name">' + escHtml(label) + '</span>'
                + '<span class="mbcf-tpl-field-flags">'
                + (fieldLocked ? '<span class="dashicons dashicons-lock" role="img" aria-label="'
                  + escAttr(str('badge_fixed', 'Fixed field')) + '" title="' + escAttr(str('badge_fixed', 'Fixed field')) + '"></span>' : '')
                + (unavailable ? '<span class="mbcf-tpl-field-status">' + escHtml(str('field_unavailable', 'Unavailable')) + '</span>'
                  : (isInForm ? '<span class="mbcf-tpl-field-status">' + escHtml(str('already_in_form', 'In use')) + '</span>' : ''))
                + '</span></label></div>';
          });
        });

        html += '</div>'; // .mbcf-tpl-field-list
        if (placed.length) {
          html += '<p class="mbcf-tpl-fields-help">' + escHtml(str('template_fields_help', 'Lock: fixed field. Select a field in use to move it.')) + '</p>';
        }

        var ctaId = 'mbcf-tpl-confirm-' + escAttr(key);
        html += '<div class="mbcf-tpl-configurator__cta">'
          + '<button type="button" class="mbcf-tpl-confirm-btn button button-secondary" id="' + escAttr(ctaId) + '" data-tpl="' + escAttr(key) + '"' + ' disabled hidden>'
            + escHtml(str('add_section', '+ Add section'))
          + '</button></div>';

        html += '</div>'; // .mbcf-tpl-configurator
        html += '</div>'; // .mbcf-tpl-card
      });

      html += '</div>'; // .mbcf-tpl-group
    });

    html += '</div>'; // .mbcf-sidebar-panel
    return html;
  }

  function render() {
    var profile = document.querySelector('#' + BUILDER_ID + ' .mbcf-profile-toolbar');
    if (profile) state.profileOpen = profile.open;
    var sectionsHtml = state.config.sections.map(renderSection).join('');
    var sectionTemplatesLabel = str('section_templates', 'Section templates');

    var html = '<div class="mbcf-templates-toolbar"><button type="button" class="mbcf-toggle-templates button"'
        + ' aria-controls="mbcf-templates-panel" aria-expanded="' + state.templatesOpen + '">'
        + escHtml(str('add_section', '+ Add section')) + '</button></div>'
      + '<div class="mbcf-layout">'
        + '<div class="mbcf-form-area"><div id="mbcf-sections">' + sectionsHtml + '</div></div>'
        + '<aside id="mbcf-templates-panel" tabindex="-1" class="mbcf-builder-sidebar' + (state.templatesOpen ? ' mbcf-builder-sidebar--open' : '') + '"'
          + ' aria-label="' + escAttr(sectionTemplatesLabel) + '">' + renderProfileToolbar() + renderSectionTemplatesPanel() + '</aside>'
      + '</div>';

    $('#' + BUILDER_ID).html(html);
    var $badges = $('.mbcf-builder-actions .mbcf-builder-profile');
    $badges.empty();
    computeActiveEngines().forEach(function (engine) {
      var name = engineLabel(engine);
      if (engine === 'renting') name += ' · ' + rentingFamilyLabel(computeRentingBL());
      $('<span>', { 'class': 'mbcf-pill mbcf-profile-chip', text: name }).appendTo($badges);
    });
    syncInput();
    initSortable();
  }

  // ── jQuery UI Sortable (re-wired after each render) ─────────────────────────

  function initSortable() {
    if (typeof $.fn.sortable === 'undefined') return;

    $('#mbcf-sections').sortable({
      handle:      '.mbcf-section-handle',
      placeholder: 'mbcf-section-placeholder',
      tolerance:   'pointer',
      cursor:      'grabbing',
      update: function () {
        var newOrder = [];
        $(this).children('.mbcf-section').each(function () {
          newOrder.push($(this).data('section-id'));
        });
        reorderSections(newOrder);
      }
    });

    $('.mbcf-rows').sortable({
      handle:               '.mbcf-row-handle',
      placeholder:          'mbcf-row-placeholder',
      forcePlaceholderSize: true,
      tolerance:            'pointer',
      cursor:               'grabbing',
      update: function (e, ui) {
        if (this !== ui.item.parent()[0]) return;
        var sectionId = $(this).data('section-id');
        var newOrder  = [];
        $(this).children('.mbcf-row').each(function () {
          newOrder.push($(this).data('row-id'));
        });
        reorderRows(sectionId, newOrder);
      }
    });
  }

  // ── HTML5 Drag-and-Drop ─────────────────────────────────────────────────────

  var drag = { field: null, fromRow: null, fromSlot: null };

  function initDragEvents() {
    var $doc = $(document);

    $doc.on('dragstart.mbcf', '.mbcf-slot--filled', function (e) {
      if ($(this).hasClass('mbcf-slot--settings-open')) {
        e.preventDefault();
        return;
      }
      if ($(e.target).hasClass('mbcf-row-handle') || $(e.target).hasClass('mbcf-section-handle')) {
        e.preventDefault();
        return;
      }
      drag.field    = $(this).data('field');
      drag.fromRow  = $(this).data('row');
      drag.fromSlot = parseInt($(this).data('slot'), 10);
      e.originalEvent.dataTransfer.effectAllowed = 'move';
      e.originalEvent.dataTransfer.setData('text/plain', drag.field);
      $(this).addClass('mbcf-is-dragging');
    });

    $doc.on('dragend.mbcf', '.mbcf-slot--filled', function () {
      drag.field = drag.fromRow = drag.fromSlot = null;
      $(this).removeClass('mbcf-is-dragging');
    });

    $doc.on('dragover.mbcf', '.mbcf-slot', function (e) {
      if (!drag.field) return;
      e.preventDefault();
      e.originalEvent.dataTransfer.dropEffect = 'move';
      $(this).addClass('mbcf-drag-over');
    });

    $doc.on('dragleave.mbcf', '.mbcf-slot', function () {
      $(this).removeClass('mbcf-drag-over');
    });

    $doc.on('drop.mbcf', '.mbcf-slot', function (e) {
      e.preventDefault();
      $(this).removeClass('mbcf-drag-over');
      if (!drag.field) return;
      var targetRow  = $(this).data('row');
      var targetSlot = parseInt($(this).data('slot'), 10);
      if (drag.fromRow === targetRow && drag.fromSlot === targetSlot) return;
      moveFieldBetweenSlots(drag.fromRow, drag.fromSlot, targetRow, targetSlot);
    });
  }

  // ── Button and input events ─────────────────────────────────────────────────


  function loadCustomFields() {
    Object.keys(state.fields).forEach(function (key) {
      if (state.fields[key].custom) delete state.fields[key];
    });
    Object.keys(state.config.custom_fields || {}).forEach(function (key) {
      state.fields[key] = Object.assign({ custom: true }, state.config.custom_fields[key]);
    });
  }

  function appendFields(section, keys) {
    var fieldIndex = 0;
    section.rows.forEach(function (row) {
      row.fields.forEach(function (key, slot) {
        if (key === null && fieldIndex < keys.length) row.fields[slot] = keys[fieldIndex++];
      });
    });
    keys.slice(fieldIndex).forEach(function (key) {
      section.rows.push({ id: uuid(), layout: '1col', fields: [key] });
    });
  }

  function availableSectionFields(section) {
    var placed = fieldsInForm();
    var current = section.rows.flatMap(function (row) { return row.fields; });
    return Object.keys(state.fields).filter(function (key) {
      if (state.fields[key].custom || !isFieldVisible(key) || placed.indexOf(key) !== -1) return false;
      return atomicGroupKeys(key).every(function (member) {
        return isFieldVisible(member) && (placed.indexOf(member) === -1 || current.indexOf(member) !== -1);
      });
    });
  }

  function openFieldDialog(sectionId, existingKey) {
    var section = getSectionById(sectionId);
    var existing = existingKey && state.fields[existingKey];
    if (!section && !existing) return;
    var canCreateMeta = computeActiveEngines().indexOf('renting') !== -1;
    var options = section ? availableSectionFields(section).map(function (key) {
      return '<option value="' + escAttr(key) + '">' + escHtml(fieldDisplayLabel(key)) + '</option>';
    }).join('') : '';
    var dlg = document.createElement('dialog');
    dlg.className = 'mbcf-field-dialog';
    dlg.setAttribute('aria-labelledby', 'mbcf-field-dialog-title');
    dlg.innerHTML = '<div class="mbcf-field-dialog__body">'
      + '<h3 id="mbcf-field-dialog-title">' + escHtml(existing ? str('meta_edit', 'Edit custom field') : str('field_add', 'Add field')) + '</h3>'
      + (existing ? '' : '<label>' + escHtml(str('field_source', 'Field source'))
        + '<select class="mbcf-field-source"><option value="native">' + escHtml(str('native_field', 'MyBooking field'))
        + '</option><option value="meta"' + (canCreateMeta ? '' : ' disabled') + '>' + escHtml(str('meta_field', 'Custom field')) + '</option></select></label>'
        + '<label class="mbcf-native-fields">' + escHtml(str('native_field', 'MyBooking field'))
        + '<select><option value="">' + escHtml(str('field_choose', 'Choose a field')) + '</option>' + options + '</select></label>')
      + '<div class="mbcf-meta-fields">'
        + '<p>' + escHtml(str('meta_renting', 'Custom fields are sent with Renting reservations.')) + '</p>'
        + '<label>' + escHtml(str('meta_key', 'Field key'))
          + '<input class="mbcf-meta-key" type="text" maxlength="48" placeholder="my_field"'
          + ' aria-describedby="mbcf-meta-key-help mbcf-meta-key-error" aria-required="true"></label>'
        + '<p id="mbcf-meta-key-help" class="description">' + escHtml(str('meta_key_help', 'Start with a letter. Use lowercase letters, numbers and underscores.')) + '</p>'
        + '<p id="mbcf-meta-key-error" class="mbcf-field-dialog__input-error" role="alert" hidden></p>'
        + '<label>' + escHtml(str('field_label', 'Label'))
          + '<input class="mbcf-meta-label" type="text" aria-describedby="mbcf-meta-label-error" aria-required="true"></label>'
        + '<p id="mbcf-meta-label-error" class="mbcf-field-dialog__input-error" role="alert" hidden></p>'
        + '<label>' + escHtml(str('meta_type', 'Field type'))
          + '<select class="mbcf-meta-type"><option value="text">' + escHtml(str('meta_text', 'Text')) + '</option>'
          + '<option value="select">' + escHtml(str('meta_select', 'Dropdown')) + '</option></select></label>'
        + '<label class="mbcf-meta-options">' + escHtml(str('meta_options', 'Options, one per line (value | label)'))
          + '<textarea rows="4" placeholder="0&#10;1&#10;2"></textarea></label>'
        + '<label class="mbcf-meta-required"><input type="checkbox"> ' + escHtml(str('field_required_label', 'Required field')) + '</label>'
      + '</div>'
      + '<p class="mbcf-field-dialog__error" role="alert" hidden></p>'
      + '<div class="mbcf-field-dialog__actions"><button type="button" class="mbcf-field-cancel button">'
        + escHtml(str('field_cancel', 'Cancel')) + '</button>'
        + '<button type="button" class="mbcf-field-confirm button button-primary">'
        + escHtml(existing ? str('field_apply', 'Apply') : str('field_add', 'Add field')) + '</button></div>'
      + '</div>';
    document.getElementById(BUILDER_ID).appendChild(dlg);

    var source = dlg.querySelector('.mbcf-field-source');
    var nativeFields = dlg.querySelector('.mbcf-native-fields');
    var meta = dlg.querySelector('.mbcf-meta-fields');
    var keyInput = dlg.querySelector('.mbcf-meta-key');
    var labelInput = dlg.querySelector('.mbcf-meta-label');
    var typeInput = dlg.querySelector('.mbcf-meta-type');
    var optionsRow = dlg.querySelector('.mbcf-meta-options');
    var optionsInput = optionsRow.querySelector('textarea');
    var requiredInput = dlg.querySelector('.mbcf-meta-required input');
    var keyError = dlg.querySelector('#mbcf-meta-key-error');
    var labelError = dlg.querySelector('#mbcf-meta-label-error');
    var message = dlg.querySelector('.mbcf-field-dialog__error');
    var confirm = dlg.querySelector('.mbcf-field-confirm');

    if (existing) {
      keyInput.value = existingKey.slice(5);
      keyInput.readOnly = true;
      labelInput.value = existing.label;
      typeInput.value = existing.type;
      optionsInput.value = (existing.options || []).map(function (option) {
        return option.value === option.label ? option.value : option.value + ' | ' + option.label;
      }).join('\n');
      requiredInput.checked = !!(state.config.field_overrides[existingKey] || {}).required;
    } else if (!options && canCreateMeta) {
      source.options[0].disabled = true;
      source.value = 'meta';
    }

    function showInputError(input, error, text) {
      if (text) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
      error.hidden = !text;
      error.textContent = text;
    }

    function validateMetaKey() {
      if (existing) return '';
      var slug = keyInput.value.trim();
      if (!/^[a-z][a-z0-9_]{0,47}$/.test(slug) || ['constructor', 'prototype'].indexOf(slug) !== -1) {
        return str('meta_key_invalid', 'Enter a valid field key.');
      }
      if (fieldsInForm().indexOf('meta_' + slug) !== -1) {
        return str('meta_key_duplicate', 'This field key is already in use.');
      }
      return '';
    }

    function validateMetaLabel() {
      return labelInput.value.trim() ? '' : str('meta_label_required', 'Enter a label.');
    }

    keyInput.addEventListener('input', function () {
      if (!keyError.hidden) showInputError(keyInput, keyError, validateMetaKey());
    });
    labelInput.addEventListener('input', function () {
      if (!labelError.hidden) showInputError(labelInput, labelError, validateMetaLabel());
    });

    function updateVisibility() {
      meta.hidden = !!source && source.value !== 'meta';
      if (nativeFields) nativeFields.hidden = !meta.hidden;
      optionsRow.hidden = typeInput.value !== 'select';
      message.hidden = true;
    }

    if (source) source.addEventListener('change', function () {
      showInputError(keyInput, keyError, '');
      showInputError(labelInput, labelError, '');
      updateVisibility();
    });
    typeInput.addEventListener('change', updateVisibility);
    updateVisibility();
    var opener = document.activeElement;
    dlg.addEventListener('close', function () {
      dlg.remove();
      if (opener && opener.isConnected) opener.focus();
    });
    dlg.querySelector('.mbcf-field-cancel').addEventListener('click', function () { dlg.close(); });
    // The builder's Settings form owns submit. Enter in a dialog input must not submit it.
    dlg.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' && event.target.tagName === 'INPUT' && event.target.type === 'text') {
        event.preventDefault();
        confirm.click();
      }
    });
    confirm.addEventListener('click', function () {
      var key;
      if (meta.hidden) {
        key = nativeFields.querySelector('select').value;
        var available = availableSectionFields(section);
        if (available.indexOf(key) === -1) {
          message.textContent = str('field_choose', 'Choose a field');
          message.hidden = false;
          return;
        }
        appendFields(section, atomicGroupKeys(key).filter(function (member) { return available.indexOf(member) !== -1; }));
      } else {
        key = existingKey || 'meta_' + keyInput.value.trim();
        message.hidden = true;
        var keyProblem = validateMetaKey();
        var labelProblem = validateMetaLabel();
        showInputError(keyInput, keyError, keyProblem);
        showInputError(labelInput, labelError, labelProblem);
        if (keyProblem || labelProblem) {
          (keyProblem ? keyInput : labelInput).focus();
          return;
        }
        var definition = { type: typeInput.value, label: labelInput.value.trim() };
        if (definition.type === 'select') {
          var unique = new Set();
          definition.options = optionsInput.value.split(/\r?\n/).map(function (line) {
            var pieces = line.split('|');
            return { value: pieces.shift().trim(), label: pieces.length ? pieces.join('|').trim() : line.trim() };
          }).filter(function (option) { return option.value || option.label; });
          if (!definition.options.length || definition.options.length > 100 || definition.options.some(function (option) {
            if (!option.value || !option.label || unique.has(option.value)) return true;
            unique.add(option.value);
            return false;
          })) {
            message.textContent = str('meta_invalid_options', 'Enter 1 to 100 options with unique, nonempty values and labels.');
            message.hidden = false;
            return;
          }
        }
        if (!state.config.custom_fields) state.config.custom_fields = {};
        state.config.custom_fields[key] = definition;
        if (section) {
          delete state.config.field_overrides[key];
          appendFields(section, [key]);
        }
        ensureOverride(key).required = requiredInput.checked;
        loadCustomFields();
      }
      dlg.close();
      render();
      var placed = document.querySelector('.mbcf-slot[data-field="' + key + '"] .mbcf-field-settings-btn');
      if (placed) placed.focus();
    });
    dlg.showModal();
  }

  function initEvents() {
    var $b = $('#' + BUILDER_ID);

    $b.on('click.mbcf', '.mbcf-toggle-templates', function () {
      state.templatesOpen = !state.templatesOpen;
      this.setAttribute('aria-expanded', state.templatesOpen);
      var $panel = $b.find('#mbcf-templates-panel').toggleClass('mbcf-builder-sidebar--open', state.templatesOpen);
      if (state.templatesOpen) $panel.trigger('focus');
    });

    $b.on('keydown.mbcf', '#mbcf-templates-panel', function (event) {
      var $toggle = $b.find('.mbcf-toggle-templates:visible');
      if (event.key === 'Escape' && state.templatesOpen && $toggle.length) {
        $toggle.trigger('click').trigger('focus');
      }
    });

    $b.on('click.mbcf', '.mbcf-add-field', function () {
      openFieldDialog($(this).data('section'), '');
    });

    $b.on('click.mbcf', '.mbcf-edit-meta', function () {
      openFieldDialog('', $(this).data('field'));
    });

    $b.on('click.mbcf', '.mbcf-section-card__remove-btn', function () {
      var sectionId = $(this).data('section');
      removeSection(sectionId, this);
    });

    $b.on('click.mbcf', '.mbcf-add-row', function () {
      var sectionId = $(this).data('section');
      addRow(sectionId, $(this).data('layout'));
      $b.find('#mbcf-section-content-' + sectionId + ' .mbcf-add-row-menu > summary').trigger('focus');
    });

    $b.on('click.mbcf', '.mbcf-section-toggle', function () {
      var sectionId = $(this).data('section');
      var expanded = collapsedSections.has(sectionId);
      if (expanded) collapsedSections.delete(sectionId);
      else collapsedSections.add(sectionId);
      $(this).attr('aria-expanded', expanded).closest('.mbcf-section').toggleClass('mbcf-section--collapsed', !expanded);
      document.getElementById(this.getAttribute('aria-controls')).hidden = !expanded;
    });

    $b.on('keydown.mbcf', '.mbcf-add-row-menu', function (event) {
      if (event.key === 'Escape' && this.open) {
        this.open = false;
        this.querySelector('summary').focus();
      }
    });

    $b.on('click.mbcf', '.mbcf-remove-row', function () {
      removeRow($(this).data('row'));
    });

    $b.on('click.mbcf', '.mbcf-remove-field', function (e) {
      e.stopPropagation();
      removeFieldFromSlot($(this).data('row'), parseInt($(this).data('slot'), 10));
    });

    function setSectionEditor($section, type, open) {
      var id = $section.data('section-id');
      var editors = sectionEditors.get(id) || {};
      var $opener = $section.find('.mbcf-section-' + type + '-edit-btn');
      var $editor = $section.find('.mbcf-section-' + type + '-editor');
      if (open) editors[type] = $editor.find('.mbcf-lang-tab--active').data('lang') || sectionPrimaryLanguage();
      else delete editors[type];
      sectionEditors.set(id, editors);
      $opener.attr('aria-expanded', open);
      $editor.prop('hidden', !open);
      (open ? $editor.find('.mbcf-lang-content--active input') : $opener).focus();
    }

    ['title', 'subtitle'].forEach(function (type) {
      $b.on('click.mbcf', '.mbcf-section-' + type + '-edit-btn', function () {
        setSectionEditor($(this).closest('.mbcf-section'), type, this.getAttribute('aria-expanded') !== 'true');
      });
      $b.on('click.mbcf', '.mbcf-section-' + type + '-editor-close', function () {
        setSectionEditor($(this).closest('.mbcf-section'), type, false);
      });
      $b.on('click.mbcf', '.mbcf-section-' + type + '-tab', function () {
        var $editor = $(this).closest('.mbcf-section-' + type + '-editor');
        var lang = $(this).data('lang');
        var editors = sectionEditors.get($editor.closest('.mbcf-section').data('section-id'));
        if (editors) editors[type] = lang;
        selectEditorLanguage($editor, $(this), lang);
      });
    });

    $b.on('click.mbcf', '.mbcf-toggle-separator', function () {
      var $button = $(this);
      var section = getSectionById($button.data('section'));
      if (!section) return;

      var hasSeparator = section.separator_before !== true;
      if (hasSeparator) {
        section.separator_before = true;
        $button.before('<hr />');
      } else {
        delete section.separator_before;
        $button.siblings('hr').remove();
      }
      $button.attr('aria-pressed', String(hasSeparator)).text(separatorButtonLabel(hasSeparator));
      syncInput();
    });

    $b.on('input.mbcf', '.mbcf-section-text-editor__input', function () {
      var $input = $(this);
      var type = $input.closest('.mbcf-section-title-editor').length ? 'title' : 'subtitle';
      setSectionText($input.data('section'), type, $input.data('lang'), $input.val());
      refreshSectionTextCard($input, type);
    });

    function selectEditorLanguage($panel, $tab, lang) {
      $panel.find('.mbcf-lang-tab').removeClass('mbcf-lang-tab--active').attr('aria-pressed', 'false');
      $tab.addClass('mbcf-lang-tab--active').attr('aria-pressed', 'true');
      $panel.find('.mbcf-lang-content').removeClass('mbcf-lang-content--active').filter(function () {
        return $(this).data('lang') === lang;
      }).addClass('mbcf-lang-content--active');
    }

    function setFieldEditor($button, open) {
      var key = $button.data('field');
      var panel = document.getElementById($button.attr('aria-controls'));
      if (!panel) return;
      var $panel = $(panel);
      if (open) fieldEditors.set(key, $panel.find('.mbcf-lang-tab--active').data('lang') || state.defaultLang);
      else fieldEditors.delete(key);
      $button.attr('aria-expanded', open).closest('.mbcf-slot')
        .toggleClass('mbcf-slot--settings-open', open).attr('draggable', !open);
      $panel.prop('hidden', !open);
      if (!open) $button.focus();
    }

    $b.on('click.mbcf', '.mbcf-field-settings-btn', function () {
      setFieldEditor($(this), this.getAttribute('aria-expanded') !== 'true');
    });

    $b.on('click.mbcf', '.mbcf-field-settings-close', function () {
      var panel = this.closest('.mbcf-field-settings');
      var $button = $(this).closest('.mbcf-row').find('.mbcf-field-settings-btn').filter(function () {
        return this.getAttribute('aria-controls') === panel.id;
      });
      setFieldEditor($button, false);
    });

    $b.on('click.mbcf', '.mbcf-field-settings .mbcf-lang-tab', function () {
      var lang = $(this).data('lang');
      fieldEditors.set($(this).data('field'), lang);
      selectEditorLanguage($(this).closest('.mbcf-field-settings'), $(this), lang);
    });

    $b.on('input.mbcf', '.mbcf-field-label-override', function () {
      var key  = $(this).data('field');
      var lang = $(this).data('lang');
      var val  = $(this).val();
      ensureByLang(key, lang).label = val;
      syncInput();
      refreshFieldTranslationTags($(this), key);
    });

    $b.on('input.mbcf', '.mbcf-field-placeholder-override', function () {
      var key  = $(this).data('field');
      var lang = $(this).data('lang');
      var val  = $(this).val();
      ensureByLang(key, lang).placeholder = val;
      syncInput();
      refreshFieldTranslationTags($(this), key);
    });

    $b.on('change.mbcf', '.mbcf-field-required-override', function () {
      var key = $(this).data('field');
      var val = $(this).prop('checked');
      ensureOverride(key).required = val;
      syncInput();
    });

    // Reset to default — delegated from parent form (button is in static PHP action bar)
    $b.closest('form').on('click.mbcf', '#mbcf-reset-default', function () {
      resetToDefault();
    });

    // ── Section template events ────────────────────────────────────────────────

    // Quick Add button
    $b.on('click.mbcf', '.mbcf-tpl-quick-add', function () {
      var key = $(this).data('tpl');
      var tpl = state.sectionTemplates[key];
      if (!tpl) return;

      var placed    = templateFieldsInForm(key);
      // A configured card adds its explicit selection through the same action.
      var $configurator = $b.find('#mbcf-tpl-configurator-' + key + ':visible');
      if ($configurator.length) {
        $configurator.find('.mbcf-tpl-confirm-btn').trigger('click');
        return;
      }
      var available = templateAvailableFields(key);

      if (placed.length > 0 && !existingTemplateSection(key)) {
        openTemplateConfigurator(key);
        return;
      }

      if (available.length) insertSectionTemplate(key, available);
    });

    // Configure disclosure toggle
    $b.on('click.mbcf', '.mbcf-tpl-configure-btn', function () {
      var key = $(this).data('tpl');
      var $panel = $b.find('.mbcf-tpl-configurator[data-tpl="' + key + '"]');
      var isOpen = $panel.is(':visible');

      // Close all other configurators
      $b.find('.mbcf-tpl-configurator').each(function () {
        if ($(this).data('tpl') !== key) {
          $(this).hide();
          var $btn = $b.find('.mbcf-tpl-configure-btn[data-tpl="' + $(this).data('tpl') + '"]');
          $btn.attr('aria-expanded', 'false');
        }
      });

      if (isOpen) {
        $panel.hide();
        $(this).attr('aria-expanded', 'false');
      } else {
        $panel.show();
        $(this).attr('aria-expanded', 'true');
        // Focus first checkbox
        $panel.find('.mbcf-tpl-field-check:enabled').first().focus();
      }
    });

    // Atomic groups (country+state+city) are selected as one Builder unit.
    // Legacy partial saved configs remain readable, but any new checkbox mutation
    // resolves the group to all-or-none before insertion.
    $b.on('change.mbcf', '.mbcf-tpl-field-check', function () {
      var $card = $(this).closest('.mbcf-tpl-card');
      syncAtomicCheckboxes($card, $(this).data('field'), $(this).prop('checked'));
      var key = $(this).data('tpl');
      var $panel = $b.find('.mbcf-tpl-configurator[data-tpl="' + key + '"]');
      var anyChecked = $panel.find('.mbcf-tpl-field-check:enabled:checked').length > 0;
      $panel.find('.mbcf-tpl-confirm-btn').prop('disabled', !anyChecked);

    });

    // Confirm CTA inside standard template configurator
    $b.on('click.mbcf', '.mbcf-tpl-confirm-btn', function () {
      var key = $(this).data('tpl');
      var $panel = $b.find('.mbcf-tpl-configurator[data-tpl="' + key + '"]');
      var selectedFields = [];
      $panel.find('.mbcf-tpl-field-check:enabled:checked').each(function () {
        selectedFields.push($(this).data('field'));
      });
      selectedFields = normalizeAtomicSelection(selectedFields, visibleTemplateFields(key));
      if (selectedFields.length === 0) return;
      if (existingTemplateSection(key)) {
        insertSectionTemplate(key, selectedFields);
        return;
      }
      var ctaEl = this;
      confirmAndInsertSection(selectedFields, function () {
        insertSectionTemplate(key, selectedFields);
      }, ctaEl);
    });

    // ── Profile toolbar events (P3.1) ─────────────────────────────────────────

    $b.on('change.mbcf', '.mbcf-profile-mode-radio', function () {
      var newMode = $(this).val();
      var nextPrefs = deepClone(state.profilePreferences || { mode: 'auto' });
      nextPrefs.mode = newMode;
      saveProfilePreferences(nextPrefs);
      // render() is called inside saveProfilePreferences on success/error.
    });

    $b.on('change.mbcf', '.mbcf-profile-show-all-check', function () {
      var nextPrefs = deepClone(state.profilePreferences || { mode: 'auto' });
      nextPrefs.show_all = $(this).prop('checked');
      saveProfilePreferences(nextPrefs);
    });

    $b.on('change.mbcf', '.mbcf-profile-engine-check', function () {
      var engines = [];
      $b.find('.mbcf-profile-engine-check:checked').each(function () {
        engines.push($(this).val());
      });
      var nextPrefs = deepClone(state.profilePreferences || { mode: 'auto' });
      nextPrefs.engines = engines;
      saveProfilePreferences(nextPrefs);
    });

    $b.on('change.mbcf', '.mbcf-profile-bl-select', function () {
      var nextPrefs = deepClone(state.profilePreferences || { mode: 'auto' });
      nextPrefs.renting_business_line = $(this).val();
      saveProfilePreferences(nextPrefs);
    });

    $b.on('click.mbcf', '.mbcf-profile-refresh', function () {
      var ajaxUrl = str('_ajax_url', '');
      var nonce   = str('_nonce_profile_prefs', '');
      if (!ajaxUrl || !nonce) return;

      var $btn = $(this);
      $btn.prop('disabled', true);

      var seq = ++_profileReqSeq;

      $.ajax({
        url:    ajaxUrl,
        method: 'POST',
        data:   { action: 'mbcf_flush_profile_cache', nonce: nonce },
        success: function (resp) {
          if (seq !== _profileReqSeq) return; // stale: a newer request already owns state
          if (resp && resp.success && resp.data) {
            applyProfileUpdate(null, resp.data.profile, resp.data.engine_required, resp.data.available_fields);
          }
          render();
        },
        error: function () {
          if (seq !== _profileReqSeq) return;
          render();
          announce(str('profile_unavailable', 'Profile detection unavailable'));
        }
      });
    });
  }

  // ── Bootstrap ───────────────────────────────────────────────────────────────

  $(document).ready(function () {
    var $builder = $('#' + BUILDER_ID);
    if (!$builder.length) return;

    var rawConfig           = $builder.data('config');
    var rawFields           = $builder.data('fields');
    var rawLangs            = $builder.data('langs');
    var rawDefaultLang      = $builder.data('default-lang');
    var rawDefaultConfig    = $builder.data('default-config');
    var rawSectionTemplates = $builder.data('section-templates');
    var rawProfile          = $builder.data('profile');
    var rawProfilePrefs     = $builder.data('profile-preferences');
    var rawAvailableFields  = $builder.data('available-fields');
    var rawEngineRequired   = $builder.data('engine-required');

    if (!rawConfig || !rawFields) {
      $builder.html('<p class="notice notice-error">' +
        (window.mybookingCheckoutFormStrings && window.mybookingCheckoutFormStrings.no_data
          ? window.mybookingCheckoutFormStrings.no_data
          : 'Error: builder data not found.') + '</p>');
      return;
    }

    try {
      state.config      = typeof rawConfig === 'string' ? JSON.parse(rawConfig) : rawConfig;
      state.fields      = typeof rawFields === 'string' ? JSON.parse(rawFields) : rawFields;
      state.strings     = window.mybookingCheckoutFormStrings || {};
      state.langs       = rawLangs
        ? (typeof rawLangs === 'string' ? JSON.parse(rawLangs) : rawLangs)
        : [];
      state.defaultLang = rawDefaultLang || (state.langs.length ? state.langs[0] : '');

      if (!state.langs.length && state.defaultLang) {
        state.langs = [state.defaultLang];
      }

      state.defaultConfig = rawDefaultConfig
        ? (typeof rawDefaultConfig === 'string' ? JSON.parse(rawDefaultConfig) : rawDefaultConfig)
        : null;

      state.sectionTemplates = rawSectionTemplates
        ? (typeof rawSectionTemplates === 'string' ? JSON.parse(rawSectionTemplates) : rawSectionTemplates)
        : {};

      state.profile = rawProfile
        ? (typeof rawProfile === 'string' ? JSON.parse(rawProfile) : rawProfile)
        : null;
      state.availableFields = rawAvailableFields
        ? (typeof rawAvailableFields === 'string' ? JSON.parse(rawAvailableFields) : rawAvailableFields)
        : [];
      var profilePreferences = typeof rawProfilePrefs === 'string' ? JSON.parse(rawProfilePrefs) : rawProfilePrefs;
      state.profilePreferences = profilePreferences && typeof profilePreferences === 'object' && !Array.isArray(profilePreferences)
        ? profilePreferences
        : { mode: 'auto' };
      state.engineRequired = rawEngineRequired
        ? (typeof rawEngineRequired === 'string' ? JSON.parse(rawEngineRequired) : rawEngineRequired)
        : [];

      state.config = normalizeConfigShape(state.config);
      savedConfig = deepClone(state.config);
      includeSavedLanguages(state.config);
      loadCustomFields();

      initEvents();
      initDragEvents();
      $builder.closest('form').on('submit.mbcf', function () {
        syncInput();
      });
      render();
    } catch (err) {
      $builder.html('<p class="notice notice-error">' + escHtml(str('builder_error', 'Builder error:')) + ' ' + escHtml(String(err)) + '</p>');
      if (window.console && console.error) {
        console.error('[mbcf] init error:', err);
      }
    }
  });

})(jQuery);
