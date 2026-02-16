/**
 * Location cascading dropdowns — PSGC (Philippine Standard Geographic Code)
 *
 * Uses the free public PSGC API (https://psgc.gitlab.io/api/)
 * to populate Region → Province → Municipality → Barangay.
 *
 * Select option values are geographic NAMES (what gets submitted to the server).
 * Each option carries a data-code attribute used for cascading lookups.
 */
(function () {
    'use strict';

    document.addEventListener('turbo:load', function () {

    var PSGC = 'https://psgc.gitlab.io/api';

    var regionSelect       = document.getElementById('loc_region');
    var provinceSelect     = document.getElementById('loc_province');
    var municipalitySelect = document.getElementById('loc_municipality');
    var barangaySelect     = document.getElementById('loc_barangay');

    if (!regionSelect) return;

    // ===== Helpers =====

    /** Populate a <select> with {code, name} items; pre-select by currentValue (name). */
    function populateSelect(selectEl, items, currentValue) {
        var placeholder = selectEl.querySelector('option[value=""]');
        var placeholderText = placeholder ? placeholder.textContent : '— Select —';

        selectEl.innerHTML = '';
        var opt = document.createElement('option');
        opt.value = '';
        opt.textContent = placeholderText;
        selectEl.appendChild(opt);

        items.forEach(function (item) {
            var o = document.createElement('option');
            o.value = item.name;
            o.textContent = item.name;
            o.setAttribute('data-code', item.code);
            if (currentValue && item.name === currentValue) {
                o.selected = true;
            }
            selectEl.appendChild(o);
        });

        selectEl.disabled = items.length === 0;
    }

    function clearSelect(selectEl) {
        var placeholder = selectEl.querySelector('option[value=""]');
        var placeholderText = placeholder ? placeholder.textContent : '— Select —';
        selectEl.innerHTML = '';
        var opt = document.createElement('option');
        opt.value = '';
        opt.textContent = placeholderText;
        selectEl.appendChild(opt);
        selectEl.disabled = true;
    }

    /** Return the data-code of the currently selected option. */
    function getSelectedCode(selectEl) {
        var selected = selectEl.options[selectEl.selectedIndex];
        return selected ? (selected.getAttribute('data-code') || '') : '';
    }

    /** Fetch JSON from the PSGC API, with basic error handling. */
    function fetchPsgc(path) {
        return fetch(PSGC + path, { headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                if (!r.ok) throw new Error('PSGC API error: ' + r.status);
                return r.json();
            })
            .catch(function (err) {
                console.error('[location]', err);
                return [];
            });
    }

    /** Sort an array of {code, name} by name. */
    function sortByName(arr) {
        return arr.sort(function (a, b) { return a.name.localeCompare(b.name); });
    }

    // ===== Loaders =====

    function loadRegions() {
        var current = regionSelect.getAttribute('data-current') || '';
        fetchPsgc('/regions/').then(function (data) {
            var items = sortByName(data.map(function (r) {
                return { code: r.code, name: r.name };
            }));
            populateSelect(regionSelect, items, current);
            if (current) {
                var code = getSelectedCode(regionSelect);
                if (code) loadProvinces(code);
            }
        });
    }

    function loadProvinces(regionCode) {
        var current = provinceSelect.getAttribute('data-current') || '';
        fetchPsgc('/regions/' + regionCode + '/provinces/').then(function (data) {
            var items = sortByName(data.map(function (p) {
                return { code: p.code, name: p.name };
            }));
            populateSelect(provinceSelect, items, current);
            if (current) {
                var code = getSelectedCode(provinceSelect);
                if (code) loadMunicipalities(code);
                else { clearSelect(municipalitySelect); clearSelect(barangaySelect); }
            } else {
                clearSelect(municipalitySelect);
                clearSelect(barangaySelect);
            }
        });
    }

    function loadMunicipalities(provinceCode) {
        var current = municipalitySelect.getAttribute('data-current') || '';
        fetchPsgc('/provinces/' + provinceCode + '/cities-municipalities/').then(function (data) {
            var items = sortByName(data.map(function (m) {
                return { code: m.code, name: m.name };
            }));
            populateSelect(municipalitySelect, items, current);
            if (current) {
                var code = getSelectedCode(municipalitySelect);
                if (code) loadBarangays(code);
                else clearSelect(barangaySelect);
            } else {
                clearSelect(barangaySelect);
            }
        });
    }

    function loadBarangays(municipalityCode) {
        var current = barangaySelect.getAttribute('data-current') || '';
        fetchPsgc('/cities-municipalities/' + municipalityCode + '/barangays/').then(function (data) {
            var items = sortByName(data.map(function (b) {
                return { code: b.code, name: b.name };
            }));
            populateSelect(barangaySelect, items, current);
        });
    }

    // ===== Event Listeners =====

    regionSelect.addEventListener('change', function () {
        provinceSelect.setAttribute('data-current', '');
        municipalitySelect.setAttribute('data-current', '');
        barangaySelect.setAttribute('data-current', '');

        var code = getSelectedCode(regionSelect);
        if (code) {
            loadProvinces(code);
        } else {
            clearSelect(provinceSelect);
            clearSelect(municipalitySelect);
            clearSelect(barangaySelect);
        }
    });

    provinceSelect.addEventListener('change', function () {
        municipalitySelect.setAttribute('data-current', '');
        barangaySelect.setAttribute('data-current', '');

        var code = getSelectedCode(provinceSelect);
        if (code) {
            loadMunicipalities(code);
        } else {
            clearSelect(municipalitySelect);
            clearSelect(barangaySelect);
        }
    });

    municipalitySelect.addEventListener('change', function () {
        barangaySelect.setAttribute('data-current', '');

        var code = getSelectedCode(municipalitySelect);
        if (code) {
            loadBarangays(code);
        } else {
            clearSelect(barangaySelect);
        }
    });

    // ===== Initialize =====
    loadRegions();

    }); // end turbo:load

})();
