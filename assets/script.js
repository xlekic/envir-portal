// =============== assets/script.js (Corrected with Dynamic Language Links) ===============

// Global variables to hold active visualization instances
window.activeMaps = [];
window.activeCharts = [];
window.activeDataTables = [];

/**
 * NEW: Destroys all active visualization components to prevent conflicts during SPA navigation.
 */
function destroyPageComponents() {
    // Destroy all active Leaflet maps
    if (window.activeMaps && window.activeMaps.length) {
        console.log(`Destroying ${window.activeMaps.length} old map(s).`);
        window.activeMaps.forEach(map => map.remove());
        window.activeMaps = [];
    }

    // Destroy all active Chart.js charts
    if (window.activeCharts && window.activeCharts.length) {
        console.log(`Destroying ${window.activeCharts.length} old chart(s).`);
        window.activeCharts.forEach(chart => chart.destroy());
        window.activeCharts = [];
    }

    // Destroy all active DataTables
    if (window.activeDataTables && window.activeDataTables.length) {
        console.log(`Destroying ${window.activeDataTables.length} old table(s).`);
        window.activeDataTables.forEach(table => table.destroy());
        window.activeDataTables = [];
    }
}


/**
 * NEW: Updates the language switcher links to reflect the current page URL.
 * This function is called every time the page changes.
 */
function updateLanguageSwitcherLinks() {
    const currentUrl = new URL(window.location.href);
    const langLinks = document.querySelectorAll('ul[aria-labelledby="languageSwitcher"] a');

    langLinks.forEach(link => {
        const langCode = link.dataset.lang;
        if (langCode) {
            const searchParams = new URLSearchParams(currentUrl.search);
            searchParams.set('lang', langCode);
            link.href = currentUrl.pathname + '?' + searchParams.toString();
        }
    });
}

/**
 * Main function to handle loading page content dynamically via AJAX.
 * @param {string} url - The URL of the page to load.
 * @param {boolean} pushState - Whether to add the new URL to the browser's history.
 */
const loadPage = async (url, pushState = true) => {
    // Destroy any existing page components (maps, charts, etc.) before loading new content
    destroyPageComponents();

    const contentContainer = document.getElementById("main-content-container");
    if (!contentContainer) {
        console.error("Fatal Error: Main content container #main-content-container not found.");
        return;
    }

    // Show loading state immediately
    contentContainer.innerHTML = `
        <div class="container mt-4">
            <div class="text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">${jt('loading')}</span>
                </div>
                <p class="mt-2 text-muted">${jt('js_loading_page_content')}</p>
            </div>
        </div>
    `;
    contentContainer.style.opacity = 1;

    try {
        const urlObject = new URL(url, window.location.origin);
        if (urlObject.searchParams.get('page') === 'obligations' && !urlObject.searchParams.has('limit')) {
            const savedLimit = sessionStorage.getItem('itemsPerPage');
            if (savedLimit) {
                urlObject.searchParams.set('limit', savedLimit);
            }
        }
        const finalUrl = urlObject.toString();

        const response = await fetch(finalUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-cache' // Prevent browser from caching the AJAX response
        });
        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);

        // Expect a JSON response now, not HTML
        const responseData = await response.json();

        // Explicitly set the visualization configs from the response
        window.vizConfigs = responseData.page_data.vizConfigs || {};

        if (pushState) {
            history.pushState({ path: finalUrl }, '', finalUrl);
        }

        contentContainer.style.opacity = 0;
        setTimeout(() => {
            // Inject the HTML from the JSON response
            contentContainer.innerHTML = responseData.html;
            contentContainer.style.opacity = 1;

            const newTitle = contentContainer.querySelector('h1');
            if (newTitle) {
                document.title = 'enviR - ' + newTitle.textContent.trim();
            }

            initializeDynamicScripts();

            // **NEW**: Update language links every time a new page is loaded via AJAX.
            updateLanguageSwitcherLinks();

            // **FIX**: Scroll to top when new page content is loaded
            window.scrollTo(0, 0);

            // **FIX**: Initialize comprehensive obligation content if detected
            setTimeout(() => {
                const comprehensivePageMarker = contentContainer.querySelector('#comprehensive-obligation-page');
                if (comprehensivePageMarker) {
                    initializeComprehensiveObligation();
                    if (typeof initializeComprehensiveObligationNavigation === 'function') {
                        initializeComprehensiveObligationNavigation();
                    }
                }
            }, 200);
        }, 150);

    } catch (error) {
        console.error('Error fetching page:', error);
        contentContainer.innerHTML = `<div class="container mt-4"><p class="alert alert-danger">${jt('js_error_loading_content')}</p></div>`;
        contentContainer.style.opacity = 1;
    }
};

/**
 * Initializes all JavaScript event listeners for the DYNAMIC content.
 */
function initializeDynamicScripts() {
    // --- Event listener for stakeholder card footers (obligations and contacts) ---
    const stakeholderDiagram = document.querySelector(".stakeholder-diagram");
    if (stakeholderDiagram) {
        stakeholderDiagram.addEventListener('click', function (event) {
            // Handle Obligations Toggle
            const toggleObligationsBtn = event.target.closest('.toggle-obligations-btn');
            if (toggleObligationsBtn) {
                const list = toggleObligationsBtn.nextElementSibling;
                if (list) {
                    list.classList.toggle('expanded');
                    toggleObligationsBtn.textContent = list.classList.contains('expanded')
                        ? jt('js_hide_obligations')
                        : `${jt('js_show_obligations')} (${list.querySelectorAll('li').length})`;
                }
            }

            // Handle Contacts Toggle
            const toggleContactsBtn = event.target.closest('.toggle-contacts-btn');
            if (toggleContactsBtn) {
                const list = toggleContactsBtn.nextElementSibling;
                if (list) {
                    list.classList.toggle('expanded');
                    toggleContactsBtn.textContent = list.classList.contains('expanded')
                        ? jt('js_hide_contacts')
                        : `${jt('js_show_contacts')} (${list.querySelectorAll('li').length})`;
                }
            }
        });
    }

    // --- Obligations Page Logic: Table Sorting Only ---
    const obligationsTable = document.getElementById("sortable-table");
    if (obligationsTable) {
        const thead = obligationsTable.querySelector("thead");

        thead.addEventListener("click", function (event) {
            const header = event.target.closest(".sortable");
            if (header) {
                const columnIndex = Array.from(header.parentNode.children).indexOf(header);
                sortTableByColumn(obligationsTable, columnIndex);
            }
        });
    }

    // Make table rows clickable
    const clickableRows = document.querySelectorAll('.clickable-row');
    clickableRows.forEach(row => {
        row.addEventListener('click', function(e) {
            // Don't navigate if clicking on a link or button
            if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON' ||
                e.target.closest('a') || e.target.closest('button')) {
                return;
            }

            // Get the URL from data-href attribute
            const url = this.getAttribute('data-href');
            if (url) {
                window.location.href = url;
            }
        });

        // Add cursor pointer to indicate clickability
        row.style.cursor = 'pointer';

        // Add hover effect (subtle background change)
        row.addEventListener('mouseenter', function() {
            this.style.backgroundColor = 'rgba(248, 249, 250, 0.5)'; // More subtle hover
        });

        row.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
        });
    });

    // --- Filter Form Logic ---
    const filtersForm = document.getElementById('filters-form');
    if (filtersForm) {
        filtersForm.addEventListener('change', (event) => {
            if (event.target.matches('.auto-submit-checkbox, .auto-submit-select')) {
                const formData = new FormData(filtersForm);
                const params = new URLSearchParams(formData);
                loadPage(`${filtersForm.action}?${params.toString()}`);
            }
        });
    }

    // --- Items Per Page Form Logic ---
    const limitSelect = document.getElementById('limit-select');
    if(limitSelect) {
        limitSelect.addEventListener('change', function() {
            sessionStorage.setItem('itemsPerPage', this.value);
            const form = this.closest('form');
            if(form) {
                 const formData = new FormData(form);
                 const params = new URLSearchParams(formData);
                 loadPage(`${form.action}?${params.toString()}`);
            }
        });
    }

    // --- Matrix Hover Effects ---
    const matrix = document.getElementById('responsibilityMatrix');
    if (matrix) {
        const clearHighlights = () => {
            matrix.querySelectorAll('.highlight').forEach(el => el.classList.remove('highlight'));
        };

        matrix.addEventListener('mouseover', (event) => {
            const cell = event.target.closest('th, td');
            if (!cell) return;

            clearHighlights();

            const parentRow = cell.parentElement;

            // Find the row and column classes from the hovered cell
            const rowClass = Array.from(parentRow.classList).find(c => c.startsWith('row-h-'));
            const colClasses = Array.from(cell.classList).filter(c => c.startsWith('col-h-'));

            // Highlight the row if it's a body row
            if (rowClass) {
                matrix.querySelectorAll('.' + rowClass + ' > th, .' + rowClass + ' > td').forEach(
                    el => {
                        el.classList.add('highlight');
                    });
            }

            // Highlight the column(s) if they exist
            if (colClasses.length > 0) {
                colClasses.forEach(colClass => {
                    matrix.querySelectorAll('.' + colClass).forEach(el => {
                        el.classList.add('highlight');
                    });
                });
            }
        });

        matrix.addEventListener('mouseout', clearHighlights);
    }
}

/**
 * Main DOMContentLoaded listener to set up STATIC event listeners.
 */
document.addEventListener("DOMContentLoaded", function () {
    // --- Global handler for expandable text ---
    document.body.addEventListener('click', function(event) {
        const toggleLink = event.target.closest('.toggle-text-visibility');
        if (toggleLink) {
            event.preventDefault();
            const container = toggleLink.closest('.expandable-text');
            if (container) {
                const shortText = container.querySelector('.short-text');
                const fullText = container.querySelector('.full-text');

                if (shortText && fullText) {
                    shortText.classList.toggle('hidden-by-default');
                    fullText.classList.toggle('hidden-by-default');

                    const isExpanded = !fullText.classList.contains('hidden-by-default');
                    toggleLink.textContent = isExpanded ? toggleLink.dataset.lessText : toggleLink.dataset.moreText;
                }
            }
        }
    });

    // --- Global Click Handler for Navigation (Gatekeeper Logic) ---
    document.body.addEventListener("click", function (event) {
        const link = event.target.closest("a");
        if (!link || !link.href) return;

        // NEW: If the link is a placeholder for a JS action, let the default event handle it.
        // This prevents the SPA router from hijacking DataTables pagination, etc.
        if (link.getAttribute('href') === '#') {
            return;
        }

        const url = new URL(link.href, window.location.origin);

        // This is the "gatekeeper". If any of these are true, we let the browser handle the click.
        if (url.searchParams.has('lang') || url.origin !== window.location.origin || link.target === '_blank' || link.dataset.bsToggle || link.classList.contains('no-spa')) {
            return;
        }

        // Otherwise, we handle it with AJAX.
        event.preventDefault();
        loadPage(link.href);
    });

    // --- Browser History (Back/Forward) Handler ---
    window.addEventListener("popstate", function (event) {
        if (event.state && event.state.path) {
            loadPage(event.state.path, false);
        } else {
            loadPage(window.location.href, false);
        }
        // **NEW**: Update language links when using back/forward buttons.
        updateLanguageSwitcherLinks();
        // **FIX**: Scroll to top when using browser back/forward buttons
        window.scrollTo(0, 0);
    });
    
    // --- Select2 Global Search (Static element in header) ---
    const globalSearch = $('#global-search');
    if (globalSearch.length) {
    globalSearch.select2({
        theme: 'bootstrap-5',
        placeholder: jt('js_search_placeholder'),
        dropdownParent: globalSearch.parent(),
        minimumInputLength: 2,
        language: {
            inputTooShort: function (args) {
                return jt('js_input_too_short');
            }
        },
        ajax: {
                url: 'api/select2_search.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term, // search term
                        lang: document.documentElement.lang || 'en'
                    };
                },
                processResults: function (data, params) {
                    return {
                        results: data.results
                    };
                },
                cache: true
            },
            templateResult: function (data) {
                if (data.loading) {
                    return data.text;
                }
                // For group titles
                if (data.children) {
                    return data.text;
                }
                // For items
                return $('<span>').text(data.text);
            },
            templateSelection: function (data) {
                return data.text || jt('js_search_placeholder');
            }
        }).on('select2:select', function (e) {
            const data = e.params.data;
            if (!data) return;

            // Handle different item types from search results
            let url = '';
            if (data.item_type === 'obligation') {
                const obligationId = data.item_id;
                url = `index.php?page=comprehensive_obligation&id=${obligationId}`;
            } else if (data.item_type === 'topic') {
                const topicId = data.item_id;
                url = `index.php?page=obligations&topic_id=${topicId}`;
            } else if (data.url) {
                // Fallback for items that have a hardcoded URL
                url = data.url;
            }

            if (url) {
                // Navigate directly like a regular link to avoid AJAX loading issues
                window.location.href = url;
            }

            // Close the dropdown after selection and clear it
            globalSearch.val(null).trigger('change');
        });
    }


    // Initial script initialization for the first page load
    initializeDynamicScripts();
    // **NEW**: Set the initial language links correctly when the page first loads.
    updateLanguageSwitcherLinks();

    // **FIX**: Check for comprehensive obligation page on initial load
    setTimeout(() => {
        const comprehensivePageMarker = document.querySelector('#comprehensive-obligation-page');
        if (comprehensivePageMarker) {
            initializeComprehensiveObligation();
            if (typeof initializeComprehensiveObligationNavigation === 'function') {
                initializeComprehensiveObligationNavigation();
            }
        }
    }, 200);
});


/**
 * Initialize comprehensive obligation page components (maps, charts, tables)
 */
function initializeComprehensiveObligation() {
    console.log('Initializing comprehensive obligation components...');
    const vizConfigs = window.vizConfigs || {};

    // Initialize all maps
    document.querySelectorAll('.map-container').forEach(mapContainer => {
        const index = parseInt(mapContainer.id.split('_')[1], 10);
        const mapConfig = vizConfigs.map?.[index]?.config;
        if (!mapConfig) {
            console.error(`Map configuration for index ${index} not found.`);
            return;
        }

        try {
            const map = L.map(mapContainer.id).setView(mapConfig.center || [44.0, 18.0], mapConfig.zoom || 7);
            let tileLayerUrl = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
            if (mapConfig.basemap === 'satellite') {
                tileLayerUrl = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
            }
            L.tileLayer(tileLayerUrl, { attribution: '...' }).addTo(map);

            if (mapConfig.geojson) {
                L.geoJSON(mapConfig.geojson, {
                    onEachFeature: (feature, layer) => {
                        if (feature.properties) {
                            let popupContent = '';
                            for (const key in feature.properties) {
                                popupContent += `<strong>${key}:</strong> ${feature.properties[key]}<br>`;
                            }
                            layer.bindPopup(popupContent);
                        }
                    }
                }).addTo(map);
            }

            window.activeMaps.push(map);
            setTimeout(() => map.invalidateSize(), 100); // Ensure map renders correctly
            console.log(`Map ${index} initialized.`);
        } catch (e) {
            console.error(`Error initializing map ${index}:`, e);
        }
    });

    // Initialize all charts
    document.querySelectorAll('.chart-canvas').forEach(chartCanvas => {
        const index = parseInt(chartCanvas.id.split('_')[1], 10);
        const chartConfig = vizConfigs.chart?.[index]?.config;
        if (!chartConfig || !chartConfig.chartData) {
            console.error(`Chart configuration for index ${index} is invalid.`);
            return;
        }

        try {
            const chart = new Chart(chartCanvas.getContext('2d'), chartConfig.chartData);
            window.activeCharts.push(chart);
            console.log(`Chart ${index} initialized.`);
        } catch(e) {
            console.error(`Error initializing chart ${index}:`, e);
        }
    });

    // Initialize all data tables
    document.querySelectorAll('.data-table-container').forEach(tableElement => {
        const index = parseInt(tableElement.id.split('_')[1], 10);
        const tableConfig = vizConfigs.table?.[index]?.config;
        if (!tableConfig || !tableConfig.rows || !tableConfig.headers) {
            console.error(`Table configuration for index ${index} is invalid.`);
            return;
        }

        try {
            const columns = tableConfig.headers.map(h => ({ data: h.key, title: h.label }));
            const dataTable = $(tableElement).DataTable({
                data: tableConfig.rows,
                columns: columns,
                responsive: true,
                destroy: true
            });
            window.activeDataTables.push(dataTable);
            console.log(`Table ${index} initialized.`);
        } catch(e) {
            console.error(`Error initializing table ${index}:`, e);
        }
    });
}

/**
 * Global function to sort table columns.
 */
function sortTableByColumn(table, columnIndex) {
    // ... (This function remains unchanged, you can copy it from your existing file)
    const tbody = table.querySelector("tbody");
    const rows = Array.from(tbody.querySelectorAll("tr:not(.obligation-details-row)"));
    const header = table.querySelector(`th:nth-child(${columnIndex + 1})`);
    const isAsc = !header.classList.contains("sorted-asc");

    table.querySelectorAll("th.sortable").forEach(th => th.classList.remove("sorted-asc", "sorted-desc"));
    header.classList.toggle("sorted-asc", isAsc);
    header.classList.toggle("sorted-desc", !isAsc);

    tbody.querySelectorAll(".obligation-details-row").forEach(detail => detail.remove());
    tbody.querySelectorAll(".obligation-row").forEach(r => r.classList.remove("table-active"));

    rows.sort((a, b) => {
        const aText = a.querySelector(`td:nth-child(${columnIndex + 1})`).textContent.trim().toLowerCase();
        const bText = b.querySelector(`td:nth-child(${columnIndex + 1})`).textContent.trim().toLowerCase();
        if (aText < bText) return isAsc ? -1 : 1;
        if (aText > bText) return isAsc ? 1 : -1;
        return 0;
    });

    rows.forEach(row => tbody.appendChild(row));
}

function shareObligation() {
    const shareData = {
        title: document.title,
        text: 'Check out this obligation: ' + (document.querySelector('h1')?.textContent || ''),
        url: window.location.href
    };

    if (navigator.share) {
        navigator.share(shareData).then(() => {
            console.log('Successfully shared');
        }).catch((error) => {
            console.error('Error sharing:', error);
        });
    } else {
        // Fallback for browsers that do not support the Web Share API
        navigator.clipboard.writeText(window.location.href).then(() => {
            alert('Link copied to clipboard!');
        }).catch(err => {
            console.error('Failed to copy link: ', err);
            alert('Failed to copy link.');
        });
    }
}
