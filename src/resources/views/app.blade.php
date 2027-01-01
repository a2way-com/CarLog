<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#17130f">
    <meta name="description" content="A tiny car log: refueling, servicing, tyre changes and tyre inflation.">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="CarLog">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>CarLog</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <link rel="stylesheet" href="/styles.css">
</head>
<body>
    <div class="shell">
        <header class="topbar">
            <div class="brand">
                <img class="brand-mark" src="/icons/icon.svg" alt="" width="48" height="48">
                <div class="brand-text">
                    <h1>CarLog</h1>
                    <p>Fuel, service, tyres</p>
                </div>
            </div>
            <div class="top-actions">
                <button id="installBtn" class="btn ghost small" type="button" hidden>Install</button>
                <button id="settingsBtn" class="icon-btn" type="button" aria-label="Settings" title="Settings">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 6h7M15 6h5M4 12h2M10 12h10M4 18h7M15 18h5"/>
                        <circle cx="13" cy="6" r="2"/>
                        <circle cx="8" cy="12" r="2"/>
                        <circle cx="13" cy="18" r="2"/>
                    </svg>
                </button>
            </div>
        </header>

        <div id="notice" class="notice" role="status" hidden></div>

        <main>
            <section class="car-card" aria-labelledby="carName">
                <span class="car-badge" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                        <circle cx="7" cy="17" r="2"/>
                        <path d="M9 17h6"/>
                        <circle cx="17" cy="17" r="2"/>
                    </svg>
                </span>
                <button id="carSwitchBtn" class="car-switch" type="button" aria-haspopup="dialog" aria-label="Switch or add car" title="Switch car">
                    <span class="car-identity">
                        <span class="car-eyebrow">Car</span>
                        <span id="carName" class="car-name">My car</span>
                    </span>
                    <svg class="car-chevron" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 9l6 6 6-6"/>
                    </svg>
                </button>
                <button id="editCarBtn" class="icon-btn car-edit" type="button" aria-label="Rename car" title="Rename car">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                    </svg>
                </button>
            </section>

            <section class="summary" aria-label="Summary">
                <div class="stat">
                    <span class="stat-label">Odometer</span>
                    <strong id="statOdometer" class="stat-value">—</strong>
                </div>
                <div class="stat">
                    <span class="stat-label">Fuel economy</span>
                    <strong id="statEconomy" class="stat-value">—</strong>
                </div>
                <div class="stat">
                    <span class="stat-label">This year</span>
                    <strong id="statSpent" class="stat-value">—</strong>
                </div>
            </section>

            <section class="quick" aria-label="Add a record">
                <button class="quick-btn" type="button" data-add="refuel">
                    <span class="quick-icon kind-refuel" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/>
                            <path d="M3 21h14"/>
                            <path d="M5 10h10"/>
                            <path d="M15 8h2a2 2 0 0 1 2 2v5a1.5 1.5 0 0 0 3 0V9l-3-3"/>
                        </svg>
                    </span>
                    <span class="quick-label">Refuel</span>
                    <span class="quick-hint">Litres, cost, odometer</span>
                </button>
                <button class="quick-btn" type="button" data-add="service">
                    <span class="quick-icon kind-service" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                        </svg>
                    </span>
                    <span class="quick-label">Service</span>
                    <span class="quick-hint">Routine service, cost, note</span>
                </button>
                <button class="quick-btn" type="button" data-add="tyre_change">
                    <span class="quick-icon kind-tyre_change" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/>
                            <circle cx="12" cy="12" r="3.5"/>
                            <path d="M12 3v5.5M12 15.5V21M3 12h5.5M15.5 12H21"/>
                        </svg>
                    </span>
                    <span class="quick-label">Tyre change</span>
                    <span class="quick-hint">Swapped, rotated…</span>
                </button>
                <button class="quick-btn" type="button" data-add="tyre_inflate">
                    <span class="quick-icon kind-tyre_inflate" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.5 16.5a9 9 0 1 0-17 0"/>
                            <path d="M12 14l4-4"/>
                            <circle cx="12" cy="14" r="1.4"/>
                        </svg>
                    </span>
                    <span class="quick-label">Inflate tyres</span>
                    <span class="quick-hint">Pressure check</span>
                </button>
            </section>

            <section class="history" aria-labelledby="history-title">
                <div class="section-head">
                    <h2 id="history-title">History</h2>
                    <button id="refreshBtn" class="btn ghost small" type="button">Refresh</button>
                </div>
                <div class="chips" id="filters" role="group" aria-label="Filter history">
                    <button class="chip" type="button" data-filter="all" aria-pressed="true">All</button>
                    <button class="chip" type="button" data-filter="refuel" aria-pressed="false">Refuel</button>
                    <button class="chip" type="button" data-filter="service" aria-pressed="false">Service</button>
                    <button class="chip" type="button" data-filter="tyre_change" aria-pressed="false">Tyre change</button>
                    <button class="chip" type="button" data-filter="tyre_inflate" aria-pressed="false">Tyre inflate</button>
                </div>
                <ol id="entries" class="entries" aria-live="polite"></ol>
                <p id="empty" class="empty" hidden>No records yet. Use one of the four buttons above to add your first.</p>
                <nav id="pager" class="pager" aria-label="History pages" hidden></nav>
            </section>
        </main>
    </div>

    <dialog id="entryDialog" class="sheet" aria-labelledby="entryTitle">
        <form id="entryForm">
            <div class="sheet-head">
                <div class="sheet-heading">
                    <span id="entryCarName" class="sheet-eyebrow">My car</span>
                    <h2 id="entryTitle">Add</h2>
                </div>
                <button id="entryClose" class="icon-btn" type="button" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div id="entryFields" class="fields"></div>
            <p id="entryError" class="form-error" role="alert" hidden></p>
            <div class="sheet-actions">
                <button id="deleteBtn" class="btn danger" type="button" hidden>Delete</button>
                <button id="cancelBtn" class="btn secondary" type="button">Cancel</button>
                <button id="saveBtn" class="btn primary" type="submit">Save</button>
            </div>
        </form>
    </dialog>

    <dialog id="carsDialog" class="sheet" aria-labelledby="carsTitle">
        <div class="sheet-panel">
            <div class="sheet-head">
                <div class="sheet-heading">
                    <span class="sheet-eyebrow">Garage</span>
                    <h2 id="carsTitle">Cars</h2>
                </div>
                <button id="carsClose" class="icon-btn" type="button" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div id="carsList" class="cars-list"></div>
            <form id="addCarForm" class="add-car-form">
                <label class="field">
                    <span>Add a car</span>
                    <div class="input-row">
                        <input id="newCarName" name="name" type="text" maxlength="60" required autocomplete="off" placeholder="e.g. Family car">
                        <button id="addCarBtn" class="btn primary" type="submit">Add</button>
                    </div>
                </label>
            </form>
            <p id="carsError" class="form-error" role="alert" hidden></p>
        </div>
    </dialog>

    <dialog id="carDialog" class="sheet" aria-labelledby="carDialogTitle">
        <form id="carForm">
            <div class="sheet-head">
                <div class="sheet-heading">
                    <span class="sheet-eyebrow">Car</span>
                    <h2 id="carDialogTitle">Edit car</h2>
                </div>
                <button id="carClose" class="icon-btn" type="button" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div class="fields">
                <label class="field">
                    <span>Car name</span>
                    <input id="carNameInput" name="name" type="text" maxlength="60" required autocomplete="off" placeholder="e.g. Family car">
                </label>
            </div>
            <p id="carError" class="form-error" role="alert" hidden></p>
            <div class="sheet-actions">
                <button id="carCancelBtn" class="btn secondary" type="button">Cancel</button>
                <button id="carSaveBtn" class="btn primary" type="submit">Save</button>
            </div>
        </form>
    </dialog>

    <dialog id="settingsDialog" class="sheet" aria-labelledby="settingsTitle">
        <form id="settingsForm">
            <div class="sheet-head">
                <div class="sheet-heading">
                    <span class="sheet-eyebrow">Preferences</span>
                    <h2 id="settingsTitle">Settings</h2>
                </div>
                <button id="settingsClose" class="icon-btn" type="button" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div class="fields">
                <label class="field">
                    <span>Currency</span>
                    <input id="settingCurrency" name="currency" type="text" maxlength="8" required autocomplete="off">
                </label>
                <label class="field">
                    <span>Pressure unit</span>
                    <select id="settingPressureUnit" name="pressure_unit">
                        <option value="psi">psi</option>
                        <option value="bar">bar</option>
                        <option value="kPa">kPa</option>
                    </select>
                </label>
            </div>
            <p class="form-hint">Rename your car from the card at the top of the home screen.</p>
            <p id="settingsError" class="form-error" role="alert" hidden></p>
            <div class="sheet-actions">
                <button id="settingsCancelBtn" class="btn secondary" type="button">Cancel</button>
                <button id="settingsSaveBtn" class="btn primary" type="submit">Save</button>
            </div>
        </form>
    </dialog>

    <script src="/app.js" defer></script>
</body>
</html>
