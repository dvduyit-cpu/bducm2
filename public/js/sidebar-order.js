document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-menu-order]');
    const customize = document.querySelector('[data-menu-customize]');
    if (!root || !customize) return;

    const sections = new Map();
    const links = new Map();
    const defaults = [];
    let current;
    // Consecutive nav blocks belong to the same heading, including Công việc.
    Array.from(root.children).forEach(node => {
        if (node.classList.contains('sidebar-label')) {
            const key = (node.querySelector('span') || node).textContent.trim();
            const section = document.createElement('section');
            root.insertBefore(section, node);
            section.append(node);
            current = {key, section, label: node, nav: null};
            sections.set(key, current);
            defaults.push({key, items: []});
        } else if (node.classList.contains('sidebar-nav') && current) {
            const firstNav = current.nav === null;
            if (firstNav) {
                current.nav = node;
                current.section.append(node);
            }
            Array.from(node.querySelectorAll('a.nav-link')).forEach(link => {
                const url = new URL(link.href);
                const id = url.pathname + url.search;
                links.set(id, link);
                defaults[defaults.length - 1].items.push(id);
                current.nav.append(link);
            });
            // Keep the first nav: existing collapse listeners refer to it.
            if (!firstNav) node.remove();
        }
    });
    // All sibling navs have now been merged into the first nav in each group.
    const clone = value => JSON.parse(JSON.stringify(value));
    const snapshot = () => Array.from(root.children).filter(node => node.tagName === 'SECTION').map(section => {
        const entry = Array.from(sections.values()).find(group => group.section === section);
        return {key: entry.key, items: Array.from(entry.nav.querySelectorAll('a.nav-link')).map(link => {
            const url = new URL(link.href);
            return url.pathname + url.search;
        })};
    });
    const apply = order => {
        const usedGroups = new Set();
        const usedItems = new Set();
        const appendItems = (key, items) => {
            if (!sections.has(key) || !Array.isArray(items)) return;
            items.forEach(id => {
                if (!links.has(id) || usedItems.has(id)) return;
                sections.get(key).nav.append(links.get(id));
                usedItems.add(id);
            });
        };
        [...order, ...defaults].forEach(group => {
            if (!sections.has(group.key) || usedGroups.has(group.key)) return;
            root.append(sections.get(group.key).section);
            usedGroups.add(group.key);
        });
        order.forEach(group => appendItems(group.key, group.items));
        defaults.forEach(group => appendItems(group.key, group.items));
        sections.forEach(({label, nav}) => {
            if (nav.querySelector('.active')) {
                label.classList.remove('is-collapsed');
                label.setAttribute('aria-expanded', 'true');
                nav.classList.remove('is-collapsed');
            }
        });
    };
    try {
        const saved = JSON.parse(root.dataset.menuOrder);
        if (Array.isArray(saved.groups)) apply(saved.groups.filter(group => group && typeof group.key === 'string'));
    } catch (_) { /* Invalid preferences fall back to the visible, permitted menu. */ }

    const dialog = document.createElement('div');
    dialog.id = 'menuOrderDialog';
    dialog.className = 'modal fade';
    dialog.tabIndex = -1;
    dialog.setAttribute('aria-labelledby', 'menuOrderTitle');
    dialog.innerHTML = '<div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">'
        + '<div class="modal-header"><h5 class="modal-title" id="menuOrderTitle">Sắp xếp menu cá nhân</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>'
        + '<div class="modal-body"><p class="text-muted">Kéo thả từng mục hoặc dùng mũi tên. Chọn nhóm để chuyển mục. Thứ tự chỉ áp dụng cho tài khoản của bạn.</p><div data-order-error class="alert alert-danger d-none" role="alert"></div><div data-order-editor></div></div>'
        + '<div class="modal-footer"><button type="button" class="btn btn-outline-secondary me-auto" data-order-reset>Mặc định</button><button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button type="button" class="btn btn-primary" data-order-save>Lưu thứ tự</button></div></div></div>';
    document.body.append(dialog);
    const modal = bootstrap.Modal.getOrCreateInstance(dialog);
    const editor = dialog.querySelector('[data-order-editor]');
    const errorBox = dialog.querySelector('[data-order-error]');
    const save = dialog.querySelector('[data-order-save]');
    let draft = [];
    let dragged = null;
    const button = (icon, title, action, disabled = false) => {
        const control = document.createElement('button');
        control.type = 'button';
        control.className = 'btn btn-sm btn-outline-secondary';
        control.innerHTML = '<i class="bi bi-arrow-' + icon + '"></i>';
        control.title = title;
        control.setAttribute('aria-label', title);
        control.disabled = disabled;
        control.addEventListener('click', action);
        return control;
    };
    const moveItem = (id, target, before = null) => {
        draft.forEach(group => { group.items = group.items.filter(item => item !== id); });
        const index = before === null ? -1 : target.items.indexOf(before);
        target.items.splice(index < 0 ? target.items.length : index, 0, id);
        render();
    };
    const render = () => {
        editor.replaceChildren();
        draft.forEach((group, groupIndex) => {
            const card = document.createElement('div');
            card.className = 'menu-order-group';
            const heading = document.createElement('div');
            heading.className = 'menu-order-heading';
            const title = document.createElement('span');
            title.textContent = group.key;
            const groupActions = document.createElement('div');
            groupActions.className = 'menu-order-actions';
            [-1, 1].forEach(delta => groupActions.append(button(delta < 0 ? 'up' : 'down', (delta < 0 ? 'Đưa nhóm lên: ' : 'Đưa nhóm xuống: ') + group.key, () => {
                [draft[groupIndex], draft[groupIndex + delta]] = [draft[groupIndex + delta], draft[groupIndex]];
                render();
            }, groupIndex + delta < 0 || groupIndex + delta >= draft.length)));
            heading.append(title, groupActions);
            const list = document.createElement('div');
            list.className = 'menu-order-items';
            list.addEventListener('dragover', event => { if (dragged) event.preventDefault(); });
            list.addEventListener('drop', event => {
                if (!dragged) return;
                event.preventDefault();
                const targetId = event.target.closest('[data-item-id]')?.dataset.itemId;
                if (targetId !== dragged) moveItem(dragged, group, targetId || null);
                dragged = null;
            });
            group.items.forEach((id, itemIndex) => {
                const row = document.createElement('div');
                row.className = 'menu-order-item';
                row.draggable = true;
                row.dataset.itemId = id;
                row.addEventListener('dragstart', event => {
                    if (event.target.closest('button, select')) { event.preventDefault(); return; }
                    dragged = id;
                    event.dataTransfer.setData('text/plain', id);
                    event.dataTransfer.effectAllowed = 'move';
                    row.classList.add('is-dragging');
                });
                row.addEventListener('dragend', () => { dragged = null; row.classList.remove('is-dragging'); });
                const name = document.createElement('span');
                name.className = 'menu-order-name';
                name.textContent = links.get(id).textContent.trim();
                const actions = document.createElement('div');
                actions.className = 'menu-order-actions';
                [-1, 1].forEach(delta => actions.append(button(delta < 0 ? 'up' : 'down', (delta < 0 ? 'Đưa lên: ' : 'Đưa xuống: ') + name.textContent, () => {
                    [group.items[itemIndex], group.items[itemIndex + delta]] = [group.items[itemIndex + delta], group.items[itemIndex]];
                    render();
                }, itemIndex + delta < 0 || itemIndex + delta >= group.items.length)));
                const destination = document.createElement('select');
                destination.className = 'form-select form-select-sm menu-order-destination';
                destination.setAttribute('aria-label', 'Nhóm của ' + name.textContent);
                draft.forEach(candidate => destination.add(new Option(candidate.key, candidate.key, false, candidate.key === group.key)));
                destination.addEventListener('change', () => moveItem(id, draft.find(candidate => candidate.key === destination.value)));
                row.append(name, actions, destination);
                list.append(row);
            });
            card.append(heading, list);
            editor.append(card);
        });
    };
    customize.addEventListener('click', () => {
        draft = snapshot();
        errorBox.classList.add('d-none');
        render();
        modal.show();
    });
    dialog.querySelector('[data-order-reset]').addEventListener('click', () => { draft = clone(defaults); render(); });
    save.addEventListener('click', async () => {
        save.disabled = true;
        editor.inert = true;
        const payload = clone(draft);
        try {
            const response = await fetch(root.dataset.menuOrderUrl, {
                method: 'PUT',
                headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify({groups: payload}),
            });
            if (!response.ok) throw new Error('Không lưu được thứ tự menu. Vui lòng thử lại hoặc đăng nhập lại.');
            apply(payload);
            modal.hide();
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.classList.remove('d-none');
        } finally {
            save.disabled = false;
            editor.inert = false;
        }
    });
});
