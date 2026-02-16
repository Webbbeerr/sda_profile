/**
 * CRUD operations helper - SDA Profile Admin
 */
(function () {
    'use strict';

    // ===== Delete Modal (global functions — set once) =====
    window.openDeleteModal = function (name, action) {
        var modal = document.getElementById('deleteModal');
        var nameEl = document.getElementById('deleteItemName');
        var form = document.getElementById('deleteForm');
        if (modal && nameEl && form) {
            nameEl.textContent = name;
            form.action = action;
            modal.classList.add('open');
        }
    };

    window.closeDeleteModal = function () {
        var modal = document.getElementById('deleteModal');
        if (modal) {
            modal.classList.remove('open');
        }
    };

    // Close modal on overlay click (document-level — set once)
    document.addEventListener('click', function (e) {
        if (e.target && e.target.id === 'deleteModal') {
            closeDeleteModal();
        }
    });

    // Close modal on Escape key (document-level — set once)
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeDeleteModal();
        }
    });

    // ===== Per-page initialization (runs on each Turbo navigation) =====
    document.addEventListener('turbo:load', function () {

        // ===== Cascading Dropdowns (Mission → District → Church) =====
        var missionSelect = document.getElementById('mission');
        var districtSelect = document.getElementById('district');
        var churchSelect = document.getElementById('church');

        if (missionSelect && districtSelect) {
            missionSelect.addEventListener('change', function () {
                var selectedMission = this.value;

                // Filter districts
                districtSelect.value = '';
                var districtOpts = districtSelect.querySelectorAll('option[data-mission]');
                districtOpts.forEach(function (opt) {
                    opt.style.display = (!selectedMission || opt.getAttribute('data-mission') === selectedMission) ? '' : 'none';
                    if (opt.style.display === 'none' && opt.selected) {
                        opt.selected = false;
                    }
                });

                // Reset church if present
                if (churchSelect) {
                    churchSelect.value = '';
                    filterChurches('');
                }
            });

            if (districtSelect && churchSelect) {
                districtSelect.addEventListener('change', function () {
                    filterChurches(this.value);
                });
            }

            function filterChurches(selectedDistrict) {
                if (!churchSelect) return;
                var churchOpts = churchSelect.querySelectorAll('option[data-district]');
                churchOpts.forEach(function (opt) {
                    opt.style.display = (!selectedDistrict || opt.getAttribute('data-district') === selectedDistrict) ? '' : 'none';
                    if (opt.style.display === 'none' && opt.selected) {
                        opt.selected = false;
                    }
                });
            }
        }

        // ===== Client-side table search =====
        var searchInput = document.getElementById('searchInput');
        if (searchInput) {
            var debounceTimer;
            searchInput.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    filterTable();
                }, 300);
            });
        }

        // Filter selects (status, church, mission, district)
        var filterSelects = document.querySelectorAll('.filter-select');
        filterSelects.forEach(function (sel) {
            sel.addEventListener('change', function () {
                filterTable();
            });
        });

        function filterTable() {
            var search = searchInput ? searchInput.value.toLowerCase() : '';
            var table = document.querySelector('.table tbody');
            if (!table) return;

            var rows = table.querySelectorAll('tr');
            var visibleCount = 0;

            rows.forEach(function (row) {
                var text = row.textContent.toLowerCase();
                var match = !search || text.indexOf(search) !== -1;
                row.style.display = match ? '' : 'none';
                if (match) visibleCount++;
            });

            // Update count
            var countEl = document.querySelector('.data-table-count');
            if (countEl) {
                var entityName = countEl.textContent.replace(/\d+\s*/, '').trim();
                countEl.textContent = visibleCount + ' ' + entityName;
            }
        }

    });

})();
