/* Multi-step booking request wizard. Talks to /api/booking/* (JSON). No dependencies. */
(function () {
    'use strict';

    var app = document.getElementById('booking-app');
    if (!app) { return; }

    var form = document.getElementById('booking-form');
    var csrf = app.getAttribute('data-csrf');
    var preselect = app.getAttribute('data-preselect');
    var $ = function (sel, root) { return (root || app).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || app).querySelectorAll(sel)); };

    var TYPE_LABELS = { individual: 'Individual', couples: 'Couples', small_group: 'Small group', group: 'Group class', corporate: 'Corporate', custom: 'Custom session' };
    var TYPE_HINTS = { individual: 'Just you, one-to-one', couples: 'You and one other person', small_group: 'Friends or family together', group: 'A larger group class', corporate: 'For a workplace team', custom: 'Something tailored — tell me more' };
    var LOC_ICONS = { in_home: 'home', studio: 'studio', outdoor: 'tree' };
    var STEP_FIELDS = { service_id: 1, session_type: 2, participants: 2, location_type: 3, location_id: 3, date: 4, time: 4,
        first_name: 5, last_name: 5, email: 5, phone: 5, preferred_contact: 5, address_line: 5, city: 5, postal_code: 5, message: 5, preferences: 5, accept_policies: 6 };

    var state = { step: 1, services: [], service: null, sessionType: null, participants: 1, location: null, locationId: null, month: null, date: null, time: null, timeLabel: null, availableDates: [] };

    // ------------------------------------------------------------------ helpers
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    }
    function svg(name) {
        var paths = {
            home: '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/>',
            studio: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M8 4v6M16 4v6"/>',
            tree: '<path d="M12 22v-7"/><path d="M8 15h8l-2.5-4H16l-4-7-4 7h2.5Z"/>',
            user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>'
        };
        return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (paths[name] || '') + '</svg>';
    }
    function money(cents) {
        var v = cents / 100;
        return '$' + (v % 1 === 0 ? v.toFixed(0) : v.toFixed(2));
    }
    function announce(msg) {
        var live = $('[data-live]');
        live.textContent = '';
        setTimeout(function () { live.textContent = msg; }, 50);
    }
    function showError(msg) {
        var box = $('[data-error]');
        if (!msg) { box.classList.add('d-none'); box.textContent = ''; return; }
        box.textContent = msg;
        box.classList.remove('d-none');
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    function api(url, opts) {
        opts = opts || {};
        opts.headers = Object.assign({ 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, opts.headers || {});
        opts.credentials = 'same-origin';
        return fetch(url, opts).then(function (res) {
            return res.json().catch(function () { return { ok: false, error: 'Unexpected response from the server.' }; }).then(function (data) {
                data._status = res.status;
                return data;
            });
        });
    }
    function qs(params) {
        return Object.keys(params).filter(function (k) { return params[k] !== null && params[k] !== undefined && params[k] !== ''; })
            .map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&');
    }
    function ymd(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    function prettyDate(s) {
        var p = s.split('-');
        return new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString('en-NZ', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
    }

    // ------------------------------------------------------------------ step navigation
    function goTo(step, focus) {
        state.step = step;
        $$('[data-step]').forEach(function (fs) { fs.hidden = +fs.getAttribute('data-step') !== step; });
        $$('[data-progress]').forEach(function (li) {
            var n = +li.getAttribute('data-progress');
            li.classList.toggle('is-current', n === step);
            li.classList.toggle('is-done', n < step);
            if (n === step) { li.setAttribute('aria-current', 'step'); } else { li.removeAttribute('aria-current'); }
        });
        $('[data-back]').hidden = step === 1;
        $('[data-next]').hidden = step === 6;
        $('[data-submit]').hidden = step !== 6;
        if (step === 4) { loadMonth(state.month || (state.date ? state.date.slice(0, 7) : null)); }
        if (step === 5) { $('[data-address]').hidden = !(state.location && state.location.type === 'in_home'); }
        if (step === 6) { renderReview(); }
        updateNext();
        showError(null);
        if (focus !== false) {
            var legend = $('[data-step="' + step + '"] .booking-step__title');
            if (legend) { legend.focus({ preventScroll: true }); }
            app.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        announce('Step ' + step + ' of 6');
    }

    function canContinue() {
        switch (state.step) {
            case 1: return !!state.service;
            case 2:
                if (!state.sessionType) { return false; }
                if (needsCount()) {
                    var p = +$('#participants').value;
                    return p >= minCount() && p <= state.service.max_participants;
                }
                return true;
            case 3:
                if (!state.location) { return false; }
                return !(state.location.locations.length > 1 && !state.locationId);
            case 4: return !!(state.date && state.time);
            case 5: return true; // validated on click so errors can be shown
            default: return true;
        }
    }
    function updateNext() { $('[data-next]').disabled = !canContinue(); }

    $('[data-next]').addEventListener('click', function () {
        if (state.step === 5 && !validateDetails()) { return; }
        if (canContinue()) { goTo(state.step + 1); }
    });
    $('[data-back]').addEventListener('click', function () { goTo(Math.max(1, state.step - 1)); });

    // ------------------------------------------------------------------ step 1: services
    function renderServices() {
        var wrap = $('[data-services]');
        if (!state.services.length) {
            wrap.innerHTML = '<div class="col-12"><p>No services are open for online booking right now. Please <a href="/contact">get in touch</a>.</p></div>';
            return;
        }
        var html = '';
        var lastCat = null;
        state.services.forEach(function (s) {
            if (s.category !== lastCat) {
                lastCat = s.category;
                if (s.category) { html += '<div class="col-12"><p class="choice__group">' + esc(s.category) + '</p></div>'; }
            }
            html += '<div class="col-md-6"><label class="choice">' +
                '<input type="radio" name="service_id" value="' + s.id + '">' +
                '<span class="choice__body"><span class="choice__title">' + esc(s.name) + '</span>' +
                '<span class="choice__meta">' + esc(s.duration_label) + ' · ' + esc(s.price_label) + '</span>' +
                (s.short_description ? '<span class="choice__desc">' + esc(s.short_description) + '</span>' : '') +
                '</span></label></div>';
        });
        wrap.innerHTML = html;
        $$('input[name="service_id"]', wrap).forEach(function (input) {
            input.addEventListener('change', function () { selectService(+input.value); });
        });
    }

    function selectService(id) {
        var s = state.services.filter(function (x) { return x.id === id; })[0];
        if (!s) { return; }
        var changed = !state.service || state.service.id !== s.id;
        state.service = s;
        if (changed) {
            state.sessionType = s.session_types.length === 1 ? s.session_types[0] : null;
            state.location = s.locations.length === 1 ? s.locations[0] : null;
            state.locationId = state.location && state.location.locations.length === 1 ? state.location.locations[0].id : null;
            state.date = state.time = null;
            state.month = null;
        }
        var input = $('input[name="service_id"][value="' + id + '"]');
        if (input) { input.checked = true; }
        renderSessionTypes();
        renderLocations();
        updateNext();
    }

    // ------------------------------------------------------------------ step 2: session type
    function needsCount() { return state.sessionType && ['individual', 'couples'].indexOf(state.sessionType) === -1; }
    function minCount() { return Math.max(state.service.min_participants, 1); }

    function renderSessionTypes() {
        var s = state.service;
        var wrap = $('[data-session-types]');
        wrap.innerHTML = s.session_types.map(function (t) {
            return '<div class="col-sm-6 col-lg-4"><label class="choice"><input type="radio" name="session_type" value="' + t + '"' + (state.sessionType === t ? ' checked' : '') + '>' +
                '<span class="choice__body"><span class="choice__title">' + svg(t === 'individual' ? 'user' : 'users') + esc(TYPE_LABELS[t] || t) + '</span>' +
                '<span class="choice__desc">' + esc(TYPE_HINTS[t] || '') + '</span></span></label></div>';
        }).join('');
        $$('input[name="session_type"]', wrap).forEach(function (input) {
            input.addEventListener('change', function () { state.sessionType = input.value; syncParticipants(); updateNext(); });
        });
        syncParticipants();
    }

    function syncParticipants() {
        var wrap = $('[data-participants-wrap]');
        var input = $('#participants');
        if (!state.service || !needsCount()) {
            wrap.hidden = true;
            state.participants = state.sessionType === 'couples' ? 2 : 1;
            return;
        }
        wrap.hidden = false;
        input.min = minCount();
        input.max = state.service.max_participants;
        if (+input.value < minCount() || +input.value > state.service.max_participants) { input.value = minCount(); }
        state.participants = +input.value;
        $('[data-participants-help]').textContent = 'Between ' + minCount() + ' and ' + state.service.max_participants + ' people.';
    }
    $('#participants').addEventListener('input', function () { state.participants = +this.value; updateNext(); });

    // ------------------------------------------------------------------ step 3: location
    function renderLocations() {
        var s = state.service;
        var wrap = $('[data-location-types]');
        wrap.innerHTML = s.locations.map(function (l) {
            var extra = l.type === 'in_home' && l.travel_fee_cents > 0 ? 'Travel fee ' + money(l.travel_fee_cents) : (l.locations.length === 1 ? l.locations[0].name : (l.locations.length > 1 ? l.locations.length + ' locations' : ''));
            return '<div class="col-md-4"><label class="choice"><input type="radio" name="location_type" value="' + l.type + '"' + (state.location && state.location.type === l.type ? ' checked' : '') + '>' +
                '<span class="choice__body"><span class="choice__title">' + svg(LOC_ICONS[l.type]) + esc(l.label) + '</span>' +
                (extra ? '<span class="choice__meta">' + esc(extra) + '</span>' : '') + '</span></label></div>';
        }).join('');
        $$('input[name="location_type"]', wrap).forEach(function (input) {
            input.addEventListener('change', function () {
                state.location = s.locations.filter(function (l) { return l.type === input.value; })[0];
                state.locationId = state.location.locations.length === 1 ? state.location.locations[0].id : null;
                state.date = state.time = null;
                renderLocationPicker();
                updateNext();
            });
        });
        renderLocationPicker();
    }

    function renderLocationPicker() {
        var picker = $('[data-location-picker]');
        var select = $('#location_id');
        var note = $('[data-location-note]');
        var l = state.location;
        note.textContent = l ? (l.note || '') : '';
        if (!l || l.locations.length <= 1) { picker.hidden = true; return; }
        picker.hidden = false;
        $('[data-location-picker-label]').textContent = l.type === 'studio' ? 'Choose a studio' : 'Choose an outdoor location';
        select.innerHTML = '<option value="">Select…</option>' + l.locations.map(function (x) {
            return '<option value="' + x.id + '"' + (state.locationId === x.id ? ' selected' : '') + '>' + esc(x.name + (x.address ? ' — ' + x.address : '')) + '</option>';
        }).join('');
    }
    $('#location_id').addEventListener('change', function () {
        state.locationId = this.value ? +this.value : null;
        state.date = state.time = null;
        updateNext();
    });

    // ------------------------------------------------------------------ step 4: calendar & slots
    function selectionParams() {
        return { service_id: state.service.id, location_type: state.location.type, location_id: state.locationId };
    }

    function loadMonth(month) {
        var grid = $('[data-cal-grid]');
        grid.setAttribute('aria-busy', 'true');
        api('/api/booking/dates?' + qs(Object.assign(selectionParams(), { month: month || '' }))).then(function (data) {
            grid.removeAttribute('aria-busy');
            if (!data.ok) { showError(data.error || 'Could not load availability.'); return; }
            state.month = data.month;
            state.minMonth = data.min_month;
            state.maxMonth = data.max_month;
            state.availableDates = data.dates;
            // Opening the calendar on an empty month (e.g. late in the month): jump ahead to the first month with times.
            if ((!month || state.autoAdvance) && !data.dates.length && data.month < data.max_month && (state.autoAdvance || 0) < 3) {
                state.autoAdvance = (state.autoAdvance || 0) + 1;
                shiftMonth(1);
                return;
            }
            state.autoAdvance = 0;
            renderCalendar();
            if (state.date && data.dates.indexOf(state.date) !== -1) {
                loadSlots(state.date, true);
            } else if (!state.date) {
                $('[data-slots]').innerHTML = data.dates.length ? '' : '<p class="text-muted-soft">No times are available this month. Try the next month, or <a href="/contact">contact me</a>.</p>';
                $('[data-slots-title]').textContent = data.dates.length ? 'Select a date' : 'No availability';
            }
        });
    }

    function renderCalendar() {
        var parts = state.month.split('-');
        var first = new Date(+parts[0], +parts[1] - 1, 1);
        var today = ymd(new Date());
        $('[data-cal-title]').textContent = first.toLocaleDateString('en-NZ', { month: 'long', year: 'numeric' });
        $('[data-cal-prev]').disabled = state.month <= state.minMonth;
        $('[data-cal-next]').disabled = state.month >= state.maxMonth;

        var html = '';
        ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].forEach(function (d) { html += '<div class="calendar__dow" aria-hidden="true">' + d + '</div>'; });
        var offset = (first.getDay() + 6) % 7;
        for (var i = 0; i < offset; i++) { html += '<span></span>'; }
        var days = new Date(+parts[0], +parts[1], 0).getDate();
        for (var day = 1; day <= days; day++) {
            var date = state.month + '-' + String(day).padStart(2, '0');
            var avail = state.availableDates.indexOf(date) !== -1;
            var cls = 'calendar__day' + (avail ? ' is-available' : '') + (date === state.date ? ' is-selected' : '') + (date === today ? ' is-today' : '');
            var label = prettyDate(date) + (avail ? ', available' : ', unavailable');
            html += '<button type="button" class="' + cls + '" data-date="' + date + '"' + (avail ? '' : ' disabled') +
                ' aria-label="' + esc(label) + '"' + (date === state.date ? ' aria-pressed="true"' : ' aria-pressed="false"') + '>' + day + '</button>';
        }
        var grid = $('[data-cal-grid]');
        grid.innerHTML = html;
        $$('[data-date]', grid).forEach(function (btn) {
            btn.addEventListener('click', function () {
                state.date = btn.getAttribute('data-date');
                state.time = null;
                renderCalendar();
                loadSlots(state.date);
                updateNext();
            });
        });
    }

    $('[data-cal-prev]').addEventListener('click', function () { shiftMonth(-1); });
    $('[data-cal-next]').addEventListener('click', function () { shiftMonth(1); });
    function shiftMonth(delta) {
        var p = state.month.split('-');
        var d = new Date(+p[0], +p[1] - 1 + delta, 1);
        loadMonth(d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'));
    }

    function loadSlots(date, keepTime) {
        var wrap = $('[data-slots]');
        wrap.innerHTML = '<p class="text-muted-soft">Loading times…</p>';
        $('[data-slots-title]').textContent = prettyDate(date);
        api('/api/booking/slots?' + qs(Object.assign(selectionParams(), { date: date }))).then(function (data) {
            if (!data.ok) { wrap.innerHTML = ''; showError(data.error); return; }
            if (!data.slots.length) {
                wrap.innerHTML = '<p class="text-muted-soft">That day just filled up — please choose another date.</p>';
                return;
            }
            if (!keepTime || !data.slots.some(function (s) { return s.value === state.time; })) { state.time = null; }
            wrap.innerHTML = data.slots.map(function (s) {
                var on = s.value === state.time;
                return '<button type="button" class="slot" role="radio" aria-checked="' + on + '" data-time="' + s.value + '" data-label="' + esc(s.label + ' – ' + s.end) + '">' +
                    esc(s.label) + '<small>until ' + esc(s.end) + '</small></button>';
            }).join('');
            $$('[data-time]', wrap).forEach(function (btn) {
                btn.addEventListener('click', function () {
                    state.time = btn.getAttribute('data-time');
                    state.timeLabel = btn.getAttribute('data-label');
                    $$('[data-time]', wrap).forEach(function (b) { b.setAttribute('aria-checked', String(b === btn)); });
                    announce('Selected ' + btn.getAttribute('data-label'));
                    updateNext();
                });
            });
            announce(data.slots.length + ' times available on ' + prettyDate(date));
        });
    }

    // ------------------------------------------------------------------ step 5: details
    function setFieldError(name, msg) {
        var input = form.elements[name];
        if (!input || !input.classList) { return; }
        var id = (input.id || name) + '-error';
        var existing = document.getElementById(id);
        if (existing) { existing.remove(); }
        if (msg) {
            input.classList.add('is-invalid');
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', id);
            var div = document.createElement('div');
            div.className = 'invalid-feedback d-block';
            div.id = id;
            div.textContent = msg;
            (input.type === 'checkbox' ? input.parentNode : input).insertAdjacentElement(input.type === 'checkbox' ? 'beforeend' : 'afterend', div);
        } else {
            input.classList.remove('is-invalid');
            input.removeAttribute('aria-invalid');
        }
    }

    function validateDetails() {
        var errors = {};
        var req = { first_name: 'First name', last_name: 'Last name', email: 'Email', phone: 'Phone' };
        if (state.location && state.location.type === 'in_home') {
            req.address_line = 'Street address';
            req.city = 'City';
            req.postal_code = 'Postcode';
        }
        Object.keys(req).forEach(function (k) {
            if (!form.elements[k].value.trim()) { errors[k] = req[k] + ' is required.'; }
        });
        if (!errors.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.elements.email.value.trim())) { errors.email = 'Enter a valid email address.'; }
        if (!errors.phone && (form.elements.phone.value.replace(/\D/g, '').length < 7)) { errors.phone = 'Enter a valid phone number.'; }
        if (req.postal_code && !errors.postal_code && !/^\d{4}$/.test(form.elements.postal_code.value.trim())) { errors.postal_code = 'Enter a valid 4-digit New Zealand postcode.'; }
        ['first_name', 'last_name', 'email', 'phone', 'address_line', 'city', 'postal_code'].forEach(function (k) { setFieldError(k, errors[k]); });
        var keys = Object.keys(errors);
        if (keys.length) {
            form.elements[keys[0]].focus();
            showError('Please check the highlighted fields.');
            return false;
        }
        return true;
    }

    // ------------------------------------------------------------------ step 6: review
    function estimate() {
        var s = state.service;
        var travel = state.location.type === 'in_home' ? (state.location.travel_fee_cents || 0) : 0;
        var base;
        if (s.pricing_type === 'free') { base = 'Complimentary'; }
        else if (s.pricing_type === 'quote' || s.price_cents === null) { base = 'Custom quote — to be confirmed'; }
        else if (s.pricing_type === 'per_person') { base = money(s.price_cents * state.participants) + ' (' + money(s.price_cents) + ' × ' + state.participants + ')'; }
        else if (s.pricing_type === 'starting') { base = 'From ' + money(s.price_cents); }
        else { base = money(s.price_cents); }
        return { base: base, travel: travel };
    }

    function renderReview() {
        var s = state.service;
        var l = state.location;
        var locName = l.type === 'in_home'
            ? 'In your home — ' + [form.elements.address_line.value, form.elements.city.value].filter(Boolean).join(', ')
            : (l.locations.filter(function (x) { return x.id === state.locationId; })[0] || {}).name || (l.type === 'outdoor' ? 'Outdoors — meeting point confirmed by email' : l.label);
        var est = estimate();
        var rows = [
            ['Service', s.name],
            ['Session type', TYPE_LABELS[state.sessionType]],
            ['Location', locName],
            ['Date', prettyDate(state.date)],
            ['Time', state.timeLabel || state.time],
            ['Duration', s.duration_label],
            ['Participants', String(state.participants)],
            ['Price', est.base],
            est.travel ? ['Travel fee', money(est.travel)] : null,
            ['Name', form.elements.first_name.value + ' ' + form.elements.last_name.value],
            ['Email', form.elements.email.value],
            ['Phone', form.elements.phone.value]
        ].filter(Boolean);
        $('[data-review]').innerHTML = rows.map(function (r) {
            return '<div><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>';
        }).join('');
        if (s.preparation) {
            $('[data-review]').insertAdjacentHTML('beforeend', '<div><dt>How to prepare</dt><dd>' + esc(s.preparation) + '</dd></div>');
        }
    }

    // ------------------------------------------------------------------ submit
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var accept = form.elements.accept_policies;
        if (!accept.checked) {
            setFieldError('accept_policies', 'Please confirm you accept the policies to continue.');
            accept.focus();
            return;
        }
        setFieldError('accept_policies', null);
        var btn = $('[data-submit]');
        btn.disabled = true;
        btn.textContent = 'Sending…';

        var payload = {
            service_id: state.service.id,
            session_type: state.sessionType,
            participants: state.participants,
            location_type: state.location.type,
            location_id: state.locationId,
            date: state.date,
            time: state.time,
            accept_policies: '1'
        };
        ['first_name', 'last_name', 'email', 'phone', 'preferred_contact', 'address_line', 'city', 'postal_code', 'message', 'preferences', 'website'].forEach(function (k) {
            payload[k] = form.elements[k] ? form.elements[k].value : '';
        });

        api('/api/booking', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify(payload)
        }).then(function (data) {
            btn.disabled = false;
            btn.textContent = 'Send booking request';
            if (data.ok) {
                form.hidden = true;
                $('.booking-progress').hidden = true;
                var success = $('[data-success]');
                $('[data-success-message]').textContent = data.message;
                $('[data-success-ref]').textContent = data.reference;
                $('[data-success-email]').textContent = data.email || payload.email;
                if (data.manage_url) { $('[data-success-manage]').href = data.manage_url; } else { $('[data-success-manage]').hidden = true; }
                success.hidden = false;
                success.focus();
                app.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }
            if (data._status === 419) {
                showError('Your session expired. Please refresh the page and try again.');
                return;
            }
            var errors = data.errors || {};
            var keys = Object.keys(errors);
            if (keys.length) {
                var step = Math.min.apply(null, keys.map(function (k) { return STEP_FIELDS[k] || 6; }));
                if (errors.time) {
                    state.time = null;
                }
                goTo(step);
                keys.forEach(function (k) { setFieldError(k, errors[k]); });
                showError(errors[keys[0]] || data.error);
                if (step === 4 && state.date) { loadSlots(state.date); }
            } else {
                showError(data.error || 'Something went wrong. Please try again.');
            }
        }).catch(function () {
            btn.disabled = false;
            btn.textContent = 'Send booking request';
            showError('We could not reach the server. Please check your connection and try again.');
        });
    });

    // ------------------------------------------------------------------ init
    api('/api/booking/services').then(function (data) {
        if (!data.ok) { showError(data.error || 'Could not load services.'); return; }
        if (data.csrf) { csrf = data.csrf; }
        state.services = data.services;
        renderServices();
        if (preselect) {
            var match = state.services.filter(function (s) { return s.slug === preselect; })[0];
            if (match) {
                selectService(match.id);
                goTo(2, false);
                return;
            }
        }
        goTo(1, false);
    }).catch(function () {
        showError('We could not load the booking form. Please refresh the page.');
    });
})();
