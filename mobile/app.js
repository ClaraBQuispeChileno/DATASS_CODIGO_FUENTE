const API_BASE = '../api/index.php?route=';
const DB_NAME = 'sgmcr-mobile';
const DB_VERSION = 1;
const POINTS = ['Reservorio', 'Primera Vivienda', 'Vivienda Intermedia', 'Ultima Vivienda'];

const state = {
    token: localStorage.getItem('sgmcr_token') || '',
    user: JSON.parse(localStorage.getItem('sgmcr_user') || 'null'),
    catalogs: { centros: [], sistemas: [], jass: [] },
    gps: POINTS.map(() => null),
};

const els = {
    loginView: document.getElementById('loginView'),
    appView: document.getElementById('appView'),
    loginForm: document.getElementById('loginForm'),
    loginEmail: document.getElementById('loginEmail'),
    loginPassword: document.getElementById('loginPassword'),
    logoutBtn: document.getElementById('logoutBtn'),
    refreshCatalogsBtn: document.getElementById('refreshCatalogsBtn'),
    syncBtn: document.getElementById('syncBtn'),
    fichaForm: document.getElementById('fichaForm'),
    centroSelect: document.getElementById('centroSelect'),
    sistemaSelect: document.getElementById('sistemaSelect'),
    jassSelect: document.getElementById('jassSelect'),
    fechaRegistro: document.getElementById('fechaRegistro'),
    establecimientoSalud: document.getElementById('establecimientoSalud'),
    observacion: document.getElementById('observacion'),
    pointsList: document.getElementById('pointsList'),
    evidenciasInput: document.getElementById('evidenciasInput'),
    clearFormBtn: document.getElementById('clearFormBtn'),
    pendingCount: document.getElementById('pendingCount'),
    syncedCount: document.getElementById('syncedCount'),
    catalogState: document.getElementById('catalogState'),
    queueList: document.getElementById('queueList'),
    queueHint: document.getElementById('queueHint'),
    connectionState: document.getElementById('connectionState'),
    toast: document.getElementById('toast'),
};

const accountDatabases = new Map();

function openDb(accountId = state.user?.id) {
    if (!accountId) return Promise.reject(new Error('Inicia sesión para acceder a tus fichas.'));
    const name = DB_NAME + '-account-' + accountId;
    if (accountDatabases.has(name)) return accountDatabases.get(name);
    const dbPromise = new Promise((resolve, reject) => {
        const request = indexedDB.open(name, DB_VERSION);
        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains('catalogs')) db.createObjectStore('catalogs');
            if (!db.objectStoreNames.contains('queue')) db.createObjectStore('queue', { keyPath: 'client_uuid' });
            if (!db.objectStoreNames.contains('synced')) db.createObjectStore('synced', { keyPath: 'client_uuid' });
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => {
            accountDatabases.delete(name);
            reject(request.error);
        };
    });
    accountDatabases.set(name, dbPromise);
    return dbPromise;
}

async function storePut(storeName, value, key) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(storeName, 'readwrite');
        const store = tx.objectStore(storeName);
        key === undefined ? store.put(value) : store.put(value, key);
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
}

async function storeGet(storeName, key) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(storeName, 'readonly');
        const request = tx.objectStore(storeName).get(key);
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function storeAll(storeName) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(storeName, 'readonly');
        const request = tx.objectStore(storeName).getAll();
        request.onsuccess = () => resolve(request.result || []);
        request.onerror = () => reject(request.error);
    });
}

async function confirmSync(accountId, item, data) {
    const db = await openDb(accountId);
    return new Promise((resolve, reject) => {
        const tx = db.transaction(['queue', 'synced'], 'readwrite');
        tx.objectStore('synced').put({ ...item, server: data, synced_at: new Date().toISOString() });
        tx.objectStore('queue').delete(item.client_uuid);
        tx.oncomplete = () => resolve();
        tx.onabort = () => reject(tx.error || new Error('No se pudo guardar la confirmación.'));
    });
}

async function api(route, options = {}) {
    const response = await fetch(`${API_BASE}${encodeURIComponent(route)}`, {
        ...options,
        headers: {
            'Content-Type': 'application/json',
            ...(state.token ? { Authorization: `Bearer ${state.token}` } : {}),
            ...(options.headers || {}),
        },
    });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok || payload.ok === false) {
        throw new Error(payload.error || 'No se pudo completar la operación.');
    }
    return payload;
}

function uuid(prefix) {
    const value = crypto.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(16).slice(2)}`;
    return `${prefix}-${value}`;
}

function today() {
    return new Date().toISOString().slice(0, 10);
}

function showToast(message, isError = false) {
    els.toast.textContent = message;
    els.toast.classList.toggle('error', isError);
    els.toast.classList.add('show');
    window.clearTimeout(showToast.timer);
    showToast.timer = window.setTimeout(() => els.toast.classList.remove('show'), 3200);
}

function setOnlineState() {
    const online = navigator.onLine;
    els.connectionState.textContent = online ? 'En línea' : 'Sin conexión';
    els.connectionState.classList.toggle('online', online);
}

function renderShell() {
    const logged = Boolean(state.token && ['Técnico', 'Usuario externo'].includes(state.user?.rol));
    els.loginView.classList.toggle('hidden', logged);
    els.appView.classList.toggle('hidden', !logged);
}

function renderPoints() {
    els.pointsList.innerHTML = POINTS.map((point, index) => `
        <article class="point-card" data-point="${index}">
            <h3>${point}</h3>
            <div class="point-grid">
                <label>Hora
                    <input type="time" class="point-time" value="${new Date().toTimeString().slice(0, 5)}">
                </label>
                <label>Cloro mg/L
                    <input type="number" min="0" step="0.01" class="point-cloro" inputmode="decimal">
                </label>
                <label>Persona atendió
                    <input type="text" class="point-persona">
                </label>
                <label>DNI
                    <input type="text" class="point-dni" inputmode="numeric">
                </label>
            </div>
            <div class="gps-row">
                <div class="gps-value" id="gpsValue${index}">GPS no capturado</div>
                <button type="button" class="ghost-btn gps-btn" data-index="${index}">GPS</button>
            </div>
        </article>
    `).join('');

    document.querySelectorAll('.gps-btn').forEach(btn => {
        btn.addEventListener('click', () => captureGps(Number(btn.dataset.index)));
    });
}

function fillSelect(select, items, labeler) {
    const current = select.value;
    select.innerHTML = '<option value="">Seleccionar</option>' + items.map(item => (
        `<option value="${item.id}">${labeler(item)}</option>`
    )).join('');
    select.value = current;
}

function filterDependentCatalogs() {
    const centroId = Number(els.centroSelect.value || 0);
    const sistemas = centroId ? state.catalogs.sistemas.filter(item => Number(item.centro_poblado_id) === centroId) : state.catalogs.sistemas;
    const jass = centroId ? state.catalogs.jass.filter(item => Number(item.centro_poblado_id) === centroId) : state.catalogs.jass;
    fillSelect(els.sistemaSelect, sistemas, item => `${item.nombre} (${item.tipo_sistema || 'Sistema'})`);
    fillSelect(els.jassSelect, jass, item => item.nombre);
}

async function loadCatalogsFromDb() {
    const user = state.user;
    if (!user) return;
    const catalogs = await storeGet('catalogs', 'all');
    if (user !== state.user) return;
    state.catalogs = catalogs || { centros: [], sistemas: [], jass: [] };
    fillSelect(els.centroSelect, state.catalogs.centros, item => `${item.nombre} - ${item.distrito || ''}`);
    filterDependentCatalogs();
    els.catalogState.textContent = state.catalogs.centros.length ? `${state.catalogs.centros.length}` : 'No cargado';
}

async function refreshCatalogs() {
    const user = state.user;
    const [centros, sistemas, jass] = await Promise.all([
        api('/centros'),
        api('/sistemas'),
        api('/jass'),
    ]);
    if (user !== state.user) return;
    state.catalogs = { centros: centros.data || [], sistemas: sistemas.data || [], jass: jass.data || [] };
    await storePut('catalogs', state.catalogs, 'all');
    await loadCatalogsFromDb();
    showToast('Catálogos actualizados.');
}

async function captureGps(index) {
    if (!navigator.geolocation) {
        showToast('GPS no disponible en este navegador.', true);
        return;
    }

    const target = document.getElementById(`gpsValue${index}`);
    target.textContent = 'Capturando ubicación...';

    navigator.geolocation.getCurrentPosition(
        position => {
            const { latitude, longitude, accuracy } = position.coords;
            state.gps[index] = {
                latitud: latitude.toFixed(7),
                longitud: longitude.toFixed(7),
                precision_gps: accuracy ? accuracy.toFixed(2) : null,
                gps_estado: 'Disponible',
            };
            target.textContent = `${state.gps[index].latitud}, ${state.gps[index].longitud} ± ${state.gps[index].precision_gps || '?'} m`;
            const nearby = state.gps.findIndex((other, i) => i !== index && other?.gps_estado === 'Disponible'
                && gpsDistance(latitude, longitude, Number(other.latitud), Number(other.longitud)) <= 15);
            if (nearby !== -1) {
                target.textContent += ` · GPS a 15 m o menos de ${POINTS[nearby]}.`;
            }
        },
        () => {
            state.gps[index] = { gps_estado: 'No disponible' };
            target.textContent = 'GPS no disponible';
            showToast('No se pudo capturar GPS.', true);
        },
        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
    );
}

function gpsDistance(latA, lonA, latB, lonB) {
    const rad = Math.PI / 180;
    const a = Math.sin((latB - latA) * rad / 2) ** 2
        + Math.cos(latA * rad) * Math.cos(latB * rad) * Math.sin((lonB - lonA) * rad / 2) ** 2;
    return 12742000 * Math.asin(Math.sqrt(Math.min(1, a)));
}

async function fileToEvidence(file) {
    const content = await new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result).split(',', 2)[1] || '');
        reader.onerror = () => reject(reader.error);
        reader.readAsDataURL(file);
    });
    return {
        client_uuid: uuid('evidencia'),
        nombre_original: file.name,
        tipo_mime: file.type || 'application/octet-stream',
        categoria: file.type === 'application/pdf' ? 'Formato monitoreo cloro residual' : 'Evidencia fotografica',
        contenido_base64: content,
    };
}

async function buildFichaPayload() {
    const centro = state.catalogs.centros.find(item => Number(item.id) === Number(els.centroSelect.value));
    const sistema = state.catalogs.sistemas.find(item => Number(item.id) === Number(els.sistemaSelect.value));
    const jass = state.catalogs.jass.find(item => Number(item.id) === Number(els.jassSelect.value));
    const pointCards = Array.from(document.querySelectorAll('.point-card'));
    const fecha = els.fechaRegistro.value || today();
    const evidencias = await Promise.all(Array.from(els.evidenciasInput.files || []).map(fileToEvidence));

    const mediciones = pointCards.map((card, index) => {
        const gps = state.gps[index] || { gps_estado: 'No capturado' };
        return {
            client_uuid: uuid('medicion'),
            punto: POINTS[index],
            fecha_muestreo: fecha,
            hora_muestreo: card.querySelector('.point-time').value || null,
            cloro_residual_mgL: card.querySelector('.point-cloro').value || null,
            usuario_nombre: card.querySelector('.point-persona').value || null,
            usuario_dni: card.querySelector('.point-dni').value || null,
            ...gps,
        };
    });

    return {
        client_uuid: uuid('ficha'),
        dispositivo: navigator.userAgent.slice(0, 110),
        centro_poblado_id: Number(els.centroSelect.value),
        sistema_agua_id: Number(els.sistemaSelect.value),
        fecha_registro: fecha,
        municipalidad: centro?.municipalidad || '',
        establecimiento_salud: els.establecimientoSalud.value || null,
        tipo_sistema_agua: sistema?.tipo_sistema || null,
        nombre_fuente_captacion: sistema?.nombre || null,
        jass: jass?.nombre || null,
        observacion_1: els.observacion.value || null,
        mediciones,
        evidencias,
        created_at: new Date().toISOString(),
    };
}

function clearForm() {
    els.fichaForm.reset();
    els.fechaRegistro.value = today();
    state.gps = POINTS.map(() => null);
    renderPoints();
    filterDependentCatalogs();
}

async function saveOffline(event) {
    event.preventDefault();
    const user = state.user;
    if (!els.centroSelect.value) {
        showToast('Selecciona un centro poblado.', true);
        return;
    }

    const payload = await buildFichaPayload();
    if (user !== state.user) return;
    await storePut('queue', payload);
    clearForm();
    await renderQueue();
    showToast('Ficha guardada offline.');
}

async function renderQueue() {
    const user = state.user;
    if (!user) {
        els.queueList.replaceChildren();
        els.pendingCount.textContent = els.syncedCount.textContent = '0';
        els.queueHint.textContent = '';
        return;
    }
    const [pending, synced] = await Promise.all([storeAll('queue'), storeAll('synced')]);
    if (user !== state.user) return;
    els.pendingCount.textContent = pending.length;
    els.syncedCount.textContent = synced.length;
    els.queueHint.textContent = pending.length ? `${pending.length} registro(s) esperando envío` : 'Sin registros pendientes';
    els.queueList.innerHTML = pending.map(item => {
        const centro = state.catalogs.centros.find(c => Number(c.id) === Number(item.centro_poblado_id));
        return `
            <article class="queue-item">
                <strong>${centro?.nombre || 'Centro poblado'}</strong>
                <span>${item.fecha_registro} · ${item.mediciones?.length || 0} mediciones · ${item.evidencias?.length || 0} evidencias</span>
            </article>
        `;
    }).join('');
}

async function syncQueue() {
    const user = state.user;
    const pending = await storeAll('queue');
    if (user !== state.user) return;
    if (!pending.length) {
        showToast('No hay fichas pendientes.');
        return;
    }

    if (!navigator.onLine) {
        showToast('Sin conexión para sincronizar.', true);
        return;
    }

    const response = await api('/sync/fichas', {
        method: 'POST',
        body: JSON.stringify({ items: pending.slice(0, 50) }),
    });
    const results = response.data?.results || [];
    let okCount = 0;

    for (const result of results) {
        const item = pending.slice(0, 50)[result.index];
        if (result.ok && item && result.data?.client_uuid === item.client_uuid && Number(result.data.id) > 0) {
            await confirmSync(user.id, item, result.data);
            okCount++;
        }
    }

    if (user !== state.user) return;
    await renderQueue();
    showToast(`${okCount} ficha(s) sincronizada(s).${okCount < pending.length ? ' Revisa pendientes.' : ''}`, okCount === 0);
}

async function login(event) {
    event.preventDefault();
    const response = await api('/auth/login', {
        method: 'POST',
        body: JSON.stringify({
            correo: els.loginEmail.value,
            contrasena: els.loginPassword.value,
            dispositivo: 'PWA campo',
        }),
    });
    if (!['Técnico', 'Usuario externo'].includes(response.user?.rol)) {
        throw new Error('La PWA de campo está disponible para técnicos y usuarios externos.');
    }
    state.token = response.access_token;
    state.user = response.user;
    localStorage.setItem('sgmcr_token', state.token);
    localStorage.setItem('sgmcr_user', JSON.stringify(state.user));
    renderShell();
    await refreshCatalogs();
    await renderQueue();
    showToast('Sesión iniciada.');
}

async function logout() {
    try {
        if (state.token && navigator.onLine) await api('/auth/logout', { method: 'POST', body: '{}' });
    } catch (_) {}
    state.token = '';
    state.user = null;
    state.catalogs = { centros: [], sistemas: [], jass: [] };
    clearForm();
    localStorage.removeItem('sgmcr_token');
    localStorage.removeItem('sgmcr_user');
    renderShell();
    await renderQueue();
}

async function boot() {
    els.fechaRegistro.value = today();
    renderPoints();
    setOnlineState();
    renderShell();
    await loadCatalogsFromDb();
    await renderQueue();

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js').catch(() => {});
    }
}

els.loginForm.addEventListener('submit', event => login(event).catch(error => showToast(error.message, true)));
els.logoutBtn.addEventListener('click', logout);
els.refreshCatalogsBtn.addEventListener('click', () => refreshCatalogs().catch(error => showToast(error.message, true)));
els.syncBtn.addEventListener('click', () => syncQueue().catch(error => showToast(error.message, true)));
els.fichaForm.addEventListener('submit', event => saveOffline(event).catch(error => showToast(error.message, true)));
els.clearFormBtn.addEventListener('click', clearForm);
els.centroSelect.addEventListener('change', filterDependentCatalogs);
window.addEventListener('online', setOnlineState);
window.addEventListener('offline', setOnlineState);

boot().catch(error => showToast(error.message, true));
