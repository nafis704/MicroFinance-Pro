/**
 * MicroFinance Pro - Offline Detection & Automatic Synchronization
 */
const MFP_SYNC = (() => {
    let isSyncing = false;

    function generateUUID() {
        if (crypto && crypto.randomUUID) {
            return crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
            const r = (Math.random() * 16) | 0;
            const v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    async function updatePendingBadge() {
        try {
            const pending = await MFP_DB.getPendingPayments();
            const badge = document.getElementById('pendingSyncCount');
            if (badge) {
                badge.textContent = pending.length;
                badge.classList.toggle('d-none', pending.length === 0);
            }
        } catch (err) {
            console.error('IndexedDB badge error:', err);
        }
    }

    async function renderQueueTable() {
        const tbody = document.getElementById('offlineQueueTableBody');
        if (!tbody) return;

        const items = await MFP_DB.getAllPayments();
        if (items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No offline transactions in local queue.</td></tr>';
            return;
        }

        tbody.textContent = '';
        items.forEach((item) => {
            const tr = document.createElement('tr');

            const tdUuid = document.createElement('td');
            const codeEl = document.createElement('code');
            codeEl.className = 'small';
            codeEl.textContent = `${String(item.transaction_uuid || '').slice(0, 8)}...`;
            tdUuid.appendChild(codeEl);

            const tdBorrower = document.createElement('td');
            tdBorrower.className = 'fw-medium';
            tdBorrower.textContent = item.borrower_name || 'Borrower';

            const tdLoan = document.createElement('td');
            tdLoan.textContent = item.loan_code || `Loan #${item.loan_id}`;

            const tdAmount = document.createElement('td');
            tdAmount.className = 'fw-bold';
            tdAmount.textContent = `BDT ${Number(item.amount).toFixed(2)}`;

            const tdDate = document.createElement('td');
            tdDate.textContent = item.payment_date || '';

            const tdStatus = document.createElement('td');
            const badge = document.createElement('span');
            const badgeClass =
                item.sync_status === 'synced' ? 'bg-success' :
                item.sync_status === 'syncing' ? 'bg-info text-dark' :
                item.sync_status === 'failed' ? 'bg-danger' : 'bg-warning text-dark';
            badge.className = `badge ${badgeClass} text-capitalize`;
            badge.textContent = item.sync_status || 'pending';
            tdStatus.appendChild(badge);

            tr.append(tdUuid, tdBorrower, tdLoan, tdAmount, tdDate, tdStatus);
            tbody.appendChild(tr);
        });
    }

    async function syncPending() {
        if (isSyncing || !navigator.onLine) return;
        const pending = await MFP_DB.getPendingPayments();
        if (pending.length === 0) return;

        isSyncing = true;
        try {
            for (const p of pending) {
                await MFP_DB.updateStatus(p.transaction_uuid, 'syncing');
            }
            await renderQueueTable();

            const res = await fetch(`${window.APP_CONFIG.baseUrl}/api/sync.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.APP_CONFIG.csrfToken
                },
                body: JSON.stringify({ transactions: pending })
            });

            const data = await res.json();
            if (data.success && Array.isArray(data.results)) {
                let syncedCount = 0;
                for (const r of data.results) {
                    if (r.status === 'synced') {
                        await MFP_DB.updateStatus(r.transaction_uuid, 'synced', r.receipt_number);
                        syncedCount++;
                    } else {
                        await MFP_DB.updateStatus(r.transaction_uuid, 'failed');
                    }
                }
                if (syncedCount > 0 && window.showToast) {
                    window.showToast(`Synchronized ${syncedCount} offline payment(s) to server.`, 'success');
                }
            }
        } catch (err) {
            console.error('Sync failed:', err);
            for (const p of pending) {
                await MFP_DB.updateStatus(p.transaction_uuid, 'failed');
            }
        } finally {
            isSyncing = false;
            await updatePendingBadge();
            await renderQueueTable();
        }
    }

    return { generateUUID, updatePendingBadge, renderQueueTable, syncPending };
})();
