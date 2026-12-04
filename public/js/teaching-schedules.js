document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('scheduleForm');
    if (!form) return;
    const el = id => document.getElementById(id);
    const field = name => form.elements[name];
    const storageKey = form.dataset.storageKey;
    const suggestionLists = {class_name: 'classSuggestions', room: 'roomSuggestions', external_teacher_name: 'externalTeacherSuggestions', center_teacher_name: 'centerTeacherSuggestions'};
    const pickers = new Map();
    const fields = ['teaching_date', 'session', 'period_minutes', 'teacher_type', 'external_teacher_name', 'class_name', 'language_class_id', 'teacher_user_id', 'center_teacher_name', 'content', 'room', 'notes'];
    function readSaved(key, fallback) { try { return JSON.parse(localStorage.getItem(storageKey + key)) ?? fallback; } catch { return fallback; } }
    function saveLocal(key, value) {
        try { localStorage.setItem(storageKey + key, JSON.stringify(value)); return true; }
        catch { el('draftStatus').textContent = 'Trình duyệt không cho lưu tạm. Bạn vẫn có thể lưu lịch dạy.'; return false; }
    }
    const clock = (prefix, time) => { const parts = time.split(':'); el(prefix + '_hour').value = parts[0]; el(prefix + '_minute').value = parts[1]; };
    const readClock = prefix => el(prefix + '_hour').value + ':' + el(prefix + '_minute').value;
    const toMinutes = time => Number(time.slice(0, 2)) * 60 + Number(time.slice(3, 5));
    const weekdayInputs = () => Array.from(document.querySelectorAll('.repeat-day'));
    const normalizeName = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLocaleLowerCase();
    function syncCenterTeacher() {
        const match = Array.from(el('centerTeacherSuggestions').options).find(option => option.dataset.teacherId && option.value === field('center_teacher_name').value);
        field('teacher_user_id').value = match ? match.dataset.teacherId : '';
        field('center_teacher_name').setCustomValidity(field('teacher_type').value === 'account' && !match ? 'Vui lòng chọn giáo viên trung tâm trong danh sách.' : '');
    }
    function updateTeacherType() {
        const external = field('teacher_type').value === 'external';
        el('accountTeacherGroup').hidden = external; el('externalTeacherGroup').hidden = !external;
        field('teacher_user_id').disabled = external; field('teacher_user_id').required = !external;
        field('center_teacher_name').disabled = external; field('center_teacher_name').required = !external;
        field('external_teacher_name').disabled = !external; field('external_teacher_name').required = external;
        syncCenterTeacher();
        closePickers();
    }
    function syncClass() {
        const match = Array.from(el('classSuggestions').options).find(option => option.dataset.classId && option.value === field('class_name').value);
        field('language_class_id').value = match ? match.dataset.classId : '';
    }
    function updateTime(fromPeriods = false) {
        field('start_time').value = readClock('start');
        const duration = Number(field('period_minutes').value);
        const count = Number(field('period_count').value);
        const end = toMinutes(field('start_time').value) + count * duration;
        if (fromPeriods && Number.isInteger(count) && count > 0 && end < 1440) {
            clock('end', String(Math.floor(end / 60)).padStart(2, '0') + ':' + String(end % 60).padStart(2, '0'));
        }
        field('end_time').value = readClock('end');
        const total = toMinutes(field('end_time').value) - toMinutes(field('start_time').value);
        const valid = total > 0 && total % duration === 0 && (!fromPeriods || (Number.isInteger(count) && count > 0 && end < 1440));
        if (!fromPeriods) field('period_count').value = valid ? total / duration : '';
        el('timeSummary').textContent = valid
            ? field('start_time').value + ' – ' + field('end_time').value + ' · ' + field('period_count').value + ' tiết × ' + duration + ' phút = ' + total + ' phút'
            : 'Chọn số tiết nguyên dương và giờ kết thúc trong cùng ngày; khoảng giờ cần chia hết cho ' + duration + ' phút/tiết.';
        el('end_hour').setCustomValidity(valid ? '' : 'Số tiết hoặc khoảng giờ chưa hợp lệ.');
        updateRepeat();
    }
    function updateWeekTimes(enabled, days) {
        const duration = Number(field('period_minutes').value);
        document.querySelectorAll('.repeat-time-row').forEach(row => {
            const iso = row.dataset.iso;
            const selected = enabled && days.includes(Number(iso));
            row.hidden = !selected;
            const custom = el('repeat_custom_' + iso);
            custom.disabled = !selected;
            const start = el('repeat_start_' + iso), end = el('repeat_end_' + iso), session = el('repeat_session_' + iso);
            const editable = selected && custom.checked;
            for (const input of [start, end, session]) { input.disabled = !editable; input.required = editable; }
            if (!custom.checked) { start.value = field('start_time').value; end.value = field('end_time').value; session.value = field('session').value; }
            const pattern = /^([01]\d|2[0-3]):[0-5]\d$/;
            const total = toMinutes(end.value) - toMinutes(start.value);
            const valid = pattern.test(start.value) && pattern.test(end.value) && total > 0 && total % duration === 0;
            end.setCustomValidity(editable && !valid ? 'Khoảng giờ riêng cần kết thúc sau giờ bắt đầu và chia hết cho thời lượng mỗi tiết.' : '');
            el('repeat_result_' + iso).textContent = valid ? start.value + ' – ' + end.value + ' · ' + (total / duration) + ' tiết' : 'Kiểm tra giờ dạng HH:MM và thời lượng tiết';
        });
        el('repeatTimesHint').hidden = days.length > 0;
    }
    function collectWeekTimes() {
        return Object.fromEntries(weekdayInputs().filter(input => input.checked && el('repeat_custom_' + input.value).checked).map(input => {
            const iso = input.value;
            return [iso, {start_time: el('repeat_start_' + iso).value, end_time: el('repeat_end_' + iso).value, session: el('repeat_session_' + iso).value}];
        }));
    }
    function updateRepeat() {
        const enabled = field('repeat').checked && !el('scheduleId').value;
        el('repeatOptions').hidden = !enabled;
        field('repeat_until').disabled = !enabled; field('repeat_until').required = enabled;
        field('repeat_until').min = field('teaching_date').value;
        weekdayInputs().forEach(input => { input.disabled = !enabled; });
        field('repeat').setCustomValidity('');
        const days = weekdayInputs().filter(input => input.checked).map(input => Number(input.value));
        updateWeekTimes(enabled, days);
        if (!enabled) { el('repeatSummary').textContent = ''; return; }
        if (!days.length) field('repeat').setCustomValidity('Chọn ít nhất một thứ để lặp.');
        const first = new Date(field('teaching_date').value + 'T12:00:00');
        const last = new Date(field('repeat_until').value + 'T12:00:00');
        let count = 0;
        for (let date = new Date(first), limit = 0; date <= last && limit <= 365; date.setDate(date.getDate() + 1), limit++) {
            if (days.includes(date.getDay() || 7)) count++;
        }
        el('repeatSummary').textContent = 'Dự kiến tạo ' + count + ' lịch dạy, theo khung giờ của từng thứ bên trên.';
    }
    function populate(data = {}) {
        form.reset(); form.action = data.url || form.dataset.storeUrl;
        el('scheduleMethod').value = data.id ? 'PUT' : 'POST'; el('scheduleId').value = data.id || '';
        el('scheduleTitle').textContent = data.id ? 'Sửa lịch dạy (chỉ ngày này)' : 'Xếp lịch dạy';
        for (const key of fields) if (data[key] !== undefined) field(key).value = data[key] ?? '';
        if (data.teacher_user_id) {
            const match = Array.from(el('centerTeacherSuggestions').options).find(option => option.dataset.teacherId === String(data.teacher_user_id));
            if (match) field('center_teacher_name').value = match.value;
        }
        if (!data.class_name && data.language_class_id) {
            const match = Array.from(el('classSuggestions').options).find(option => option.dataset.classId === String(data.language_class_id));
            if (match) field('class_name').value = match.value;
        }
        syncClass();
        clock('start', data.start_time || '07:00');
        field('period_count').value = data.period_count || 1;
        if (data.end_time) clock('end', data.end_time);
        updateTime(!data.end_time);
        updateTeacherType();
        el('repeatSection').hidden = !!data.id;
        field('repeat').checked = !data.id && (data.repeat === true || String(data.repeat) === '1');
        field('repeat_until').value = data.repeat_until || '';
        weekdayInputs().forEach(input => { input.checked = (data.repeat_weekdays || []).map(String).includes(input.value); });
        document.querySelectorAll('.repeat-time-row').forEach(row => {
            const iso = row.dataset.iso, custom = data.repeat_times?.[iso];
            el('repeat_custom_' + iso).checked = !!custom;
            if (custom) { el('repeat_start_' + iso).value = custom.start_time; el('repeat_end_' + iso).value = custom.end_time; el('repeat_session_' + iso).value = custom.session; }
        });
        updateRepeat();
        closePickers();
    }
    document.querySelectorAll('.save-suggestion').forEach(button => button.addEventListener('click', () => {
        const name = button.dataset.field, value = field(name).value.trim();
        if (!value) { el('draftStatus').textContent = 'Nhập giá trị trước khi lưu tạm.'; field(name).focus(); return; }
        const stored = readSaved('-suggestions-' + name, []);
        const values = Array.isArray(stored) ? stored.filter(item => typeof item === 'string') : [];
        if (!values.includes(value)) values.push(value);
        if (saveLocal('-suggestions-' + name, values.slice(-100))) {
            addSuggestion(name, value);
            openPicker(name);
            el('draftStatus').textContent = 'Đã lưu tạm “' + value + '” để gợi ý lần sau trên trình duyệt này.';
        }
    }));
    function addSuggestion(name, value) {
        const list = el(suggestionLists[name]);
        if (Array.from(list.options).some(option => option.value === value)) return;
        const option = document.createElement('option'); option.value = value; list.appendChild(option);
    }
    for (const name of Object.keys(suggestionLists)) {
        const saved = readSaved('-suggestions-' + name, []);
        if (Array.isArray(saved)) saved.filter(value => typeof value === 'string').forEach(value => addSuggestion(name, value));
    }
    function closePickers(except) {
        for (const [name, picker] of pickers) {
            if (name === except) continue;
            picker.menu.hidden = true;
            picker.toggle.setAttribute('aria-expanded', 'false');
            field(name).setAttribute('aria-expanded', 'false');
        }
    }
    function openPicker(name, query = '') {
        const picker = pickers.get(name);
        if (!picker || field(name).disabled) return;
        closePickers(name);
        // Reload saved names whenever opened, including names saved in another tab.
        const saved = readSaved('-suggestions-' + name, []);
        if (Array.isArray(saved)) saved.filter(value => typeof value === 'string').forEach(value => addSuggestion(name, value));
        const values = [...new Set(Array.from(el(suggestionLists[name]).options).map(option => option.value))]
            .filter(value => normalizeName(value).includes(normalizeName(query.trim())));
        picker.menu.replaceChildren();
        const heading = document.createElement('div'); heading.className = 'saved-picker-heading';
        heading.textContent = 'Chọn từ danh sách · ' + values.length + ' tên'; picker.menu.appendChild(heading);
        if (!values.length) {
            const empty = document.createElement('div'); empty.className = 'saved-picker-empty';
            empty.textContent = name === 'center_teacher_name' ? 'Không tìm thấy giáo viên trung tâm phù hợp.' : (query ? 'Không có tên phù hợp. Bạn có thể nhập tên mới.' : 'Chưa có tên đã lưu. Nhập tên rồi bấm Lưu tạm.');
            picker.menu.appendChild(empty);
        }
        for (const value of values) {
            const option = document.createElement('button'); option.type = 'button'; option.className = 'saved-picker-option';
            option.setAttribute('role', 'option'); option.setAttribute('aria-selected', String(field(name).value === value));
            option.textContent = value;
            option.addEventListener('click', () => {
                field(name).value = value;
                if (name === 'class_name') syncClass();
                if (name === 'center_teacher_name') syncCenterTeacher();
                closePickers(); field(name).focus();
            });
            option.addEventListener('keydown', event => {
                const options = Array.from(picker.menu.querySelectorAll('button'));
                const index = options.indexOf(option);
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault(); options[(index + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length].focus();
                } else if (event.key === 'Escape') { event.preventDefault(); closePickers(); field(name).focus(); }
            });
            picker.menu.appendChild(option);
        }
        picker.menu.hidden = false;
        picker.toggle.setAttribute('aria-expanded', 'true');
        field(name).setAttribute('aria-expanded', 'true');
    }
    for (const name of Object.keys(suggestionLists)) {
        const input = field(name), group = input.closest('.input-group');
        group.classList.add('saved-picker');
        input.removeAttribute('list'); input.setAttribute('autocomplete', 'off');
        input.setAttribute('role', 'combobox'); input.setAttribute('aria-autocomplete', 'list'); input.setAttribute('aria-expanded', 'false');
        const toggle = document.createElement('button'); toggle.type = 'button'; toggle.className = 'btn btn-outline-primary saved-picker-toggle';
        toggle.setAttribute('data-keep-label', '');
        toggle.textContent = name === 'center_teacher_name' ? 'Chọn giáo viên ▾' : 'Chọn đã lưu ▾'; toggle.setAttribute('aria-label', 'Xổ xuống danh sách để chọn'); toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-haspopup', 'listbox');
        const menu = document.createElement('div'); menu.className = 'saved-picker-menu'; menu.id = 'savedPicker-' + name; menu.hidden = true; menu.setAttribute('role', 'listbox'); menu.setAttribute('aria-label', 'Tên đã lưu');
        toggle.setAttribute('aria-controls', menu.id); input.setAttribute('aria-controls', menu.id);
        group.insertBefore(toggle, group.querySelector('.save-suggestion')); group.appendChild(menu);
        pickers.set(name, {menu, toggle, group});
        toggle.addEventListener('click', () => { if (menu.hidden) openPicker(name); else closePickers(); });
        input.addEventListener('input', () => openPicker(name, input.value));
        input.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') { event.preventDefault(); openPicker(name); menu.querySelector('button')?.focus(); }
            else if (event.key === 'Escape') closePickers();
        });
    }
    document.addEventListener('click', event => {
        for (const picker of pickers.values()) if (picker.group.contains(event.target)) return;
        closePickers();
    });
    el('scheduleModal').addEventListener('hidden.bs.modal', () => closePickers());
    el('saveDraft').addEventListener('click', () => {
        const draft = Object.fromEntries(fields.map(name => [name, field(name).value]));
        Object.assign(draft, {start_time: readClock('start'), end_time: readClock('end'), period_count: field('period_count').value, repeat: field('repeat').checked, repeat_until: field('repeat_until').value, repeat_weekdays: weekdayInputs().filter(input => input.checked).map(input => input.value), repeat_times: collectWeekTimes()});
        if (saveLocal('-draft', draft)) el('draftStatus').textContent = 'Đã lưu bản nháp trên trình duyệt này. Bấm Mở bản nháp để dùng lại (tạo lịch mới).';
    });
    el('restoreDraft').addEventListener('click', () => {
        const draft = readSaved('-draft', null);
        if (draft) { populate(draft); el('draftStatus').textContent = 'Đã mở bản nháp để tạo lịch mới. Kiểm tra ngày và bấm Lưu lịch dạy khi hoàn tất.'; }
        else el('draftStatus').textContent = 'Chưa có bản nháp được lưu.';
    });
    el('newSchedule')?.addEventListener('click', () => populate());
    document.querySelectorAll('.add-slot').forEach(button => button.addEventListener('click', () => populate({teaching_date: button.dataset.date})));
    document.querySelectorAll('.edit-schedule').forEach(button => button.addEventListener('click', () => populate(JSON.parse(button.dataset.schedule))));
    for (const id of ['start_hour', 'start_minute', 'duration30', 'duration45']) el(id).addEventListener('change', () => updateTime(true));
    for (const id of ['end_hour', 'end_minute']) el(id).addEventListener('change', () => updateTime());
    field('period_count').addEventListener('input', () => updateTime(true));
    for (const [id, step] of [['decreasePeriods', -1], ['increasePeriods', 1]]) el(id).addEventListener('click', () => {
        field('period_count').value = Math.max(1, Math.min(47, (Number(field('period_count').value) || 1) + step)); updateTime(true);
    });
    field('teacher_type').addEventListener('change', updateTeacherType);
    field('center_teacher_name').addEventListener('input', syncCenterTeacher);
    field('session').addEventListener('change', updateRepeat);
    document.querySelectorAll('.repeat-custom,.repeat-clock,.repeat-session').forEach(input => input.addEventListener('change', updateRepeat));
    document.querySelectorAll('.repeat-clock').forEach(input => input.addEventListener('input', updateRepeat));
    field('class_name').addEventListener('input', syncClass);
    for (const id of ['repeat', 'repeat_until', 'teaching_date']) el(id).addEventListener('change', updateRepeat);
    weekdayInputs().forEach(input => input.addEventListener('change', updateRepeat));
    document.querySelectorAll('.repeat-preset').forEach(button => button.addEventListener('click', () => {
        weekdayInputs().forEach(input => { input.checked = button.dataset.days.split(',').includes(input.value); }); updateRepeat();
    }));
    form.addEventListener('submit', event => { syncClass(); syncCenterTeacher(); updateTime(true); updateRepeat(); if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); } });
    const bulkForm = el('scheduleBulkForm');
    if (bulkForm) {
        const boxes = Array.from(document.querySelectorAll('.schedule-select'));
        const all = el('selectAllSchedules'), remove = el('deleteSelectedSchedules');
        const refreshSelection = () => {
            const count = boxes.filter(box => box.checked).length;
            el('scheduleSelectionCount').textContent = 'Đã chọn ' + count + ' lịch';
            remove.disabled = count === 0;
            all.disabled = boxes.length === 0; all.checked = count > 0 && count === boxes.length;
            all.indeterminate = count > 0 && count < boxes.length;
            bulkForm.dataset.confirm = 'Xóa ' + count + ' lịch dạy đã chọn? Các lịch không được chọn sẽ được giữ lại.';
            boxes.forEach(box => box.closest('tr').classList.toggle('schedule-row-selected', box.checked));
        };
        all.addEventListener('change', () => { boxes.forEach(box => { box.checked = all.checked; }); refreshSelection(); });
        boxes.forEach(box => box.addEventListener('change', refreshSelection));
        bulkForm.addEventListener('submit', event => { if (!boxes.some(box => box.checked)) event.preventDefault(); });
        refreshSelection();
    }
    const previous = JSON.parse(el('scheduleOldInput').textContent);
    if (previous) {
        previous.id = previous.schedule_id;
        if (previous._method === 'PUT' && previous.id) previous.url = form.dataset.storeUrl + '/' + encodeURIComponent(previous.id);
        populate(previous); new bootstrap.Modal(el('scheduleModal')).show();
    }
});
