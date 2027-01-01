(() => {
    'use strict';

    const CACHE_KEY = 'carlog.cache.v4';
    const ACTIVE_CAR_KEY = 'carlog.activeCarId.v1';
    const ENTRY_PAGE_SIZE = 20;
    const DEFAULT_SETTINGS = { currency: 'EUR', pressure_unit: 'psi' };
    const DEFAULT_CAR = { id: null, name: 'My car' };
    const EMPTY_SUMMARY = {
        latest_odometer: null,
        avg_km_per_litre: null,
        total_spent: 0,
        spent_this_year: 0,
    };

    const ICONS = {
        refuel: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M3 21h14"/><path d="M5 10h10"/><path d="M15 8h2a2 2 0 0 1 2 2v5a1.5 1.5 0 0 0 3 0V9l-3-3"/></svg>',
        service: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
        tyre_change: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5"/><path d="M12 3v5.5M12 15.5V21M3 12h5.5M15.5 12H21"/></svg>',
        tyre_inflate: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 16.5a9 9 0 1 0-17 0"/><path d="M12 14l4-4"/><circle cx="12" cy="14" r="1.4"/></svg>',
    };

    const CHECK_ICON = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';

    const KINDS = {
        refuel: {
            addTitle: 'Add refuel',
            editTitle: 'Edit refuel',
            notePlaceholder: 'Station or anything else (optional)',
        },
        service: {
            addTitle: 'Add service',
            editTitle: 'Edit service',
            notePlaceholder: 'e.g. 40,000 km service',
        },
        tyre_change: {
            addTitle: 'Add tyre change',
            editTitle: 'Edit tyre change',
            notePlaceholder: 'e.g. swapped to winter tyres, rotation',
        },
        tyre_inflate: {
            addTitle: 'Add tyre inflation',
            editTitle: 'Edit tyre inflation',
            notePlaceholder: 'e.g. front and rear, anything to remember',
        },
    };

    const state = {
        entries: [],
        entriesMeta: null,
        entriesLoading: false,
        summary: null,
        settings: { ...DEFAULT_SETTINGS },
        cars: [],
        car: { ...DEFAULT_CAR },
        filter: 'all',
        formKind: null,
        editingId: null,
        saving: false,
        installPrompt: null,
    };

    let entriesGeneration = 0;

    const noticeEl = document.getElementById('notice');
    const carNameEl = document.getElementById('carName');
    const carSwitchBtn = document.getElementById('carSwitchBtn');
    const editCarBtn = document.getElementById('editCarBtn');
    const statOdometerEl = document.getElementById('statOdometer');
    const statEconomyEl = document.getElementById('statEconomy');
    const statSpentEl = document.getElementById('statSpent');
    const entriesEl = document.getElementById('entries');
    const emptyEl = document.getElementById('empty');
    const pagerEl = document.getElementById('pager');
    const filtersEl = document.getElementById('filters');
    const refreshBtn = document.getElementById('refreshBtn');
    const installBtn = document.getElementById('installBtn');
    const settingsBtn = document.getElementById('settingsBtn');

    const entryDialog = document.getElementById('entryDialog');
    const entryForm = document.getElementById('entryForm');
    const entryTitleEl = document.getElementById('entryTitle');
    const entryCarNameEl = document.getElementById('entryCarName');
    const entryFieldsEl = document.getElementById('entryFields');
    const entryErrorEl = document.getElementById('entryError');
    const entryCloseBtn = document.getElementById('entryClose');
    const cancelBtn = document.getElementById('cancelBtn');
    const saveBtn = document.getElementById('saveBtn');
    const deleteBtn = document.getElementById('deleteBtn');

    const carsDialog = document.getElementById('carsDialog');
    const carsCloseBtn = document.getElementById('carsClose');
    const carsListEl = document.getElementById('carsList');
    const addCarForm = document.getElementById('addCarForm');
    const newCarNameInput = document.getElementById('newCarName');
    const carsErrorEl = document.getElementById('carsError');

    const carDialog = document.getElementById('carDialog');
    const carForm = document.getElementById('carForm');
    const carCloseBtn = document.getElementById('carClose');
    const carCancelBtn = document.getElementById('carCancelBtn');
    const carSaveBtn = document.getElementById('carSaveBtn');
    const carErrorEl = document.getElementById('carError');
    const carNameInput = document.getElementById('carNameInput');

    const settingsDialog = document.getElementById('settingsDialog');
    const settingsForm = document.getElementById('settingsForm');
    const settingsCloseBtn = document.getElementById('settingsClose');
    const settingsCancelBtn = document.getElementById('settingsCancelBtn');
    const settingsSaveBtn = document.getElementById('settingsSaveBtn');
    const settingsErrorEl = document.getElementById('settingsError');
    const settingCurrency = document.getElementById('settingCurrency');
    const settingPressureUnit = document.getElementById('settingPressureUnit');

    let noticeTimer = null;

    // -----
    // Helpers
    // -----

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined && text !== null && text !== '') {
            node.textContent = String(text);
        }
        return node;
    }

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function todayIso() {
        const now = new Date();
        return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
    }

    function formatDate(iso) {
        const [year, month, day] = String(iso).split('-').map(Number);
        const date = new Date(year, (month || 1) - 1, day || 1);
        return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    }

    function formatNumber(value, digits) {
        return Number(value).toLocaleString('en-US', {
            minimumFractionDigits: digits,
            maximumFractionDigits: digits,
        });
    }

    function formatFlexible(value, maxDigits) {
        return Number(value).toLocaleString('en-US', { maximumFractionDigits: maxDigits });
    }

    function money(value) {
        return `${state.settings.currency} ${formatNumber(value, 2)}`;
    }

    function pressure(value) {
        return `${formatFlexible(value, 1)} ${state.settings.pressure_unit}`;
    }

    function showNotice(tone, message, options = {}) {
        window.clearTimeout(noticeTimer);
        noticeEl.hidden = false;
        noticeEl.className = `notice ${tone}`;
        noticeEl.textContent = message;
        noticeEl.dataset.offline = options.offline ? 'true' : 'false';
        noticeEl.dataset.tone = tone;

        if (options.flash) {
            noticeTimer = window.setTimeout(() => {
                noticeEl.hidden = true;
            }, 2800);
        }
    }

    function hideNotice() {
        window.clearTimeout(noticeTimer);
        noticeEl.hidden = true;
        noticeEl.textContent = '';
    }

    async function api(path, options = {}) {
        const headers = { Accept: 'application/json', ...(options.headers || {}) };
        if (options.body) {
            headers['Content-Type'] = 'application/json';
        }

        let response;
        try {
            response = await fetch(path, { ...options, headers });
        } catch {
            throw new Error('CarLog could not be reached. Check your connection and try again.');
        }

        if (response.status === 204) {
            return null;
        }

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
            throw new Error(firstError || data.message || `Request failed (${response.status}).`);
        }

        return data;
    }

    function cacheState() {
        try {
            window.localStorage.setItem(CACHE_KEY, JSON.stringify({
                entries: state.entries,
                entriesMeta: state.entriesMeta,
                summary: state.summary,
                settings: state.settings,
                car: state.car,
                cars: state.cars,
            }));
        } catch {
            // Private mode or full storage: caching is a nice-to-have only.
        }
    }

    function normalizeMeta(meta, entryCount = 0) {
        const source = meta && typeof meta === 'object' ? meta : {};
        const total = Number(source.total);

        return {
            current_page: Number(source.current_page) > 0 ? Number(source.current_page) : 1,
            per_page: Number(source.per_page) > 0 ? Number(source.per_page) : ENTRY_PAGE_SIZE,
            total: Number.isFinite(total) && total >= 0 ? total : entryCount,
            last_page: Number(source.last_page) > 0 ? Number(source.last_page) : 1,
            has_more: Boolean(source.has_more),
        };
    }

    function emptyMeta() {
        return normalizeMeta(null, 0);
    }

    function entriesUrl(carId, filter, page) {
        const params = new URLSearchParams({
            car_id: String(carId),
            page: String(page),
            per_page: String(ENTRY_PAGE_SIZE),
        });
        if (filter && filter !== 'all') {
            params.set('kind', filter);
        }
        return `/api/entries?${params.toString()}`;
    }

    async function fetchEntriesPage(carId, filter, page) {
        const response = await api(entriesUrl(carId, filter, page));
        const entries = Array.isArray(response.entries) ? response.entries : [];
        return {
            entries,
            meta: normalizeMeta(response.meta, entries.length),
        };
    }

    async function fetchEntriesPageSafe(carId, filter, page) {
        let data = await fetchEntriesPage(carId, filter, page);

        if (data.entries.length === 0 && page > 1 && data.meta.last_page < page) {
            data = await fetchEntriesPage(carId, filter, data.meta.last_page);
        }

        return data;
    }

    function loadCachedState() {
        try {
            const raw = window.localStorage.getItem(CACHE_KEY);
            if (!raw) {
                return false;
            }
            const cached = JSON.parse(raw);
            if (!cached || !Array.isArray(cached.entries)) {
                return false;
            }
            state.entries = cached.entries;
            state.entriesMeta = normalizeMeta(cached.entriesMeta, state.entries.length);
            state.entriesLoading = false;
            state.summary = cached.summary || null;
            state.settings = { ...DEFAULT_SETTINGS, ...(cached.settings || {}) };
            state.cars = Array.isArray(cached.cars)
                ? cached.cars.filter((car) => car && typeof car.name === 'string')
                : [];
            const cachedCar = cached.car && typeof cached.car === 'object' ? cached.car : null;
            state.car = cachedCar && typeof cachedCar.name === 'string'
                ? { ...DEFAULT_CAR, ...cachedCar }
                : { ...DEFAULT_CAR, ...(state.cars[0] || {}) };
            return true;
        } catch {
            return false;
        }
    }

    function rememberActiveCar(carId) {
        try {
            if (carId !== null && carId !== undefined) {
                window.localStorage.setItem(ACTIVE_CAR_KEY, String(carId));
            }
        } catch {
            // Remembering the selection is optional.
        }
    }

    function rememberedActiveCarId() {
        try {
            const raw = window.localStorage.getItem(ACTIVE_CAR_KEY);
            if (raw === null || raw === '') {
                return null;
            }
            const id = Number(raw);
            return Number.isFinite(id) ? id : null;
        } catch {
            return null;
        }
    }

    async function fetchCarLog(carId, filter = 'all') {
        const query = `?car_id=${encodeURIComponent(carId)}`;
        const [entriesPage, summaryRes] = await Promise.all([
            fetchEntriesPage(carId, filter, 1),
            api(`/api/summary${query}`),
        ]);

        return {
            entries: entriesPage.entries,
            meta: entriesPage.meta,
            summary: summaryRes.summary || null,
        };
    }

    // -----
    // Rendering
    // -----

    function renderSummary() {
        const carName = (state.car && state.car.name) || DEFAULT_CAR.name;
        carNameEl.textContent = carName;
        entryCarNameEl.textContent = carName;

        const summary = state.summary;
        statOdometerEl.textContent = summary && summary.latest_odometer !== null && summary.latest_odometer !== undefined
            ? `${formatFlexible(summary.latest_odometer, 0)} km`
            : '—';
        statEconomyEl.textContent = summary && summary.avg_km_per_litre !== null && summary.avg_km_per_litre !== undefined
            ? `${formatNumber(summary.avg_km_per_litre, 1)} km/L`
            : '—';
        statSpentEl.textContent = summary
            ? money(summary.spent_this_year || 0)
            : '—';
    }

    function entryTitle(entry) {
        if (entry.kind === 'refuel') {
            const suffix = entry.full_tank === false ? ' · partial' : '';
            return `Refuel · ${formatNumber(entry.litres || 0, 2)} L${suffix}`;
        }
        if (entry.kind === 'service') {
            return 'Service';
        }
        if (entry.kind === 'tyre_change') {
            return 'Tyre change';
        }
        return 'Tyre inflation';
    }

    function entrySub(entry) {
        const parts = [formatDate(entry.date)];
        if (entry.odometer !== null && entry.odometer !== undefined) {
            parts.push(`${formatFlexible(entry.odometer, 0)} km`);
        }
        if (entry.note) {
            parts.push(entry.note);
        }
        return parts.join(' · ');
    }

    function entrySide(entry) {
        if (entry.kind === 'refuel') {
            return {
                main: entry.cost !== null && entry.cost !== undefined ? money(entry.cost) : '',
                aux: entry.litres ? `${money(entry.cost / entry.litres)}/L` : '',
                economy: entry.km_per_litre !== null && entry.km_per_litre !== undefined
                    ? `${formatNumber(entry.km_per_litre, 2)} km/L`
                    : '',
            };
        }
        if ((entry.kind === 'service' || entry.kind === 'tyre_change') && entry.cost !== null && entry.cost !== undefined) {
            return { main: money(entry.cost), aux: '' };
        }
        if (entry.kind === 'tyre_inflate' && entry.pressure !== null && entry.pressure !== undefined) {
            return { main: pressure(entry.pressure), aux: '' };
        }
        return { main: '', aux: '' };
    }

    function renderEntries() {
        const fragment = document.createDocumentFragment();
        for (const entry of state.entries) {
            const li = document.createElement('li');

            const button = el('button', 'entry');
            button.type = 'button';
            button.dataset.id = String(entry.id);

            const icon = el('span', `entry-icon kind-${entry.kind}`);
            icon.innerHTML = ICONS[entry.kind] || '';
            icon.setAttribute('aria-hidden', 'true');

            const main = el('span', 'entry-main');
            main.append(el('span', 'entry-title', entryTitle(entry)));
            main.append(el('span', 'entry-sub', entrySub(entry)));

            const side = el('span', 'entry-side');
            const sideData = entrySide(entry);
            if (sideData.main) {
                side.append(el('span', '', sideData.main));
            }
            if (sideData.aux) {
                side.append(el('small', '', sideData.aux));
            }
            if (sideData.economy) {
                const economyEl = el('small', 'entry-economy', sideData.economy);
                economyEl.title = 'Fuel economy for this tank (until the next refuel)';
                side.append(economyEl);
            }

            button.append(icon, main, side);

            li.append(button);
            fragment.append(li);
        }

        entriesEl.replaceChildren(fragment);
        emptyEl.hidden = state.entries.length > 0;
        emptyEl.textContent = state.filter === 'all'
            ? 'No records yet. Use one of the four buttons above to add your first.'
            : 'No matching records for this filter.';
        renderPager();
    }

    function paginationItems(current, last) {
        if (last <= 7) {
            return Array.from({ length: last }, (_, index) => index + 1);
        }

        const pages = new Set([1, last, current - 1, current, current + 1]);
        if (current <= 3) {
            pages.add(2);
            pages.add(3);
            pages.add(4);
        }
        if (current >= last - 2) {
            pages.add(last - 3);
            pages.add(last - 2);
            pages.add(last - 1);
        }

        const sorted = [...pages].filter((page) => page >= 1 && page <= last).sort((a, b) => a - b);
        const items = [];
        let previous = 0;
        for (const page of sorted) {
            if (page - previous > 1) {
                items.push('…');
            }
            items.push(page);
            previous = page;
        }
        return items;
    }

    function renderPager() {
        const meta = state.entriesMeta;
        const last = meta ? meta.last_page : 1;
        const current = meta ? meta.current_page : 1;
        const total = meta ? meta.total : 0;

        if (!meta || total === 0 || last <= 1) {
            pagerEl.hidden = true;
            pagerEl.replaceChildren();
            return;
        }

        pagerEl.hidden = false;
        const fragment = document.createDocumentFragment();

        const addButton = (text, targetPage, label, options = {}) => {
            const button = el('button', options.arrow ? 'page-btn page-arrow' : 'page-btn', text);
            button.type = 'button';
            button.setAttribute('aria-label', label);
            button.disabled = Boolean(options.disabled) || state.entriesLoading;
            if (options.current) {
                button.setAttribute('aria-current', 'page');
            }
            button.addEventListener('click', () => {
                if (targetPage !== current) {
                    goToPage(targetPage);
                }
            });
            fragment.append(button);
        };

        addButton('‹', current - 1, 'Previous page', { arrow: true, disabled: current <= 1 });

        for (const item of paginationItems(current, last)) {
            if (item === '…') {
                const ellipsis = el('span', 'page-ellipsis', '…');
                ellipsis.setAttribute('aria-hidden', 'true');
                fragment.append(ellipsis);
                continue;
            }
            addButton(String(item), item, `Page ${item}`, { current: item === current });
        }

        addButton('›', current + 1, 'Next page', { arrow: true, disabled: current >= last });

        pagerEl.replaceChildren(fragment);
    }

    async function goToPage(page) {
        if (state.entriesLoading || !state.car || state.car.id === null) {
            return;
        }
        const meta = state.entriesMeta;
        if (!meta || page < 1 || page > meta.last_page || page === meta.current_page) {
            return;
        }

        const generation = ++entriesGeneration;
        state.entriesLoading = true;
        renderPager();

        try {
            const data = await fetchEntriesPageSafe(state.car.id, state.filter, page);
            if (generation !== entriesGeneration) {
                return;
            }
            state.entries = data.entries;
            state.entriesMeta = data.meta;
            cacheState();
            renderEntries();

            const heading = document.getElementById('history-title');
            if (heading && typeof heading.scrollIntoView === 'function') {
                heading.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } catch (error) {
            if (generation === entriesGeneration) {
                showNotice('error', error.message);
            }
        } finally {
            if (generation === entriesGeneration) {
                state.entriesLoading = false;
                renderPager();
            }
        }
    }

    function renderAll() {
        renderSummary();
        renderEntries();
    }

    async function refresh({ quiet = false, page = null } = {}) {
        const generation = ++entriesGeneration;
        state.entriesLoading = false;

        try {
            const carsRes = await api('/api/cars');
            const cars = Array.isArray(carsRes.cars) ? carsRes.cars : [];
            const remembered = rememberedActiveCarId();
            const active = cars.find((car) => car.id === remembered) || cars[0] || null;

            if (!active) {
                throw new Error('No cars available.');
            }

            const requestedPage = page !== null
                ? page
                : (state.entriesMeta ? state.entriesMeta.current_page : 1);

            const [entriesRes, summaryRes, settingsRes] = await Promise.all([
                fetchEntriesPageSafe(active.id, state.filter, requestedPage),
                api(`/api/summary?car_id=${encodeURIComponent(active.id)}`),
                api('/api/settings'),
            ]);

            if (generation !== entriesGeneration) {
                return;
            }

            state.cars = cars;
            state.car = { ...DEFAULT_CAR, ...active };
            state.entries = entriesRes.entries;
            state.entriesMeta = entriesRes.meta;
            state.summary = summaryRes.summary || null;
            state.settings = { ...DEFAULT_SETTINGS, ...(settingsRes.settings || {}) };
            rememberActiveCar(state.car.id);
            cacheState();
            renderAll();

            // Clear offline/error notices, but keep a just-shown success toast.
            if (noticeEl.dataset.offline === 'true' || noticeEl.dataset.tone === 'error' || noticeEl.dataset.tone === 'info') {
                hideNotice();
            }
        } catch (error) {
            if (generation !== entriesGeneration) {
                return;
            }
            if (loadCachedState()) {
                renderAll();
                showNotice('info', navigator.onLine
                    ? 'Could not refresh — showing last saved data.'
                    : 'Offline — showing last saved data.', { offline: !navigator.onLine });
            } else if (!quiet) {
                showNotice('error', navigator.onLine
                    ? error.message
                    : 'You are offline. Connect to the tailnet and try again.');
            }
        }
    }

    // -----
    // Entry dialog
    // -----

    function field(labelText, control) {
        const wrapper = document.createElement('label');
        wrapper.className = 'field';
        wrapper.htmlFor = control.id;
        wrapper.append(el('span', '', labelText), control);
        return wrapper;
    }

    function numberInput(name, attrs = {}) {
        const input = document.createElement('input');
        input.type = 'number';
        input.name = name;
        input.id = `entry-${name}`;
        input.setAttribute('inputmode', 'decimal');
        for (const [key, value] of Object.entries(attrs)) {
            if (value === undefined || value === null || value === false) {
                continue;
            }
            if (value === true) {
                input.setAttribute(key, '');
            } else {
                input.setAttribute(key, String(value));
            }
        }
        return input;
    }

    function noteField(kind, entry) {
        const textarea = document.createElement('textarea');
        textarea.name = 'note';
        textarea.id = 'entry-note';
        textarea.rows = 2;
        textarea.maxLength = 500;
        textarea.placeholder = KINDS[kind].notePlaceholder;
        textarea.value = entry && entry.note ? entry.note : '';
        return field('Note', textarea);
    }

    function buildEntryFields(kind, entry) {
        const nodes = [];

        const date = document.createElement('input');
        date.type = 'date';
        date.name = 'date';
        date.id = 'entry-date';
        date.required = true;
        date.value = entry ? entry.date : todayIso();
        nodes.push(field('Date', date));

        const latest = state.summary && state.summary.latest_odometer !== null ? state.summary.latest_odometer : '';
        const odoPlaceholder = latest ? `last ${latest}` : 'e.g. 34210';

        if (kind === 'refuel') {
            const odometer = numberInput('odometer', {
                min: 0,
                step: 1,
                required: true,
                placeholder: odoPlaceholder,
                value: entry && entry.odometer !== null ? entry.odometer : '',
            });
            const litres = numberInput('litres', {
                min: 0,
                step: '0.01',
                required: true,
                placeholder: 'e.g. 42.30',
                value: entry && entry.litres !== null ? entry.litres : '',
            });
            const cost = numberInput('cost', {
                min: 0,
                step: '0.01',
                required: true,
                placeholder: '0.00',
                value: entry && entry.cost !== null ? entry.cost : '',
            });
            nodes.push(field('Odometer (km)', odometer), field('Litres', litres), field(`Total cost (${state.settings.currency})`, cost));

            const check = document.createElement('label');
            check.className = 'check';
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'full_tank';
            checkbox.id = 'entry-full_tank';
            checkbox.checked = !entry || entry.full_tank !== false;
            check.append(checkbox, el('span', '', 'Filled the tank to full'));
            nodes.push(check);
        }

        if (kind === 'service' || kind === 'tyre_change') {
            const odometer = numberInput('odometer', {
                min: 0,
                step: 1,
                placeholder: odoPlaceholder,
                value: entry && entry.odometer !== null ? entry.odometer : '',
            });
            const cost = numberInput('cost', {
                min: 0,
                step: '0.01',
                placeholder: '0.00',
                value: entry && entry.cost !== null ? entry.cost : '',
            });
            nodes.push(field('Odometer (km)', odometer), field(`Total cost (${state.settings.currency})`, cost));
        }

        if (kind === 'tyre_inflate') {
            const pressureInput = numberInput('pressure', {
                min: 0,
                step: '0.1',
                placeholder: 'e.g. 30',
                value: entry && entry.pressure !== null ? entry.pressure : '',
            });
            nodes.push(field(`Tyre pressure (${state.settings.pressure_unit})`, pressureInput));
        }

        nodes.push(noteField(kind, entry));

        return nodes;
    }

    function openEntryDialog(kind, entry = null) {
        if (!KINDS[kind]) {
            return;
        }

        state.formKind = kind;
        state.editingId = entry ? entry.id : null;
        entryCarNameEl.textContent = (state.car && state.car.name) || DEFAULT_CAR.name;
        entryTitleEl.textContent = entry ? KINDS[kind].editTitle : KINDS[kind].addTitle;
        entryFieldsEl.replaceChildren(...buildEntryFields(kind, entry));
        entryErrorEl.hidden = true;
        entryErrorEl.textContent = '';
        deleteBtn.hidden = !entry;
        saveBtn.dataset.label = entry ? 'Save changes' : 'Save';
        saveBtn.textContent = saveBtn.dataset.label;

        entryDialog.showModal();

        const first = entryFieldsEl.querySelector('input[type="number"], input[type="text"], textarea');
        if (first) {
            window.requestAnimationFrame(() => first.focus({ preventScroll: true }));
        }
    }

    function setEntryBusy(busy, saveText) {
        state.saving = busy;
        entryForm.querySelectorAll('button').forEach((button) => {
            button.disabled = busy;
        });
        saveBtn.textContent = busy && saveText ? saveText : (saveBtn.dataset.label || 'Save');
    }

    function collectEntryPayload(kind) {
        const numeric = (name) => {
            const raw = (entryForm.elements[name].value || '').trim();
            return raw === '' ? null : Number(raw);
        };

        const payload = {
            car_id: state.car ? state.car.id : null,
            kind,
            date: entryForm.elements.date.value,
            note: (entryForm.elements.note.value || '').trim(),
        };

        if (kind === 'refuel') {
            payload.odometer = numeric('odometer');
            payload.litres = numeric('litres');
            payload.cost = numeric('cost');
            payload.full_tank = entryForm.elements.full_tank.checked;
        } else if (kind === 'service' || kind === 'tyre_change') {
            payload.odometer = numeric('odometer');
            payload.cost = numeric('cost');
        } else if (kind === 'tyre_inflate') {
            payload.pressure = numeric('pressure');
        }

        return payload;
    }

    // -----
    // Car dialog
    // -----

    function setCarBusy(busy) {
        state.saving = busy;
        carForm.querySelectorAll('button').forEach((button) => {
            button.disabled = busy;
        });
    }

    function openCarDialog() {
        carNameInput.value = (state.car && state.car.name) || DEFAULT_CAR.name;
        carErrorEl.hidden = true;
        carErrorEl.textContent = '';
        carDialog.showModal();
        window.requestAnimationFrame(() => {
            carNameInput.focus({ preventScroll: true });
            carNameInput.select();
        });
    }

    // -----
    // Cars dialog
    // -----

    function setCarsBusy(busy) {
        state.saving = busy;
        carsDialog.querySelectorAll('button, input').forEach((control) => {
            control.disabled = busy;
        });
    }

    function renderCarsList() {
        const fragment = document.createDocumentFragment();

        for (const car of state.cars) {
            const row = el('button', 'car-row');
            row.type = 'button';
            row.dataset.carId = String(car.id);
            row.setAttribute('aria-current', state.car && car.id === state.car.id ? 'true' : 'false');
            row.append(el('span', 'car-row-name', car.name));

            if (state.car && car.id === state.car.id) {
                const check = el('span', 'car-row-check');
                check.innerHTML = CHECK_ICON;
                check.setAttribute('aria-hidden', 'true');
                row.append(check);
            }

            fragment.append(row);
        }

        carsListEl.replaceChildren(fragment);
    }

    function openCarsDialog() {
        renderCarsList();
        addCarForm.reset();
        carsErrorEl.hidden = true;
        carsErrorEl.textContent = '';
        carsDialog.showModal();
    }

    async function switchCar(carId) {
        if (state.saving) {
            return;
        }
        const target = state.cars.find((car) => car.id === carId);
        if (!target) {
            return;
        }
        if (state.car && target.id === state.car.id) {
            carsDialog.close();
            return;
        }

        carsErrorEl.hidden = true;
        carsErrorEl.textContent = '';
        setCarsBusy(true);

        try {
            const data = await fetchCarLog(target.id, 'all');
            entriesGeneration++;
            state.entriesLoading = false;
            state.car = { ...DEFAULT_CAR, ...target };
            state.entries = data.entries;
            state.entriesMeta = data.meta;
            state.summary = data.summary;
            markFilter('all');
            rememberActiveCar(state.car.id);
            cacheState();
            renderAll();
            carsDialog.close();
        } catch (error) {
            carsErrorEl.textContent = error.message;
            carsErrorEl.hidden = false;
        } finally {
            setCarsBusy(false);
        }
    }

    // -----
    // Settings dialog
    // -----

    function setSettingsBusy(busy) {
        state.saving = busy;
        settingsForm.querySelectorAll('button').forEach((button) => {
            button.disabled = busy;
        });
    }

    function openSettingsDialog() {
        settingCurrency.value = state.settings.currency;
        settingPressureUnit.value = state.settings.pressure_unit;
        settingsErrorEl.hidden = true;
        settingsErrorEl.textContent = '';
        settingsDialog.showModal();
        window.requestAnimationFrame(() => settingCurrency.focus({ preventScroll: true }));
    }

    // -----
    // Event wiring
    // -----

    document.querySelectorAll('[data-add]').forEach((button) => {
        button.addEventListener('click', () => openEntryDialog(button.dataset.add));
    });

    entriesEl.addEventListener('click', (event) => {
        const button = event.target.closest('button.entry');
        if (!button) {
            return;
        }
        const entry = state.entries.find((item) => item.id === Number(button.dataset.id));
        if (entry) {
            openEntryDialog(entry.kind, entry);
        }
    });

    function markFilter(filter) {
        state.filter = filter;
        filtersEl.querySelectorAll('.chip').forEach((chip) => {
            chip.setAttribute('aria-pressed', chip.dataset.filter === filter ? 'true' : 'false');
        });
    }

    async function changeFilter(filter) {
        if (filter === state.filter) {
            renderEntries();
            return;
        }

        const previous = state.filter;
        markFilter(filter);

        if (!state.car || state.car.id === null) {
            renderEntries();
            return;
        }

        const generation = ++entriesGeneration;
        state.entriesLoading = false;

        try {
            const data = await fetchEntriesPageSafe(state.car.id, filter, 1);
            if (generation !== entriesGeneration) {
                return;
            }
            state.entries = data.entries;
            state.entriesMeta = data.meta;
            cacheState();
            renderEntries();
        } catch (error) {
            if (generation === entriesGeneration) {
                markFilter(previous);
                renderEntries();
                showNotice('error', error.message);
            }
        }
    }

    filtersEl.addEventListener('click', (event) => {
        const chip = event.target.closest('[data-filter]');
        if (!chip) {
            return;
        }
        changeFilter(chip.dataset.filter);
    });

    entryForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (state.saving || !state.formKind) {
            return;
        }

        const wasEditing = state.editingId !== null;
        const id = state.editingId;
        const payload = collectEntryPayload(state.formKind);

        entryErrorEl.hidden = true;
        setEntryBusy(true, 'Saving…');

        try {
            if (wasEditing) {
                await api(`/api/entries/${id}`, { method: 'PUT', body: JSON.stringify(payload) });
            } else {
                await api('/api/entries', { method: 'POST', body: JSON.stringify(payload) });
            }
            entryDialog.close();
            showNotice('success', wasEditing ? 'Record updated.' : 'Record saved.', { flash: true });
            await refresh({ quiet: true, page: wasEditing ? null : 1 });
        } catch (error) {
            entryErrorEl.textContent = error.message;
            entryErrorEl.hidden = false;
        } finally {
            setEntryBusy(false);
        }
    });

    deleteBtn.addEventListener('click', async () => {
        if (state.saving || state.editingId === null) {
            return;
        }
        if (!window.confirm('Delete this record?')) {
            return;
        }

        const id = state.editingId;
        entryErrorEl.hidden = true;
        setEntryBusy(true, 'Deleting…');

        try {
            await api(`/api/entries/${id}`, { method: 'DELETE' });
            entryDialog.close();
            showNotice('success', 'Record deleted.', { flash: true });
            await refresh({ quiet: true });
        } catch (error) {
            entryErrorEl.textContent = error.message;
            entryErrorEl.hidden = false;
        } finally {
            setEntryBusy(false);
        }
    });

    entryCloseBtn.addEventListener('click', () => entryDialog.close());
    cancelBtn.addEventListener('click', () => entryDialog.close());

    carSwitchBtn.addEventListener('click', openCarsDialog);
    carsCloseBtn.addEventListener('click', () => carsDialog.close());

    carsListEl.addEventListener('click', (event) => {
        const row = event.target.closest('button.car-row');
        if (!row) {
            return;
        }
        switchCar(Number(row.dataset.carId));
    });

    addCarForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (state.saving) {
            return;
        }

        carsErrorEl.hidden = true;
        carsErrorEl.textContent = '';
        setCarsBusy(true);

        try {
            const result = await api('/api/cars', {
                method: 'POST',
                body: JSON.stringify({ name: newCarNameInput.value.trim() }),
            });
            const newCar = { ...DEFAULT_CAR, ...(result.car || {}) };
            state.cars = [...state.cars, newCar];
            state.car = newCar;
            state.entries = [];
            state.entriesMeta = emptyMeta();
            state.entriesLoading = false;
            entriesGeneration++;
            state.summary = { ...EMPTY_SUMMARY };
            markFilter('all');
            rememberActiveCar(newCar.id);
            cacheState();
            renderAll();
            carsDialog.close();
            showNotice('success', `Added ${newCar.name}.`, { flash: true });
        } catch (error) {
            carsErrorEl.textContent = error.message;
            carsErrorEl.hidden = false;
        } finally {
            setCarsBusy(false);
        }
    });

    editCarBtn.addEventListener('click', openCarDialog);
    carCloseBtn.addEventListener('click', () => carDialog.close());
    carCancelBtn.addEventListener('click', () => carDialog.close());

    carForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (state.saving) {
            return;
        }
        if (!state.car || state.car.id === null) {
            carErrorEl.textContent = 'The car could not be saved while offline.';
            carErrorEl.hidden = false;
            return;
        }

        carErrorEl.hidden = true;
        setCarBusy(true);

        try {
            const result = await api(`/api/cars/${state.car.id}`, {
                method: 'PUT',
                body: JSON.stringify({ name: carNameInput.value.trim() }),
            });
            state.car = { ...state.car, ...(result.car || {}) };
            state.cars = state.cars.map((car) => (car.id === state.car.id ? state.car : car));
            cacheState();
            renderAll();
            carDialog.close();
            showNotice('success', 'Car updated.', { flash: true });
        } catch (error) {
            carErrorEl.textContent = error.message;
            carErrorEl.hidden = false;
        } finally {
            setCarBusy(false);
        }
    });

    settingsForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (state.saving) {
            return;
        }

        settingsErrorEl.hidden = true;
        setSettingsBusy(true);

        try {
            const result = await api('/api/settings', {
                method: 'PUT',
                body: JSON.stringify({
                    currency: settingCurrency.value.trim(),
                    pressure_unit: settingPressureUnit.value,
                }),
            });
            state.settings = { ...DEFAULT_SETTINGS, ...(result.settings || {}) };
            cacheState();
            renderAll();
            settingsDialog.close();
            showNotice('success', 'Settings saved.', { flash: true });
        } catch (error) {
            settingsErrorEl.textContent = error.message;
            settingsErrorEl.hidden = false;
        } finally {
            setSettingsBusy(false);
        }
    });

    settingsBtn.addEventListener('click', openSettingsDialog);
    settingsCloseBtn.addEventListener('click', () => settingsDialog.close());
    settingsCancelBtn.addEventListener('click', () => settingsDialog.close());

    for (const dialog of [entryDialog, carsDialog, carDialog, settingsDialog]) {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    }

    refreshBtn.addEventListener('click', async () => {
        refreshBtn.disabled = true;
        await refresh();
        refreshBtn.disabled = false;
    });

    window.addEventListener('online', () => {
        showNotice('info', 'Back online. Refreshing…', { flash: true });
        refresh({ quiet: true });
    });

    window.addEventListener('offline', () => {
        showNotice('info', 'You are offline. Changes cannot be saved until you reconnect.', { offline: true });
    });

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        state.installPrompt = event;
        installBtn.hidden = false;
    });

    installBtn.addEventListener('click', async () => {
        if (!state.installPrompt) {
            return;
        }
        state.installPrompt.prompt();
        await state.installPrompt.userChoice.catch(() => null);
        state.installPrompt = null;
        installBtn.hidden = true;
    });

    window.addEventListener('appinstalled', () => {
        state.installPrompt = null;
        installBtn.hidden = true;
    });

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        });
    }

    async function init() {
        renderAll();
        await refresh();

        const params = new URLSearchParams(window.location.search);
        const addKind = params.get('add');
        if (addKind && KINDS[addKind]) {
            window.history.replaceState({}, '', window.location.pathname);
            openEntryDialog(addKind);
        }
    }

    init();
})();
