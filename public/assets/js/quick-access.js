(function () {
    'use strict';

    var root = document.querySelector('[data-quick-access]');
    if (!root) {
        return;
    }

    var panel = root.querySelector('[data-qa-panel]');
    var overlay = root.querySelector('[data-qa-overlay]');
    var openBtn = root.querySelector('[data-qa-open]');
    var closeBtn = root.querySelector('[data-qa-close]');
    var customerSelect = root.querySelector('[data-qa-customer]');
    var materialSelect = root.querySelector('[data-qa-material]');
    var input = root.querySelector('[data-qa-input]');
    var spinner = root.querySelector('[data-qa-spinner]');
    var results = root.querySelector('[data-qa-results]');
    var empty = root.querySelector('[data-qa-empty]');

    var optionsUrl = root.getAttribute('data-options-url');
    var searchUrl = root.getAttribute('data-search-url');
    var optionsLoaded = false;
    var lastFocused = null;
    var debounceTimer = null;
    var activeRequest = null;

    function setOpen(open) {
        root.classList.toggle('is-open', open);
        document.body.classList.toggle('qa-open', open);
        openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        panel.setAttribute('aria-hidden', open ? 'false' : 'true');

        if (open) {
            lastFocused = document.activeElement;
            if (!optionsLoaded) {
                loadOptions();
            }
            window.setTimeout(function () {
                closeBtn.focus();
            }, 30);
        } else if (lastFocused && typeof lastFocused.focus === 'function') {
            lastFocused.focus();
        }
    }

    function isOpen() {
        return root.classList.contains('is-open');
    }

    function fillSelect(select, items) {
        if (!select) {
            return;
        }
        items.forEach(function (item) {
            var option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = String(item.text || '');
            select.appendChild(option);
        });
    }

    function loadOptions() {
        if (!optionsUrl) {
            return;
        }
        optionsLoaded = true;
        fetch(optionsUrl, {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Request failed');
                }
                return response.json();
            })
            .then(function (data) {
                fillSelect(customerSelect, Array.isArray(data.customers) ? data.customers : []);
                fillSelect(materialSelect, Array.isArray(data.materials) ? data.materials : []);
                if (Array.isArray(data.vendor) && data.vendor.length) {
                    root.dataset.vendorOptions = JSON.stringify(data.vendor);
                }
            })
            .catch(function () {
                optionsLoaded = false;
            });
    }

    function showEmpty(message) {
        while (results.firstChild) {
            results.removeChild(results.firstChild);
        }
        var p = document.createElement('p');
        p.className = 'qa-empty';
        p.textContent = message;
        results.appendChild(p);
    }

    function renderResults(rows) {
        while (results.firstChild) {
            results.removeChild(results.firstChild);
        }

        if (!rows.length) {
            showEmpty('No matching transactions found.');
            return;
        }

        rows.forEach(function (row) {
            var link = document.createElement('a');
            link.className = 'qa-result';
            link.href = row.url || '#';

            var iconWrap = document.createElement('span');
            iconWrap.className = 'qa-result-icon';
            var icon = document.createElement('i');
            icon.className = 'bi bi-receipt-cutoff';
            icon.setAttribute('aria-hidden', 'true');
            iconWrap.appendChild(icon);

            var body = document.createElement('span');
            body.className = 'qa-result-body';

            var title = document.createElement('span');
            title.className = 'qa-result-title';
            title.textContent = row.transaction_id || ('#' + (row.id || ''));

            var metaBits = [];
            if (row.customer) {
                metaBits.push(row.customer);
            }
            if (row.material) {
                metaBits.push(row.material);
            }
            if (row.net !== null && row.net !== undefined) {
                metaBits.push(Number(row.net).toFixed(2) + ' net');
            }
            if (row.created_at) {
                metaBits.push(row.created_at);
            }

            var meta = document.createElement('span');
            meta.className = 'qa-result-meta';
            meta.textContent = metaBits.join(' · ');

            body.appendChild(title);
            body.appendChild(meta);

            var chevron = document.createElement('i');
            chevron.className = 'bi bi-chevron-right qa-result-chevron';
            chevron.setAttribute('aria-hidden', 'true');

            link.appendChild(iconWrap);
            link.appendChild(body);
            link.appendChild(chevron);
            results.appendChild(link);
        });
    }

    function runSearch() {
        var query = input ? input.value.trim() : '';
        var customerId = customerSelect ? customerSelect.value : '';
        var materialId = materialSelect ? materialSelect.value : '';

        if (!query && !customerId && !materialId) {
            showEmpty('Choose a customer or material, or start typing to search.');
            return;
        }

        if (activeRequest) {
            activeRequest.abort();
        }
        activeRequest = new AbortController();
        if (spinner) {
            spinner.hidden = false;
        }

        var params = new URLSearchParams();
        if (query) {
            params.set('search_text', query);
        }
        if (customerId) {
            params.set('customer_id', customerId);
        }
        if (materialId) {
            params.set('material_id', materialId);
        }

        fetch(searchUrl + '?' + params.toString(), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
            signal: activeRequest.signal
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Request failed');
                }
                return response.json();
            })
            .then(function (data) {
                renderResults(Array.isArray(data.data) ? data.data : []);
            })
            .catch(function (error) {
                if (error && error.name === 'AbortError') {
                    return;
                }
                showEmpty('Search is unavailable right now. Try again.');
            })
            .finally(function () {
                if (spinner) {
                    spinner.hidden = true;
                }
            });
    }

    function scheduleSearch() {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(runSearch, 350);
    }

    if (openBtn) {
        openBtn.addEventListener('click', function () {
            setOpen(true);
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            setOpen(false);
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            setOpen(false);
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isOpen()) {
            setOpen(false);
        }
    });

    panel.addEventListener('keydown', function (event) {
        if (event.key !== 'Tab') {
            return;
        }
        var focusable = Array.prototype.slice.call(
            panel.querySelectorAll('a[href], button:not([disabled]), select, input, [tabindex]:not([tabindex="-1"])')
        ).filter(function (el) {
            return el.offsetParent !== null;
        });
        if (!focusable.length) {
            return;
        }
        var first = focusable[0];
        var last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    var searchTile = root.querySelector('[data-qa-focus-search]');
    if (searchTile) {
        searchTile.addEventListener('click', function () {
            if (input) {
                input.focus();
                input.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    if (input) {
        input.addEventListener('input', scheduleSearch);
    }
    if (customerSelect) {
        customerSelect.addEventListener('change', runSearch);
    }
    if (materialSelect) {
        materialSelect.addEventListener('change', runSearch);
    }
})();
