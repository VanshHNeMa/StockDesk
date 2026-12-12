(function () {
  'use strict';

  // Theme initialization & toggle
  const root = document.documentElement;
  const savedTheme = localStorage.getItem('stockdesk-theme');
  if (savedTheme === 'dark' || savedTheme === 'light') {
    root.setAttribute('data-theme', savedTheme);
  }
  const themeBtn = document.getElementById('theme-toggle');
  if (themeBtn) {
    const syncIcon = function () {
      const isDark = root.getAttribute('data-theme') === 'dark';
      themeBtn.innerHTML = isDark
        ? '<i class="bi bi-sun" aria-hidden="true"></i>'
        : '<i class="bi bi-moon-stars" aria-hidden="true"></i>';
    };
    syncIcon();
    themeBtn.addEventListener('click', function () {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      localStorage.setItem('stockdesk-theme', next);
      syncIcon();
      if (typeof window.__stockdeskRenderCharts === 'function') {
        window.__stockdeskRenderCharts();
      }
    });
  }

  // Show/hide password toggle
  document.querySelectorAll('.toggle-password').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const input = document.getElementById(btn.getAttribute('data-target'));
      if (!input) return;
      const isPassword = input.type === 'password';
      input.type = isPassword ? 'text' : 'password';
      btn.textContent = isPassword ? 'Hide' : 'Show';
    });
  });

  // Mobile sidebar drawer toggle
  const sidebar = document.getElementById('app-sidebar');
  const mobileToggle = document.getElementById('mobile-nav-toggle');
  if (sidebar && mobileToggle) {
    mobileToggle.addEventListener('click', function () {
      sidebar.classList.toggle('open');
    });
  }

  // Notification Center dropdown
  const notifBtn = document.getElementById('notif-toggle');
  const notifPanel = document.getElementById('notif-panel');
  if (notifBtn && notifPanel) {
    notifBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      const willOpen = notifPanel.classList.contains('d-none');
      notifPanel.classList.toggle('d-none', !willOpen);
      notifBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!notifPanel.contains(e.target) && e.target !== notifBtn) {
        notifPanel.classList.add('d-none');
        notifBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // Product Detail Slide-Over Drawer
  const drawer = document.getElementById('product-drawer');
  const drawerBackdrop = document.getElementById('drawer-backdrop');
  const drawerClose = document.getElementById('drawer-close');
  const drawerSku = document.getElementById('drawer-sku');
  const drawerTitle = document.getElementById('drawer-title');
  const drawerBody = document.getElementById('drawer-body');

  function escHtml(str) {
    const div = document.createElement('div');
    div.textContent = str == null ? '' : String(str);
    return div.innerHTML;
  }

  function closeDrawer() {
    if (!drawer) return;
    drawer.classList.remove('open');
    drawer.setAttribute('aria-hidden', 'true');
    if (drawerBackdrop) drawerBackdrop.classList.add('d-none');
  }

  function openProductDrawer(productId) {
    if (!drawer || !drawerBody) return;
    drawer.classList.add('open');
    drawer.setAttribute('aria-hidden', 'false');
    if (drawerBackdrop) drawerBackdrop.classList.remove('d-none');
    drawerSku.textContent = 'LOADING...';
    drawerTitle.textContent = 'Product Details';
    drawerBody.innerHTML = '<div class="empty-state">Loading product details...</div>';

    fetch('api/product_detail.php?id=' + encodeURIComponent(productId))
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.error || !data.product) {
          drawerBody.innerHTML = '<div class="alert alert-danger">' + escHtml(data.error || 'Not found') + '</div>';
          return;
        }
        const p = data.product;
        const onHand = Number(p.quantity);
        const incoming = Number(p.incoming_qty);
        const reserved = Number(p.reserved_qty);
        const forecast = onHand + incoming - reserved;
        drawerSku.textContent = p.sku + ' · ' + p.category_name;
        drawerTitle.textContent = p.product_name;

        let html = '';
        html += '<div class="drawer-grid">';
        html += '<div class="drawer-stat"><small>On Hand</small><strong>' + onHand + '</strong></div>';
        html += '<div class="drawer-stat"><small>Forecasted</small><strong>' + forecast + '</strong></div>';
        html += '<div class="drawer-stat"><small>Selling Price</small><strong>₹' + Number(p.selling_price).toFixed(2) + '</strong></div>';
        if (data.can_edit && p.purchase_price != null) {
          html += '<div class="drawer-stat"><small>Cost Price</small><strong>₹' + Number(p.purchase_price).toFixed(2) + '</strong></div>';
        } else {
          html += '<div class="drawer-stat"><small>Minimum Stock</small><strong>' + Number(p.minimum_stock) + '</strong></div>';
        }
        html += '</div>';

        if (p.description) {
          html += '<div><div class="eyebrow mb-1">DESCRIPTION</div><p class="small muted mb-0">' + escHtml(p.description) + '</p></div>';
        }

        html += '<div><div class="eyebrow mb-2">LINKED SUPPLIERS</div>';
        if (!data.suppliers.length) {
          html += '<p class="small muted mb-0">No suppliers linked yet.</p>';
        } else {
          html += '<div class="d-grid gap-2">';
          data.suppliers.forEach(function (s) {
            const supPrice = (data.can_edit && s.supplier_price != null) ? '<strong>₹' + Number(s.supplier_price).toFixed(2) + '</strong>' : '';
            html += '<div class="drawer-stat d-flex justify-content-between align-items-center"><span><b>' + escHtml(s.supplier_name) + '</b><small>' + escHtml(s.phone || s.email || '') + '</small></span>' + supPrice + '</div>';
          });
          html += '</div>';
        }
        html += '</div>';

        if (data.is_logged_in) {
          html += '<div><div class="eyebrow mb-2">RECENT PURCHASES</div>';
          if (!data.purchases.length) {
            html += '<p class="small muted mb-0">No purchase history.</p>';
          } else {
            html += '<div class="d-grid gap-1">';
            data.purchases.forEach(function (pu) {
              const rateText = (data.can_edit && pu.unit_price != null) ? ' @ ₹' + Number(pu.unit_price).toFixed(2) : '';
              html += '<a class="cmd-item border" href="index.php?page=purchase-' + Number(pu.purchase_id) + '"><div><b>PO #' + Number(pu.purchase_id) + ' · ' + escHtml(pu.supplier_name) + '</b><small>' + Number(pu.quantity) + ' units' + rateText + '</small></div><span class="status status-' + escHtml(pu.status) + '">' + escHtml(pu.status) + '</span></a>';
            });
            html += '</div>';
          }
          html += '</div>';

          html += '<div><div class="eyebrow mb-2">STOCK MOVEMENT TIMELINE</div>';
          if (!data.movements.length) {
            html += '<p class="small muted mb-0">No stock movements recorded.</p>';
          } else {
            html += '<div class="d-grid gap-1">';
            data.movements.forEach(function (m) {
              const sign = ['purchase_in', 'adjustment_in', 'reversal_in'].includes(m.transaction_type) ? '+' : '−';
              html += '<div class="drawer-stat d-flex justify-content-between align-items-center"><div><b>' + escHtml(m.transaction_type.replace('_', ' ')) + '</b><small>' + escHtml(m.remarks || m.full_name) + '</small></div><strong>' + sign + Number(m.quantity) + '</strong></div>';
            });
            html += '</div>';
          }
          html += '</div>';
        }

        if (data.can_edit) {
          html += '<a class="btn btn-primary w-100" href="index.php?page=products&edit=' + Number(p.product_id) + '">Edit Product</a>';
        }
        drawerBody.innerHTML = html;
      })
      .catch(function () {
        drawerBody.innerHTML = '<div class="alert alert-danger">Failed to load product details.</div>';
      });
  }

  if (drawerClose) drawerClose.addEventListener('click', closeDrawer);
  if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeDrawer);
  document.addEventListener('click', function (e) {
    const link = e.target.closest('.product-link[data-product-id]');
    if (link) {
      e.preventDefault();
      openProductDrawer(link.getAttribute('data-product-id'));
    }
  });

  // Global Command Palette (Ctrl + K)
  const cmdBackdrop = document.getElementById('cmd-backdrop');
  const cmdOpenBtn = document.getElementById('cmd-open-btn');
  const cmdCloseBtn = document.getElementById('cmd-close-btn');
  const cmdInput = document.getElementById('cmd-input');
  const cmdResults = document.getElementById('cmd-results');
  let cmdTimer;

  function openCmd() {
    if (!cmdBackdrop || !cmdInput) return;
    cmdBackdrop.classList.remove('d-none');
    cmdInput.value = '';
    cmdInput.focus();
    runCmdSearch('');
  }
  function closeCmd() {
    if (!cmdBackdrop) return;
    cmdBackdrop.classList.add('d-none');
  }

  function runCmdSearch(q) {
    if (!cmdResults) return;
    fetch('api/search.php?q=' + encodeURIComponent(q))
      .then(function (r) { return r.json(); })
      .then(function (data) {
        const items = data.results || [];
        if (!items.length) {
          cmdResults.innerHTML = '<div class="cmd-hint">No matching records found.</div>';
          return;
        }
        let html = '';
        let lastGroup = '';
        items.forEach(function (it) {
          if (it.group !== lastGroup) {
            html += '<div class="cmd-group">' + escHtml(it.group) + '</div>';
            lastGroup = it.group;
          }
          if (it.action === 'drawer') {
            html += '<div class="cmd-item" data-drawer-id="' + Number(it.id) + '"><div><b>' + escHtml(it.title) + '</b><small>' + escHtml(it.subtitle) + '</small></div><span class="sku-pill">Details</span></div>';
          } else {
            html += '<a class="cmd-item" href="' + escHtml(it.url) + '"><div><b>' + escHtml(it.title) + '</b><small>' + escHtml(it.subtitle) + '</small></div><i class="bi bi-arrow-right"></i></a>';
          }
        });
        cmdResults.innerHTML = html;
      })
      .catch(function () {
        cmdResults.innerHTML = '<div class="cmd-hint">Search unavailable.</div>';
      });
  }

  if (cmdOpenBtn) cmdOpenBtn.addEventListener('click', openCmd);
  if (cmdCloseBtn) cmdCloseBtn.addEventListener('click', closeCmd);
  if (cmdBackdrop) {
    cmdBackdrop.addEventListener('click', function (e) {
      if (e.target === cmdBackdrop) closeCmd();
      const drawerTrigger = e.target.closest('[data-drawer-id]');
      if (drawerTrigger) {
        const pid = drawerTrigger.getAttribute('data-drawer-id');
        closeCmd();
        openProductDrawer(pid);
      }
    });
  }
  if (cmdInput) {
    cmdInput.addEventListener('input', function () {
      clearTimeout(cmdTimer);
      const val = cmdInput.value.trim();
      cmdTimer = setTimeout(function () { runCmdSearch(val); }, 150);
    });
  }
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      if (cmdBackdrop && cmdBackdrop.classList.contains('d-none')) openCmd();
      else closeCmd();
    } else if (e.key === 'Escape') {
      closeCmd();
      closeDrawer();
    }
  });

  // Products List / Kanban view mode toggle
  const listView = document.getElementById('products-list-view');
  const kanbanView = document.getElementById('products-kanban-view');
  const viewButtons = document.querySelectorAll('[data-view-mode]');
  if (listView && kanbanView && viewButtons.length) {
    const applyView = function (mode) {
      const isKanban = mode === 'kanban';
      listView.classList.toggle('d-none', isKanban);
      kanbanView.classList.toggle('d-none', !isKanban);
      viewButtons.forEach(function (btn) {
        btn.classList.toggle('active', btn.getAttribute('data-view-mode') === mode);
      });
    };
    const savedView = localStorage.getItem('stockdesk-product-view');
    if (savedView === 'kanban' || savedView === 'list') applyView(savedView);
    viewButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const mode = btn.getAttribute('data-view-mode');
        localStorage.setItem('stockdesk-product-view', mode);
        applyView(mode);
      });
    });
  }

  // Confirmation prompt for destructive or irreversible forms
  document.addEventListener('submit', function (event) {
    const form = event.target;
    if (form && form.matches('form[data-confirm]')) {
      const msg = form.getAttribute('data-confirm');
      if (msg && !window.confirm(msg)) {
        event.preventDefault();
      }
    }
  });

  // CSV export on Reports page
  const exportBtn = document.getElementById('export-csv-btn');
  if (exportBtn) {
    exportBtn.addEventListener('click', function () {
      const table = document.querySelector('#report-table');
      if (!table) return;
      const rows = Array.from(table.querySelectorAll('tr')).map(function (tr) {
        return Array.from(tr.querySelectorAll('th, td')).map(function (cell) {
          const text = cell.innerText.replace(/\s+/g, ' ').trim();
          return '"' + text.replace(/"/g, '""') + '"';
        }).join(',');
      });
      const blob = new Blob([rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = (exportBtn.getAttribute('data-filename') || 'report') + '.csv';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    });
  }

  // Dashboard Interactive Charts (Chart.js)
  const chartInstances = [];
  function renderDashboardCharts() {
    const payloadEl = document.getElementById('dashboard-charts-data');
    if (!payloadEl || typeof window.Chart === 'undefined') return;

    while (chartInstances.length) {
      const c = chartInstances.pop();
      if (c && typeof c.destroy === 'function') c.destroy();
    }

    let payload;
    try {
      payload = JSON.parse(payloadEl.textContent || '{}');
    } catch (e) {
      return;
    }

    const styles = getComputedStyle(document.documentElement);
    const ink = (styles.getPropertyValue('--muted') || '#64748b').trim();
    const grid = (styles.getPropertyValue('--line') || '#e2e8f0').trim();
    const primary = (styles.getPropertyValue('--primary') || '#ea580c').trim();
    const teal = (styles.getPropertyValue('--teal') || '#0d9488').trim();
    const info = (styles.getPropertyValue('--info') || '#2563eb').trim();
    const amber = (styles.getPropertyValue('--amber') || '#d97706').trim();
    const palette = [primary, teal, info, amber, '#8b5cf6', '#ec4899'];

    const fmtInr = function (v) {
      return '₹' + Number(v || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });
    };

    if (payload.role === 'admin') {
      const cashflowEl = document.getElementById('chart-cashflow');
      if (cashflowEl && Array.isArray(payload.monthly_cashflow)) {
        const rows = payload.monthly_cashflow;
        chartInstances.push(new window.Chart(cashflowEl, {
          type: 'bar',
          data: {
            labels: rows.map(function (r) { return r.short; }),
            datasets: [
              { label: 'Revenue', data: rows.map(function (r) { return r.revenue; }), backgroundColor: primary, borderRadius: 6 },
              { label: 'Purchase Spend', data: rows.map(function (r) { return r.spend; }), backgroundColor: info, borderRadius: 6 },
              { label: 'Est. Profit', data: rows.map(function (r) { return r.profit; }), type: 'line', borderColor: teal, backgroundColor: teal, tension: 0.3, borderWidth: 2.5, pointRadius: 3 }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: ink, boxWidth: 12, font: { size: 11 } } } },
            scales: {
              x: { ticks: { color: ink, font: { size: 11 } }, grid: { display: false } },
              y: { beginAtZero: true, ticks: { color: ink, font: { size: 11 }, callback: fmtInr }, grid: { color: grid } }
            }
          }
        }));
      }

      const dailyEl = document.getElementById('chart-daily-sales');
      if (dailyEl && Array.isArray(payload.daily_sales)) {
        const rows = payload.daily_sales;
        chartInstances.push(new window.Chart(dailyEl, {
          type: 'line',
          data: {
            labels: rows.map(function (r) { return r.date; }),
            datasets: [
              {
                label: 'Daily Revenue',
                data: rows.map(function (r) { return r.revenue; }),
                borderColor: teal,
                backgroundColor: 'rgba(13, 148, 136, 0.14)',
                fill: true,
                tension: 0.35,
                borderWidth: 2.5,
                pointRadius: 3
              },
              {
                label: 'Orders',
                data: rows.map(function (r) { return r.orders; }),
                yAxisID: 'yOrders',
                borderColor: primary,
                backgroundColor: primary,
                borderDash: [4, 4],
                tension: 0.3,
                borderWidth: 2,
                pointRadius: 2
              }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: ink, boxWidth: 12, font: { size: 11 } } } },
            scales: {
              x: { ticks: { color: ink, font: { size: 10 }, maxRotation: 0 }, grid: { display: false } },
              y: { beginAtZero: true, ticks: { color: ink, font: { size: 11 }, callback: fmtInr }, grid: { color: grid } },
              yOrders: { position: 'right', beginAtZero: true, ticks: { color: ink, precision: 0, font: { size: 10 } }, grid: { display: false } }
            }
          }
        }));
      }

      const catEl = document.getElementById('chart-category-rev');
      if (catEl && Array.isArray(payload.category_revenue)) {
        const rows = payload.category_revenue;
        const hasSales = rows.some(function (r) { return Number(r.revenue) > 0; });
        chartInstances.push(new window.Chart(catEl, {
          type: 'doughnut',
          data: {
            labels: rows.map(function (r) { return r.category_name; }),
            datasets: [{
              data: hasSales ? rows.map(function (r) { return r.revenue; }) : rows.map(function () { return 1; }),
              backgroundColor: rows.map(function (_, idx) { return hasSales ? palette[idx % palette.length] : grid; }),
              borderWidth: 0
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
              legend: { position: 'bottom', labels: { color: ink, boxWidth: 10, font: { size: 11 } } },
              tooltip: {
                callbacks: {
                  label: function (ctx) {
                    return hasSales ? ctx.label + ': ' + fmtInr(ctx.parsed) : ctx.label + ': ₹0';
                  }
                }
              }
            }
          }
        }));
      }

      const movEl = document.getElementById('chart-movements');
      if (movEl && Array.isArray(payload.movement_mix) && payload.movement_mix.length) {
        const rows = payload.movement_mix;
        chartInstances.push(new window.Chart(movEl, {
          type: 'bar',
          data: {
            labels: rows.map(function (r) { return String(r.transaction_type).replace(/_/g, ' '); }),
            datasets: [{
              label: 'Units',
              data: rows.map(function (r) { return Number(r.units); }),
              backgroundColor: rows.map(function (r) {
                return String(r.transaction_type).endsWith('_in') ? teal : primary;
              }),
              borderRadius: 6
            }]
          },
          options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
              x: { beginAtZero: true, ticks: { color: ink, precision: 0, font: { size: 11 } }, grid: { color: grid } },
              y: { ticks: { color: ink, font: { size: 11 } }, grid: { display: false } }
            }
          }
        }));
      }
    } else if (payload.role === 'staff') {
      const staffEl = document.getElementById('chart-staff-activity');
      if (staffEl && Array.isArray(payload.staff_daily)) {
        const rows = payload.staff_daily;
        chartInstances.push(new window.Chart(staffEl, {
          type: 'bar',
          data: {
            labels: rows.map(function (r) { return r.date; }),
            datasets: [
              { label: 'Units Sold', data: rows.map(function (r) { return r.units; }), backgroundColor: primary, borderRadius: 6 },
              { label: 'Completed Orders', data: rows.map(function (r) { return r.orders; }), type: 'line', borderColor: teal, backgroundColor: teal, tension: 0.3, borderWidth: 2.5, pointRadius: 3 }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: ink, boxWidth: 12, font: { size: 11 } } } },
            scales: {
              x: { ticks: { color: ink, font: { size: 11 } }, grid: { display: false } },
              y: { beginAtZero: true, ticks: { color: ink, precision: 0, font: { size: 11 } }, grid: { color: grid } }
            }
          }
        }));
      }
    }
  }
  window.__stockdeskRenderCharts = renderDashboardCharts;
  renderDashboardCharts();

  if (typeof window.jQuery === 'undefined') return;
  const $ = window.jQuery;
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

  function buildInlineAction(actionName, productId, label, extraClass, confirmMsg) {
    const form = $('<form method="post" action="actions.php" class="inline-form">');
    if (confirmMsg) form.attr('data-confirm', confirmMsg);
    $('<input type="hidden" name="csrf">').val(csrfToken).appendTo(form);
    $('<input type="hidden" name="action">').val(actionName).appendTo(form);
    $('<input type="hidden" name="return_page" value="products">').appendTo(form);
    $('<input type="hidden" name="product_id">').val(Number(productId)).appendTo(form);
    $('<button class="link-button" type="submit">').addClass(extraClass || '').text(label).appendTo(form);
    return form;
  }

  let searchTimer;
  $('#product-search').on('input', function () {
    const query = this.value.trim();
    const cat = $('#product-cat-filter').val() || 0;
    const status = $('#product-status-filter').val() || '';
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      $.getJSON('api/products.php', { q: query, cat: cat, status: status }).done(function (response) {
        const body = $('#product-rows');
        if (!body.length) return;
        body.empty();
        if (!response.rows.length) {
          const tr = $('<tr>');
          $('<td colspan="7" class="text-center muted">').text('No matching products found.').appendTo(tr);
          body.append(tr);
          return;
        }
        response.rows.forEach(function (p) {
          const tr = $('<tr>');
          $('<td>')
            .append($('<a href="#" class="product-link fw-bold">').attr('data-product-id', Number(p.product_id)).text(p.product_name))
            .append($('<small>').text(p.description || ''))
            .appendTo(tr);
          $('<td>').append($('<span class="sku-pill">').text(p.sku)).appendTo(tr);
          $('<td>').text(p.category_name).appendTo(tr);
          const priceTd = $('<td>').append($('<b>').text('₹' + Number(p.selling_price).toFixed(2)));
          if (response.can_edit && p.purchase_price != null) {
            priceTd.append($('<small>').text('Cost ₹' + Number(p.purchase_price).toFixed(2)));
          }
          priceTd.appendTo(tr);
          const isLow = Number(p.quantity) <= Number(p.minimum_stock);
          const stockTd = $('<td>').toggleClass('text-danger fw-bold', isLow);
          stockTd.append(document.createTextNode(Number(p.quantity) + ' '));
          stockTd.append($('<small>').text('/ min ' + Number(p.minimum_stock)));
          stockTd.appendTo(tr);

          const statusLabel = p.status.charAt(0).toUpperCase() + p.status.slice(1);
          $('<td>').append($('<span>').addClass('status status-' + p.status).text(statusLabel)).appendTo(tr);

          const actions = $('<td>').addClass('actions');
          if (response.can_edit) {
            $('<a>').text('Edit').attr('href', 'index.php?page=products&edit=' + Number(p.product_id)).appendTo(actions);
            buildInlineAction('toggle_product', p.product_id, p.status === 'active' ? 'Deactivate' : 'Activate', '', 'Change status for ' + p.product_name + '?').appendTo(actions);
            buildInlineAction('delete_product', p.product_id, 'Delete', 'text-danger', 'Permanently delete ' + p.product_name + '?').appendTo(actions);
          }
          actions.appendTo(tr);
          body.append(tr);
        });
      });
    }, 180);
  });

  $('input[name="unit_price"]').on('input', function () {
    $(this).removeAttr('data-autofilled');
  });

  $('select[name="product_id"]').on('change', function () {
    const selected = this.options[this.selectedIndex];
    const field = $(this).closest('form').find('input[name="unit_price"]');
    if (selected && selected.dataset.price && field.length && (!field.val() || field.attr('data-autofilled') === '1')) {
      field.val(selected.dataset.price).attr('data-autofilled', '1');
    }
  });

  $('select[name="supplier_id"]').on('change', function () {
    const price = $('input[name="supplier_price"]');
    price.prop('required', this.value !== '0');
  }).trigger('change');
})();
