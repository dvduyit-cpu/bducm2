(() => {
    const start = () => {
        const forms = [...document.querySelectorAll('[data-punch-form]')];
        if (!forms.length) return;
        const locationStatus = document.getElementById('attendance-location-status');
        const status = document.getElementById('attendance-status');
        const retry = document.getElementById('attendance-location-retry');
        const notice = document.getElementById('attendance-notice');
        const showNotice = (message, success = false) => {
            if (!notice || typeof notice.showModal !== 'function') {
                window.alert(message);
                return;
            }
            notice.dataset.success = String(success);
            document.getElementById('attendance-notice-title').textContent = success ? 'Chấm công thành công' : 'Chưa thể chấm công';
            document.getElementById('attendance-notice-message').textContent = message;
            document.getElementById('attendance-notice-icon').textContent = success ? '✓' : '!';
            document.getElementById('attendance-notice-history').hidden = !success;
            if (!notice.open) notice.showModal();
        };
        document.getElementById('attendance-notice-close')?.addEventListener('click', () => notice.close());
        let pendingLocation = null;
        let sending = false;

        const setKind = (form, next) => {
            if (next !== 'in' && next !== 'out') return;
            form.querySelector('[name="kind"]').value = next;
            const button = form.querySelector('button');
            button.classList.toggle('attendance-circle-in', next === 'in');
            button.classList.toggle('attendance-circle-out', next === 'out');
            button.querySelector('i').className = next === 'in' ? 'bi bi-box-arrow-in-right' : 'bi bi-box-arrow-right';
            button.querySelector('[data-punch-label]').textContent = next === 'in' ? 'Check in' : 'Check out';
            button.querySelector('[data-punch-caption]').textContent = next === 'in' ? 'Đến làm việc' : 'Kết thúc ca';
        };
        const refreshState = async form => {
            if (!form.dataset.stateUrl) return;
            const response = await fetch(form.dataset.stateUrl, {
                cache: 'no-store', credentials: 'same-origin', headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('Chưa kiểm tra được trạng thái chấm công. Hãy tải lại trang rồi thử lại.');
            setKind(form, (await response.json()).next_kind);
        };
        const refreshIdle = () => {
            if (!sending && !document.hidden) forms.forEach(form => refreshState(form).catch(() => {}));
        };
        window.setInterval(refreshIdle, 30000);
        document.addEventListener('visibilitychange', refreshIdle);

        const requestLocation = () => {
            if (pendingLocation) return pendingLocation;
            if (!window.isSecureContext || !navigator.geolocation) {
                const message = !window.isSecureContext
                    ? 'Hãy mở trang bằng HTTPS để cấp quyền vị trí và chấm công.'
                    : 'Trình duyệt chưa hỗ trợ vị trí. Hãy mở trang bằng Chrome hoặc Safari.';
                locationStatus.textContent = 'Chưa nhận được vị trí.';
                return Promise.reject(new Error(message));
            }
            locationStatus.textContent = 'Đang lấy vị trí. Hãy chọn Cho phép nếu trình duyệt hỏi.';
            retry.disabled = true;
            pendingLocation = new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(position => {
                    locationStatus.textContent = 'Đã nhận vị trí. Bạn có thể Check in / Check out.';
                    resolve(position.coords);
                }, error => {
                    const messages = {
                        1: 'Quyền vị trí đang bị chặn. Mở cài đặt quyền của trang bên cạnh thanh địa chỉ, cho phép Vị trí rồi bấm Lấy lại vị trí. Nếu đã chặn, trình duyệt có thể không hỏi lại.',
                        2: 'Chưa xác định được vị trí. Hãy bật dịch vụ vị trí/GPS trên thiết bị rồi thử lại.',
                        3: 'Lấy vị trí quá lâu. Hãy bật GPS, kiểm tra kết nối và bấm Lấy lại vị trí.',
                    };
                    const message = messages[error.code] || 'Không lấy được vị trí. Hãy kiểm tra quyền vị trí của trình duyệt.';
                    locationStatus.textContent = 'Chưa nhận được vị trí.';
                    reject(new Error(message));
                }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
            }).finally(() => {
                pendingLocation = null;
                retry.disabled = false;
            });
            return pendingLocation;
        };

        retry.addEventListener('click', () => requestLocation().catch(error => showNotice(error.message)));
        forms.forEach(form => form.addEventListener('submit', async event => {
            event.preventDefault();
            if (sending) return;
            sending = true;
            forms.forEach(item => item.querySelector('button').disabled = true);
            status.textContent = 'Đang kiểm tra vị trí…';
            try {
                const coords = await requestLocation();
                await refreshState(form);
                const data = new FormData(form);
                data.set('latitude', coords.latitude);
                data.set('longitude', coords.longitude);
                data.set('accuracy', coords.accuracy);
                status.textContent = 'Đang ghi nhận chấm công…';
                const response = await fetch(form.action, {
                    method: 'POST', body: data, credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) {
                    let payload = {};
                    try { payload = await response.json(); } catch (_) { /* Non-JSON hosting errors. */ }
                    const firstError = Object.values(payload.errors || {}).flat()[0];
                    const fallback = response.status === 419
                        ? 'Phiên đăng nhập đã hết hạn. Hãy tải lại trang và thử lại.'
                        : `Chưa ghi nhận được chấm công (lỗi ${response.status}). Vui lòng thử lại hoặc liên hệ admin.`;
                    throw new Error(firstError || payload.message || fallback);
                }
                const result = await response.json();
                setKind(form, result.next_kind);
                status.textContent = '';
                showNotice(result.message || 'Đã ghi nhận chấm công và cập nhật dữ liệu cá nhân.', true);
            } catch (error) {
                status.textContent = '';
                showNotice(error.message || 'Không kết nối được máy chủ. Hãy thử lại.');
            } finally {
                sending = false;
                forms.forEach(item => item.querySelector('button').disabled = false);
            }
        }));

        // Request permission as soon as the personal attendance page is opened.
        requestLocation().catch(error => showNotice(error.message));
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();
})();
