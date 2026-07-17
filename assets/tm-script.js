/* Trovaprezzi Manager – admin JS */
(function ($) {
    'use strict';

    /* ── State ── */
    var state = {
        page: 1,
        pages: 1,
        total: 0,
        search: '',
        filter: 'all',
        loading: false,
        selected: new Set(),
        products: [],
        statsTotal: 0,
        statsPublished: 0,
    };

    /* ── Init ── */
    $(document).ready(function () {
        loadProducts();
        loadStats();
        scanLegacy();
        bindEvents();
    });

    /* ── Bind events ── */
    function bindEvents() {
        // Search (debounced)
        var searchTimer;
        $('#tm-search').on('input', function () {
            clearTimeout(searchTimer);
            var val = $(this).val();
            searchTimer = setTimeout(function () {
                state.search = val;
                state.page = 1;
                state.selected.clear();
                loadProducts();
            }, 350);
        });

        // Filter tabs
        $(document).on('click', '.tm-tab', function () {
            $('.tm-tab').removeClass('active');
            $(this).addClass('active');
            state.filter = $(this).data('filter');
            state.page = 1;
            state.selected.clear();
            loadProducts();
        });

        // Select all
        $(document).on('change', '#select-all', function () {
            var checked = this.checked;
            state.selected.clear();
            if (checked) {
                state.products.forEach(function (p) { state.selected.add(p.id); });
            }
            renderCheckboxes();
            updateBulkButtons();
        });

        // Row checkbox
        $(document).on('change', '.tm-row-check', function () {
            var id = parseInt($(this).val());
            if (this.checked) {
                state.selected.add(id);
            } else {
                state.selected.delete(id);
            }
            syncSelectAll();
            updateBulkButtons();
        });

        // Inline action buttons
        $(document).on('click', '.tm-action-btn', function () {
            var btn = $(this);
            var id  = parseInt(btn.closest('tr').data('id'));
            var act = btn.data('action');
            btn.prop('disabled', true).text('…');
            toggleProduct(id, act, function (ok, published) {
                if (ok) {
                    updateRow(id, published);
                    loadStats();
                    showToast(
                        published ? 'Prodotto aggiunto al feed ✓' : 'Prodotto rimosso dal feed ✓',
                        'success'
                    );
                } else {
                    btn.prop('disabled', false).text(act === 'add' ? '+ Aggiungi' : '✕ Rimuovi');
                    showToast('Errore durante l\'aggiornamento.', 'error');
                }
            });
        });

        // Bulk add
        $('#bulk-add').on('click', function () {
            bulkToggle('add');
        });

        // Bulk remove
        $('#bulk-remove').on('click', function () {
            bulkToggle('remove');
        });

        // Pagination
        $(document).on('click', '.tm-page-btn:not(.active):not(:disabled)', function () {
            state.page = parseInt($(this).data('page'));
            state.selected.clear();
            loadProducts();
        });
    }

    /* ── Scan for legacy global pa_trovaprezzi attributes ── */
    function scanLegacy() {
        $('#tm-repair-banner').removeClass('tm-state-ok tm-state-warning');
        $('#tm-repair-text').text('Verifica in corso del formato dell\'attributo Trovaprezzi su tutti i prodotti…');
        $('#tm-repair-btn').hide();
        $('#tm-scan-btn').prop('disabled', true).text('Verifica in corso…');

        $.post(TM.ajax_url, {
            action: 'tm_scan_legacy',
            nonce:  TM.nonce,
        }, function (res) {
            $('#tm-scan-btn').prop('disabled', false).text('🔍 Verifica ora');

            if (!res.success) {
                $('#tm-repair-banner').addClass('tm-state-warning');
                $('#tm-repair-text').html('Errore durante la verifica. Controlla la console del browser (F12) per i dettagli.');
                console.error('tm_scan_legacy error:', res);
                return;
            }

            state.legacyIds = res.data.ids || [];
            var count = res.data.count || 0;
            var diag  = res.data.diagnostics || {};

            console.log('Trovaprezzi scan diagnostics:', res.data);

            if (count > 0) {
                $('#tm-repair-banner').addClass('tm-state-warning');
                $('#tm-repair-text').html(
                    '⚠️ <strong>' + count + ' prodotti</strong> hanno l\'attributo Trovaprezzi salvato nel formato sbagliato ' +
                    '(usano <code>pa_trovaprezzi</code> o valore con maiuscole invece di <code>trovaprezzi</code> / <code>pubblicato</code>). Clicca "Ripara automaticamente" per correggerli.'
                );
                $('#tm-repair-btn').show();
            } else {
                $('#tm-repair-banner').addClass('tm-state-ok');
                var detail = diag.taxonomy_row_found
                    ? ' (tassonomia pa_trovaprezzi presente nel DB ma senza prodotti collegati)'
                    : ' (nessuna tassonomia pa_trovaprezzi trovata nel database, nessun valore con maiuscole)';
                $('#tm-repair-text').html(
                    '✓ Nessun prodotto con il formato sbagliato' + detail + '. Se il feed non trova i prodotti, usa "Correggi tutti i valori" per forzare l\'aggiornamento.'
                );
                $('#tm-repair-btn').hide();
            }
        }).fail(function (xhr) {
            $('#tm-scan-btn').prop('disabled', false).text('🔍 Verifica ora');
            $('#tm-repair-banner').addClass('tm-state-warning');
            $('#tm-repair-text').text('Errore di connessione durante la verifica (HTTP ' + xhr.status + ').');
        });
    }

    $(document).on('click', '#tm-scan-btn', scanLegacy);

    /* ── Repair button ── */
    $(document).on('click', '#tm-repair-btn', function () {
        var btn = $(this);
        var ids = state.legacyIds || [];
        if (!ids.length) return;

        btn.prop('disabled', true).text('Riparazione in corso…');
        showToast('Riparazione di ' + ids.length + ' prodotti in corso…');

        // Process in batches to avoid huge single requests on large catalogs
        var batchSize = 100;
        var batches = [];
        for (var i = 0; i < ids.length; i += batchSize) {
            batches.push(ids.slice(i, i + batchSize));
        }

        var totalRepaired = 0;
        function runBatch(idx) {
            if (idx >= batches.length) {
                btn.prop('disabled', false).text('🔧 Ripara automaticamente');
                showToast(totalRepaired + ' prodotti riparati ✓', 'success');
                loadProducts();
                loadStats();
                scanLegacy();
                return;
            }
            $.post(TM.ajax_url, {
                action:      'tm_repair_legacy',
                nonce:       TM.nonce,
                product_ids: batches[idx],
            }, function (res) {
                if (res.success) {
                    totalRepaired += res.data.repaired;
                }
                runBatch(idx + 1);
            }).fail(function () {
                runBatch(idx + 1);
            });
        }
        runBatch(0);
    });

    /* ── Fix-all button: force-corrects all products via WooCommerce API ── */
    $(document).on('click', '#tm-fix-all-btn', function () {
        var btn = $(this);
        btn.prop('disabled', true).text('Correzione in corso…');
        showToast('Correzione valori in corso su tutti i prodotti…');

        var totalFixed = 0;
        var page = 1;

        function runFixPage() {
            $.post(TM.ajax_url, {
                action: 'tm_fix_all',
                nonce:  TM.nonce,
                page:   page,
            }, function (res) {
                if (res.success) {
                    totalFixed += res.data.fixed;
                    if (res.data.has_more) {
                        page = res.data.next_page;
                        runFixPage();
                    } else {
                        btn.prop('disabled', false).text('⚡ Correggi tutti i valori');
                        showToast(totalFixed + ' prodotti corretti ✓', 'success');
                        loadProducts();
                        loadStats();
                        scanLegacy();
                    }
                } else {
                    btn.prop('disabled', false).text('⚡ Correggi tutti i valori');
                    showToast('Errore durante la correzione.', 'error');
                }
            }).fail(function () {
                btn.prop('disabled', false).text('⚡ Correggi tutti i valori');
                showToast('Errore di connessione.', 'error');
            });
        }
        runFixPage();
    });

    /* ── Load products ── */
    function loadProducts() {
        if (state.loading) return;
        state.loading = true;

        $('#tm-tbody').html(
            '<tr><td colspan="6" class="tm-loading"><span class="tm-spinner"></span>Caricamento…</td></tr>'
        );

        $.post(TM.ajax_url, {
            action:  'tm_get_products',
            nonce:   TM.nonce,
            page:    state.page,
            search:  state.search,
            filter:  state.filter,
        }, function (res) {
            state.loading = false;
            if (res.success) {
                state.products = res.data.products;
                state.pages    = res.data.pages;
                state.total    = res.data.total;
                renderTable();
                renderPagination();
            } else {
                $('#tm-tbody').html('<tr><td colspan="6" class="tm-empty">Errore nel caricamento dei prodotti.</td></tr>');
            }
        }).fail(function () {
            state.loading = false;
            $('#tm-tbody').html('<tr><td colspan="6" class="tm-empty">Errore di connessione.</td></tr>');
        });
    }

    /* ── Load stats ── */
    function loadStats() {
        // Re-use the get_products endpoint with high limit to count
        // For large stores we use a lightweight approach:
        // published: filter=published, get total; all: filter=all, get total
        $.post(TM.ajax_url, {
            action: 'tm_get_products',
            nonce:  TM.nonce,
            page:   1,
            filter: 'all',
            search: '',
        }, function (res) {
            if (res.success) {
                $('#stat-total').text(res.data.total);
            }
        });
        $.post(TM.ajax_url, {
            action: 'tm_get_products',
            nonce:  TM.nonce,
            page:   1,
            filter: 'published',
            search: '',
        }, function (res) {
            if (res.success) {
                // Count from returned products (may be partial page; use length)
                // If pages > 1 we'd need to sum, but for now show page 1 count as minimum
                // Actually res.data.products.length gives us page-1 only.
                // We store the total in a loop below.
                loadPublishedCount(1, 0);
            }
        });
    }

    function loadPublishedCount(page, accumulated) {
        $.post(TM.ajax_url, {
            action: 'tm_get_products',
            nonce:  TM.nonce,
            page:   page,
            filter: 'published',
            search: '',
        }, function (res) {
            if (res.success) {
                accumulated += res.data.products.length;
                if (page < res.data.pages) {
                    loadPublishedCount(page + 1, accumulated);
                } else {
                    $('#stat-published').text(accumulated);
                }
            }
        });
    }

    /* ── Render table ── */
    function renderTable() {
        if (!state.products.length) {
            $('#tm-tbody').html('<tr><td colspan="6" class="tm-empty">Nessun prodotto trovato.</td></tr>');
            updateBulkButtons();
            return;
        }

        var rows = state.products.map(function (p) {
            var checked  = state.selected.has(p.id) ? 'checked' : '';
            var selectedClass = state.selected.has(p.id) ? 'tm-row-selected' : '';

            var thumb = p.thumb
                ? '<img class="tm-thumb" src="' + p.thumb + '" alt="">'
                : '<div class="tm-thumb-placeholder">📦</div>';

            var badge = p.published
                ? '<span class="tm-badge tm-badge-yes"><span class="tm-badge-dot"></span>Nel feed</span>'
                : '<span class="tm-badge tm-badge-no"><span class="tm-badge-dot"></span>Non nel feed</span>';

            var actionBtn = p.published
                ? '<button class="tm-action-btn remove" data-action="remove">✕ Rimuovi</button>'
                : '<button class="tm-action-btn add"    data-action="add">+ Aggiungi</button>';

            return '<tr data-id="' + p.id + '" class="' + selectedClass + '">' +
                '<td class="tm-td-check"><input type="checkbox" class="tm-row-check" value="' + p.id + '" ' + checked + '></td>' +
                '<td>' +
                    '<div class="tm-product-cell">' +
                        thumb +
                        '<div>' +
                            '<a class="tm-product-name" href="' + p.edit_url + '" target="_blank">' + escHtml(p.name) + '</a>' +
                            '<span class="tm-sku">' + (p.sku ? 'SKU: ' + escHtml(p.sku) : '—') + '</span>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
                '<td>' + (p.sku ? escHtml(p.sku) : '—') + '</td>' +
                '<td>' + p.price + '</td>' +
                '<td>' + badge + '</td>' +
                '<td>' + actionBtn + '</td>' +
            '</tr>';
        });

        $('#tm-tbody').html(rows.join(''));
        syncSelectAll();
        updateBulkButtons();
    }

    /* ── Render pagination ── */
    function renderPagination() {
        if (state.pages <= 1) {
            $('#tm-pagination').html('');
            return;
        }

        var html = '';
        var p = state.page;
        var max = state.pages;

        html += pageBtn(p - 1, '‹ Prev', p === 1);

        if (p > 3) {
            html += pageBtn(1, '1');
            if (p > 4) html += '<span class="tm-page-ellipsis">…</span>';
        }

        for (var i = Math.max(1, p - 2); i <= Math.min(max, p + 2); i++) {
            html += pageBtn(i, i, false, i === p);
        }

        if (p < max - 2) {
            if (p < max - 3) html += '<span class="tm-page-ellipsis">…</span>';
            html += pageBtn(max, max);
        }

        html += pageBtn(p + 1, 'Succ ›', p === max);
        $('#tm-pagination').html(html);
    }

    function pageBtn(page, label, disabled, active) {
        var cls = 'tm-page-btn';
        if (active) cls += ' active';
        return '<button class="' + cls + '" data-page="' + page + '" ' + (disabled ? 'disabled' : '') + '>' + label + '</button>';
    }

    /* ── Toggle single product ── */
    function toggleProduct(id, action, cb) {
        $.post(TM.ajax_url, {
            action:     'tm_toggle',
            nonce:      TM.nonce,
            product_id: id,
            action_req: action,
        }, function (res) {
            if (res.success) {
                cb(true, res.data.published);
            } else {
                cb(false);
            }
        }).fail(function () { cb(false); });
    }

    /* ── Update a single row after toggle ── */
    function updateRow(id, published) {
        var row  = $('tr[data-id="' + id + '"]');
        var badge = published
            ? '<span class="tm-badge tm-badge-yes"><span class="tm-badge-dot"></span>Nel feed</span>'
            : '<span class="tm-badge tm-badge-no"><span class="tm-badge-dot"></span>Non nel feed</span>';
        var actionBtn = published
            ? '<button class="tm-action-btn remove" data-action="remove">✕ Rimuovi</button>'
            : '<button class="tm-action-btn add"    data-action="add">+ Aggiungi</button>';

        row.find('td:nth-child(5)').html(badge);
        row.find('td:nth-child(6)').html(actionBtn);

        // Update local state
        var prod = state.products.find(function (p) { return p.id === id; });
        if (prod) prod.published = published;

        // If filter active, optionally remove row
        if (state.filter === 'published' && !published) {
            row.fadeOut(300, function () { $(this).remove(); });
        } else if (state.filter === 'unpublished' && published) {
            row.fadeOut(300, function () { $(this).remove(); });
        }
    }

    /* ── Bulk toggle ── */
    function bulkToggle(action) {
        var ids = Array.from(state.selected);
        if (!ids.length) return;

        $('#bulk-add, #bulk-remove').prop('disabled', true);
        showToast('Aggiornamento in corso…');

        $.post(TM.ajax_url, {
            action:      'tm_bulk_toggle',
            nonce:       TM.nonce,
            product_ids: ids,
            action_req:  action,
        }, function (res) {
            if (res.success) {
                res.data.forEach(function (item) {
                    updateRow(item.product_id, item.published);
                });
                state.selected.clear();
                renderCheckboxes();
                syncSelectAll();
                updateBulkButtons();
                loadStats();
                showToast(
                    action === 'add'
                        ? ids.length + ' prodotti aggiunti al feed ✓'
                        : ids.length + ' prodotti rimossi dal feed ✓',
                    'success'
                );
            } else {
                showToast('Errore durante l\'aggiornamento.', 'error');
                updateBulkButtons();
            }
        }).fail(function () {
            showToast('Errore di connessione.', 'error');
            updateBulkButtons();
        });
    }

    /* ── Checkbox helpers ── */
    function renderCheckboxes() {
        $('.tm-row-check').each(function () {
            var id = parseInt($(this).val());
            this.checked = state.selected.has(id);
            $(this).closest('tr').toggleClass('tm-row-selected', state.selected.has(id));
        });
    }

    function syncSelectAll() {
        var total  = state.products.length;
        var sel    = state.selected.size;
        var allChk = document.getElementById('select-all');
        if (!allChk) return;
        allChk.checked       = total > 0 && sel === total;
        allChk.indeterminate = sel > 0 && sel < total;
    }

    function updateBulkButtons() {
        var hasSel = state.selected.size > 0;
        $('#bulk-add, #bulk-remove').prop('disabled', !hasSel);
        if (hasSel) {
            $('#tm-selected-count').text(state.selected.size + ' selezionati');
        } else {
            $('#tm-selected-count').text('');
        }
    }

    /* ── Toast ── */
    var toastTimer;
    function showToast(msg, type) {
        var toast = $('#tm-toast');
        toast.removeClass('success error').text(msg);
        if (type) toast.addClass(type);
        toast.addClass('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.removeClass('show'); }, 3000);
    }

    /* ── Utility ── */
    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

})(jQuery);
