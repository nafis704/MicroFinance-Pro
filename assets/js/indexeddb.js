/**
 * MicroFinance Pro - IndexedDB Wrapper for Offline Payment Queue
 */
const MFP_DB = (() => {
    const DB_NAME = 'MicroFinanceProDB';
    const DB_VERSION = 1;
    const STORE_NAME = 'offline_payments';

    function openDB() {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open(DB_NAME, DB_VERSION);
            request.onupgradeneeded = (e) => {
                const db = e.target.result;
                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    const store = db.createObjectStore(STORE_NAME, { keyPath: 'transaction_uuid' });
                    store.createIndex('sync_status', 'sync_status', { unique: false });
                }
            };
            request.onsuccess = (e) => resolve(e.target.result);
            request.onerror = (e) => reject(e.target.error);
        });
    }

    async function savePayment(payment) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            tx.objectStore(STORE_NAME).put(payment);
            tx.oncomplete = () => resolve(payment);
            tx.onerror = (e) => reject(e.target.error);
        });
    }

    async function getAllPayments() {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const req = tx.objectStore(STORE_NAME).getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = (e) => reject(e.target.error);
        });
    }

    async function getPendingPayments() {
        const all = await getAllPayments();
        return all.filter((p) => p.sync_status === 'pending' || p.sync_status === 'failed');
    }

    async function updateStatus(uuid, status, receiptNumber = null) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            const store = tx.objectStore(STORE_NAME);
            const getReq = store.get(uuid);
            getReq.onsuccess = () => {
                const record = getReq.result;
                if (record) {
                    record.sync_status = status;
                    if (receiptNumber) record.receipt_number = receiptNumber;
                    store.put(record);
                }
            };
            tx.oncomplete = () => resolve();
            tx.onerror = (e) => reject(e.target.error);
        });
    }

    async function recoverStaleSyncing() {
        const all = await getAllPayments();
        const stale = all.filter((p) => p.sync_status === 'syncing');
        for (const item of stale) {
            await updateStatus(item.transaction_uuid, 'pending');
        }
        return stale.length;
    }

    return { savePayment, getAllPayments, getPendingPayments, updateStatus, recoverStaleSyncing };
})();
