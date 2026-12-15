/**
 * MicroFinance Pro - Main Application UI, Charts & Payment Submission
 */
window.showToast = function (message, type = 'primary') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const el = document.createElement('div');
    el.className = `toast align-items-center text-bg-${type} border-0 show`;
    el.setAttribute('role', 'alert');
    const dFlex = document.createElement('div');
    dFlex.className = 'd-flex';
    const body = document.createElement('div');
    body.className = 'toast-body small';
    body.textContent = message;
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn-close btn-close-white me-2 m-auto';
    closeBtn.setAttribute('data-bs-dismiss', 'toast');
    dFlex.append(body, closeBtn);
    el.appendChild(dFlex);
    container.appendChild(el);
    setTimeout(() => el.remove(), 4500);
};

document.addEventListener('DOMContentLoaded', () => {
    // Register Service Worker
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register(`${window.APP_CONFIG.baseUrl}/service-worker.js`).catch(() => {});
    }

    // Mobile Sidebar Toggle
    const sidebar = document.getElementById('appSidebar');
    document.getElementById('sidebarToggle')?.addEventListener('click', () => sidebar?.classList.add('show'));
    document.getElementById('sidebarClose')?.addEventListener('click', () => sidebar?.classList.remove('show'));

    // Network Status Indicator
    const netBadge = document.getElementById('networkStatusBadge');
    function updateNetworkUI() {
        const online = navigator.onLine;
        if (netBadge) {
            netBadge.className = online
                ? 'badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-2'
                : 'badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2';
            netBadge.innerHTML = online
                ? '<i class="bi bi-wifi me-1"></i> Online'
                : '<i class="bi bi-wifi-off me-1"></i> Offline Mode';
        }
    }
    updateNetworkUI();
    window.addEventListener('online', () => {
        updateNetworkUI();
        window.showToast('Internet connection restored. Syncing pending payments...', 'info');
        MFP_SYNC.syncPending();
    });
    window.addEventListener('offline', () => {
        updateNetworkUI();
        window.showToast('You are offline. Payments will be saved locally.', 'warning');
    });

    // Initial Sync & Queue UI (recover any stale 'syncing' records from unexpected shutdown)
    MFP_DB.recoverStaleSyncing().then(() => {
        MFP_SYNC.updatePendingBadge();
        MFP_SYNC.renderQueueTable();
        if (navigator.onLine) {
            MFP_SYNC.syncPending();
        }
    });

    document.getElementById('manualSyncBtn')?.addEventListener('click', () => MFP_SYNC.syncPending());
    document.getElementById('syncNowQueueBtn')?.addEventListener('click', () => MFP_SYNC.syncPending());

    // Collect Payment Form
    const loanSelect = document.getElementById('loanSelect');
    const summaryBox = document.getElementById('loanSummaryBox');
    const amountInput = document.getElementById('paymentAmount');

    function updateLoanSummary() {
        if (!loanSelect) return;
        const opt = loanSelect.options[loanSelect.selectedIndex];
        if (!opt || !opt.value) {
            summaryBox?.classList.add('d-none');
            return;
        }
        summaryBox?.classList.remove('d-none');
        document.getElementById('summaryInstalment').textContent = `BDT ${Number(opt.dataset.instalment).toFixed(2)}`;
        document.getElementById('summaryRemaining').textContent = `BDT ${Number(opt.dataset.remaining).toFixed(2)}`;
        if (!amountInput.value) {
            amountInput.value = Number(opt.dataset.instalment).toFixed(2);
        }
    }
    loanSelect?.addEventListener('change', () => {
        amountInput.value = '';
        updateLoanSummary();
    });
    updateLoanSummary();

    const collectForm = document.getElementById('collectPaymentForm');
    collectForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const opt = loanSelect.options[loanSelect.selectedIndex];
        const loanId = Number(loanSelect.value);
        const amount = Number(amountInput.value);
        const remaining = Number(opt.dataset.remaining);
        const paymentDate = document.getElementById('paymentDate').value;
        const paymentMethod = document.getElementById('paymentMethod').value;
        const notes = document.getElementById('paymentNotes').value.trim();

        if (!loanId || amount <= 0) {
            window.showToast('Please select a borrower and enter a positive amount.', 'danger');
            return;
        }
        if (amount > remaining) {
            window.showToast(`Amount exceeds remaining balance of BDT ${remaining.toFixed(2)}.`, 'danger');
            return;
        }

        const uuid = MFP_SYNC.generateUUID();
        const payload = {
            transaction_uuid: uuid,
            loan_id: loanId,
            borrower_id: Number(opt.dataset.borrowerId),
            borrower_name: opt.dataset.borrowerName,
            loan_code: opt.dataset.loanCode,
            amount,
            payment_date: paymentDate,
            payment_method: paymentMethod,
            notes,
            sync_status: 'pending'
        };

        const receiptCard = document.getElementById('receiptCard');
        const receiptDetails = document.getElementById('receiptDetails');

        if (!navigator.onLine) {
            await MFP_DB.savePayment(payload);
            await MFP_SYNC.updatePendingBadge();
            window.showToast('Saved Offline in IndexedDB. Will sync automatically when online.', 'warning');
            receiptCard?.classList.remove('d-none');
            receiptDetails.textContent = '';
            const addRow = (label, value, isCode = false) => {
                const p = document.createElement('p');
                p.className = 'mb-1';
                const strong = document.createElement('strong');
                strong.textContent = `${label}: `;
                p.appendChild(strong);
                if (isCode) {
                    const code = document.createElement('code');
                    code.textContent = value;
                    p.appendChild(code);
                } else {
                    p.appendChild(document.createTextNode(value));
                }
                receiptDetails.appendChild(p);
            };
            addRow('Status', 'Saved Offline (Pending Sync)');
            addRow('Borrower', payload.borrower_name);
            addRow('Amount', `BDT ${amount.toFixed(2)}`);
            addRow('UUID', uuid, true);
            collectForm.reset();
            return;
        }

        try {
            const res = await fetch(`${window.APP_CONFIG.baseUrl}/api/payments.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.APP_CONFIG.csrfToken
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.success) {
                window.showToast(`Payment recorded! Receipt: ${data.receipt_number}`, 'success');
                receiptCard?.classList.remove('d-none');
                receiptDetails.textContent = '';
                const addRow = (label, value) => {
                    const p = document.createElement('p');
                    p.className = 'mb-1';
                    const strong = document.createElement('strong');
                    strong.textContent = `${label}: `;
                    p.appendChild(strong);
                    p.appendChild(document.createTextNode(value));
                    receiptDetails.appendChild(p);
                };
                addRow('Receipt #', data.receipt_number);
                addRow('Borrower', payload.borrower_name);
                addRow('Amount Paid', `BDT ${amount.toFixed(2)}`);
                addRow('New Balance', `BDT ${Number(data.new_remaining_balance).toFixed(2)}`);
                collectForm.reset();
            } else {
                window.showToast(data.message || 'Payment failed.', 'danger');
            }
        } catch (err) {
            await MFP_DB.savePayment(payload);
            await MFP_SYNC.updatePendingBadge();
            window.showToast('Network unreachable. Saved Offline in IndexedDB.', 'warning');
        }
    });

    // Branch Manager Dashboard Charts
    if (document.getElementById('dailyCollectionChart')) {
        fetch(`${window.APP_CONFIG.baseUrl}/api/dashboard.php`)
            .then((r) => r.json())
            .then((data) => {
                if (!data.success) return;

                new Chart(document.getElementById('dailyCollectionChart'), {
                    type: 'line',
                    data: {
                        labels: data.daily.map((d) => d.label),
                        datasets: [{
                            label: 'Daily Collection (BDT)',
                            data: data.daily.map((d) => Number(d.total)),
                            borderColor: '#0d9488',
                            backgroundColor: 'rgba(13, 148, 136, 0.12)',
                            fill: true,
                            tension: 0.35
                        }]
                    },
                    options: { responsive: true, plugins: { legend: { display: false } } }
                });

                new Chart(document.getElementById('monthlyCollectionChart'), {
                    type: 'bar',
                    data: {
                        labels: data.monthly.map((m) => m.label),
                        datasets: [{
                            label: 'Monthly Collection (BDT)',
                            data: data.monthly.map((m) => Number(m.total)),
                            backgroundColor: '#0f2744',
                            borderRadius: 6
                        }]
                    },
                    options: { responsive: true, plugins: { legend: { display: false } } }
                });

                new Chart(document.getElementById('statusDistributionChart'), {
                    type: 'doughnut',
                    data: {
                        labels: data.statusDistribution.map((s) => s.status.toUpperCase()),
                        datasets: [{
                            data: data.statusDistribution.map((s) => Number(s.count)),
                            backgroundColor: ['#0f2744', '#16a34a', '#dc2626']
                        }]
                    },
                    options: { responsive: true }
                });

                new Chart(document.getElementById('officerPerformanceChart'), {
                    type: 'bar',
                    data: {
                        labels: data.officerPerformance.map((o) => o.full_name),
                        datasets: [{
                            label: 'Total Collected (BDT)',
                            data: data.officerPerformance.map((o) => Number(o.total_collected)),
                            backgroundColor: '#0d9488',
                            borderRadius: 6
                        }]
                    },
                    options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
                });
            })
            .catch(() => {});
    }
});
