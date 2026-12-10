/* Mapa del Sistema: grafo interactivo + filtros + detalle + flujos. */
(function () {
    'use strict';

    var DATA = window.__SYSTEM_MAP__ || { modules: [], nodes: [], edges: [], flows: [] };
    var moduleNames = {};
    (DATA.modules || []).forEach(function (m) { moduleNames[m.id] = m.name; });

    var graphEl = document.getElementById('sm-graph');
    var detailEl = document.getElementById('sm-detail');
    var flowDetailEl = document.getElementById('sm-flow-detail');
    var searchEl = document.getElementById('sm-search');
    var moduleEl = document.getElementById('sm-module');
    var typeEl = document.getElementById('sm-type');
    var flowEl = document.getElementById('sm-flow');
    var resetEl = document.getElementById('sm-reset');

    var cy = null;
    var graphReady = false;
    var pendingFlow = null;
    var pendingModule = null;

    function esc(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function typeLabel(type) {
        return ({ module: 'Módulo', controller: 'Controlador', service: 'Servicio', model: 'Modelo', view: 'Vista', route: 'Ruta' })[type] || type;
    }

    function moduleName(id) {
        return moduleNames[id] || id || '';
    }

    function bindFilter(inputId, selector) {
        var input = document.getElementById(inputId);
        if (!input) return;
        var items = Array.prototype.slice.call(document.querySelectorAll(selector));
        input.addEventListener('input', function () {
            var q = input.value.toLowerCase().trim();
            items.forEach(function (item) {
                var text = (item.getAttribute('data-search') || item.textContent || '').toLowerCase();
                item.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    function initGraph() {
        if (graphReady) return;
        graphReady = true;

        if (!graphEl) return;
        if (typeof window.cytoscape === 'undefined') {
            graphEl.innerHTML = '<div class="sm-graph-loading">No se pudo cargar Cytoscape.</div>';
            return;
        }

        var loading = graphEl.querySelector('.sm-graph-loading');
        if (loading) loading.remove();

        var elements = [];
        (DATA.nodes || []).forEach(function (n) {
            elements.push({
                data: {
                    id: n.id,
                    label: n.label,
                    type: n.type,
                    module: n.module,
                    description: n.description || '',
                    file: n.file || '',
                    methods: n.methods || [],
                    route: n.route || null,
                    files: n.files || [],
                },
            });
        });
        (DATA.edges || []).forEach(function (e) {
            elements.push({ data: { id: e.id, source: e.source, target: e.target, type: e.type, label: e.label } });
        });

        cy = window.cytoscape({
            container: graphEl,
            elements: elements,
            style: [
                { selector: 'node', style: {
                    'label': 'data(label)',
                    'font-size': 8,
                    'text-valign': 'bottom',
                    'text-halign': 'center',
                    'text-wrap': 'wrap',
                    'text-max-width': 120,
                    'color': '#334155',
                    'min-zoomed-font-size': 7,
                }},
                { selector: 'node[type="module"]', style: {
                    'background-color': '#0f172a',
                    'shape': 'round-rectangle',
                    'width': 56,
                    'height': 40,
                    'color': '#ffffff',
                    'font-size': 10,
                    'font-weight': 'bold',
                    'text-valign': 'center',
                    'text-max-width': 90,
                }},
                { selector: 'node[type="controller"]', style: { 'background-color': '#2563eb', 'shape': 'ellipse', 'width': 26, 'height': 26 } },
                { selector: 'node[type="service"]', style: { 'background-color': '#16a34a', 'shape': 'round-rectangle', 'width': 28, 'height': 22 } },
                { selector: 'node[type="model"]', style: { 'background-color': '#ea580c', 'shape': 'diamond', 'width': 26, 'height': 26 } },
                { selector: 'node[type="view"]', style: { 'background-color': '#7c3aed', 'shape': 'round-rectangle', 'width': 30, 'height': 20 } },
                { selector: 'node[type="route"]', style: { 'background-color': '#64748b', 'shape': 'ellipse', 'width': 13, 'height': 13, 'font-size': 6 } },
                { selector: 'edge', style: {
                    'width': 1,
                    'line-color': '#cbd5e1',
                    'target-arrow-color': '#cbd5e1',
                    'target-arrow-shape': 'triangle',
                    'arrow-scale': 0.7,
                    'curve-style': 'bezier',
                }},
                { selector: 'node.sm-dimmed', style: { 'opacity': 0.12 } },
                { selector: 'edge.sm-dimmed', style: { 'opacity': 0.06 } },
                { selector: 'node.sm-flow', style: { 'border-width': 3, 'border-color': '#f59e0b', 'opacity': 1 } },
                { selector: 'edge.sm-flow-edge', style: {
                    'width': 2.5,
                    'line-color': '#f59e0b',
                    'target-arrow-color': '#f59e0b',
                    'line-style': 'dashed',
                    'opacity': 1,
                }},
                { selector: 'node:selected', style: { 'border-width': 3, 'border-color': '#0f172a' } },
            ],
            layout: {
                name: 'cose',
                animate: false,
                randomize: true,
                fit: true,
                padding: 30,
                nodeRepulsion: 9000,
                idealEdgeLength: 110,
                edgeElasticity: 100,
                numIter: 1000,
                gravity: 0.2,
            },
        });

        cy.on('tap', 'node', function (event) {
            showDetail(event.target);
        });
        cy.on('tap', function (event) {
            if (event.target === cy) {
                cy.elements().unselect();
                if (detailEl) detailEl.innerHTML = '<p class="text-muted mb-0">Haz clic en un nodo del mapa para ver qué hace y con qué interactúa.</p>';
            }
        });

        setTimeout(function () { if (cy) cy.resize(); }, 80);
    }

    function matchesFilters(node, query, module, type) {
        var d = node.data();
        if (module !== 'all' && d.module !== module) return false;
        if (type !== 'all' && d.type !== type) return false;
        if (!query) return true;

        var parts = [d.label, d.id, d.description, d.file, d.module, d.type];
        if (d.route) parts.push(d.route.name, d.route.uri, d.route.action);
        (d.methods || []).forEach(function (m) { parts.push(m.name, m.description); });
        return parts.join(' ').toLowerCase().indexOf(query) !== -1;
    }

    function applyFilters(options) {
        if (!cy) return;
        options = options || {};
        var query = (searchEl ? searchEl.value : '').toLowerCase().trim();
        var module = moduleEl ? moduleEl.value : 'all';
        var type = typeEl ? typeEl.value : 'all';

        var visibleNodes = cy.nodes().filter(function (n) {
            return matchesFilters(n, query, module, type);
        });

        cy.batch(function () {
            cy.nodes().style('display', 'none');
            cy.edges().style('display', 'none');
            visibleNodes.style('display', 'element');
            cy.edges().filter(function (e) {
                return visibleNodes.contains(e.source()) && visibleNodes.contains(e.target());
            }).style('display', 'element');
        });

        if (options.fit && visibleNodes.length > 0) {
            cy.fit(visibleNodes, 40);
        }
    }

    function clearFlow() {
        if (cy) {
            cy.edges('.sm-flow-edge').remove();
            cy.elements().removeClass('sm-dimmed sm-flow');
        }
        if (flowEl) flowEl.value = '';
        if (flowDetailEl) {
            flowDetailEl.innerHTML = '<p class="text-muted mb-0">Selecciona un flujo para resaltar el recorrido.</p>';
        }
    }

    function highlightFlow(flowId) {
        if (!cy || !flowId) return;
        clearFlow();

        // Un flujo debe verse completo: limpiamos filtros antes de resaltar.
        if (searchEl) searchEl.value = '';
        if (moduleEl) moduleEl.value = 'all';
        if (typeEl) typeEl.value = 'all';
        applyFilters();

        var flow = (DATA.flows || []).filter(function (f) { return f.id === flowId; })[0];
        if (!flow) return;

        var nodes = [];
        (flow.steps || []).forEach(function (step) {
            var node = cy.getElementById(step.node);
            if (node && node.length > 0) nodes.push(node);
        });
        if (!nodes.length) return;

        cy.elements().addClass('sm-dimmed');
        nodes.forEach(function (n) { n.removeClass('sm-dimmed').addClass('sm-flow'); });

        for (var i = 0; i < nodes.length - 1; i++) {
            cy.add({
                group: 'edges',
                data: {
                    id: 'flow-' + flowId + '-' + i,
                    source: nodes[i].id(),
                    target: nodes[i + 1].id(),
                    label: '',
                },
                classes: 'sm-flow-edge',
            });
        }

        cy.fit(nodes, 60);
        if (flowEl) flowEl.value = flowId;

        if (flowDetailEl) {
            var html = '<strong>' + esc(flow.name) + '</strong>';
            if (flow.description) html += '<p class="small text-muted mt-1">' + esc(flow.description) + '</p>';
            html += '<ol class="sm-flow-steps">';
            (flow.steps || []).forEach(function (step) {
                html += '<li><strong>' + esc(step.label) + '</strong>';
                if (step.description) html += '<div class="text-muted small">' + esc(step.description) + '</div>';
                html += '</li>';
            });
            html += '</ol>';
            flowDetailEl.innerHTML = html;
        }
    }

    function showDetail(node) {
        if (!detailEl) return;
        var d = node.data();
        cy.elements().unselect();
        node.select();

        var html = '<div class="sm-detail-head"><span class="sm-type-badge sm-type-' + esc(d.type) + '">' + esc(typeLabel(d.type)) + '</span> <strong>' + esc(d.label) + '</strong></div>';
        html += '<div class="text-muted small mb-2">' + esc(moduleName(d.module)) + '</div>';
        if (d.description) html += '<p class="small">' + esc(d.description) + '</p>';
        if (d.file) html += '<div class="small mb-1"><i class="fas fa-file-code"></i> <code>' + esc(d.file) + '</code></div>';

        if (d.route) {
            html += '<div class="small mt-2"><span class="badge badge-light border">' + esc((d.route.methods || []).join('|')) + '</span> <code>/' + esc(d.route.uri) + '</code><br>';
            html += '<span class="text-muted">' + esc(d.route.name) + ' → ' + esc(d.route.action) + '</span></div>';
        }

        if (d.methods && d.methods.length) {
            html += '<hr><div class="small font-weight-bold mb-1">Métodos</div><ul class="sm-detail-methods">';
            d.methods.slice(0, 30).forEach(function (m) {
                html += '<li><code>' + esc(m.name) + '()</code>';
                if (m.description) html += ' <span class="text-muted">— ' + esc(m.description) + '</span>';
                html += '</li>';
            });
            html += '</ul>';
        }

        var related = [];
        var seen = {};
        node.connectedEdges().filter(function (e) { return e.visible(); }).forEach(function (e) {
            var other = e.source().id() === node.id() ? e.target() : e.source();
            if (!seen[other.id()]) {
                seen[other.id()] = true;
                related.push('<span class="badge badge-light border">' + esc(other.data('label')) + '</span>');
            }
        });
        if (related.length) {
            html += '<hr><div class="small font-weight-bold mb-1">Relacionado con</div><div class="sm-chips">' + related.join('') + '</div>';
        }

        detailEl.innerHTML = html;
    }

    function handleMapReady() {
        initGraph();
        setTimeout(function () {
            if (!cy) return;
            cy.resize();

            if (pendingFlow) {
                var flowId = pendingFlow;
                pendingFlow = null;
                highlightFlow(flowId);
            } else if (pendingModule) {
                var moduleId = pendingModule;
                pendingModule = null;
                if (moduleEl) moduleEl.value = moduleId;
                clearFlow();
                applyFilters({ fit: true });
            } else {
                applyFilters();
                if (cy.nodes(':visible').length) cy.fit(cy.nodes(':visible'), 40);
            }
        }, 80);
    }

    function showMapTab() {
        var link = document.getElementById('sm-tab-mapa-link');
        if (!link) return;
        if (link.classList.contains('active')) {
            handleMapReady();
        } else {
            link.click();
        }
    }

    // Tabs: inicializar el grafo cuando se muestra la pestaña Mapa.
    var mapLink = document.getElementById('sm-tab-mapa-link');
    if (mapLink) {
        mapLink.addEventListener('click', function () { setTimeout(handleMapReady, 140); });
    }
    document.addEventListener('shown.bs.tab', function (event) {
        if (event.target && event.target.getAttribute('href') === '#sm-mapa') {
            handleMapReady();
        }
    });

    // Filtros del grafo.
    if (searchEl) searchEl.addEventListener('input', function () { clearFlow(); applyFilters(); });
    if (moduleEl) moduleEl.addEventListener('change', function () { clearFlow(); applyFilters({ fit: true }); });
    if (typeEl) typeEl.addEventListener('change', function () { clearFlow(); applyFilters({ fit: true }); });
    if (flowEl) flowEl.addEventListener('change', function () {
        if (flowEl.value) {
            highlightFlow(flowEl.value);
        } else {
            clearFlow();
            applyFilters();
        }
    });
    if (resetEl) resetEl.addEventListener('click', function () {
        if (searchEl) searchEl.value = '';
        if (moduleEl) moduleEl.value = 'all';
        if (typeEl) typeEl.value = 'all';
        clearFlow();
        applyFilters();
        if (cy && cy.nodes(':visible').length) cy.fit(cy.nodes(':visible'), 40);
    });

    // Botones "Ver en mapa".
    Array.prototype.forEach.call(document.querySelectorAll('.sm-view-flow'), function (btn) {
        btn.addEventListener('click', function () {
            pendingFlow = btn.getAttribute('data-flow');
            showMapTab();
        });
    });
    Array.prototype.forEach.call(document.querySelectorAll('.sm-view-module'), function (btn) {
        btn.addEventListener('click', function () {
            pendingModule = btn.getAttribute('data-module');
            showMapTab();
        });
    });

    // Búsquedas de tablas/listas.
    bindFilter('sm-routes-search', '#sm-routes-table tbody tr');
    bindFilter('sm-classes-search', '#sm-clases .sm-class-card');
    bindFilter('sm-views-search', '#sm-vistas .sm-class-card');
})();
