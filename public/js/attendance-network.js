(() => {
    const detect = document.getElementById('attendance-detect-network');
    if (!detect) return;
    const use = document.getElementById('attendance-use-network');
    const result = document.getElementById('attendance-network-result');
    const networks = document.getElementById('networks');
    const lan = document.getElementById('attendance-lan-range');
    let detected = '';
    const add = value => {
        const rows = networks.value.split(/[\s,;]+/).filter(Boolean);
        if (!rows.includes(value)) rows.push(value);
        networks.value = rows.join('\n');
        result.textContent = 'Đã thêm vào danh sách. Bấm Lưu cấu hình để áp dụng.';
    };
    detect.addEventListener('click', async () => {
        detect.disabled = true;
        use.disabled = true;
        detected = '';
        result.textContent = 'Đang kiểm tra IP kết nối với máy chủ…';
        try {
            const response = await fetch(detect.dataset.url, {
                cache: 'no-store', credentials: 'same-origin', headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('Không dò được mạng. Hãy kiểm tra phiên đăng nhập và thử lại.');
            const data = await response.json();
            if (!data.ip) throw new Error('Không xác định được IP nguồn. Admin cần kiểm tra cấu hình proxy trên host.');
            detected = data.ip;
            use.disabled = false;
            result.textContent = `IP: ${data.ip} · ${data.private ? 'Địa chỉ mạng nội bộ' : 'Địa chỉ Internet'} · ${data.allowed ? 'Đang được phép chấm công' : 'Chưa nằm trong danh sách được phép'}.`;
        } catch (error) {
            result.textContent = '';
            window.alert(error.message || 'Không kết nối được máy chủ.');
        } finally {
            detect.disabled = false;
        }
    });
    use.addEventListener('click', () => { if (detected) add(detected); });
    document.getElementById('attendance-add-lan').addEventListener('click', () => {
        const range = lan.value.trim();
        if (!/^[0-9a-fA-F:.]+\/\d{1,3}$/.test(range)) {
            window.alert('Nhập dải mạng CIDR, ví dụ 192.168.1.0/24. Máy chủ sẽ kiểm tra lại khi lưu.');
            return;
        }
        add(range);
        lan.value = '';
    });
})();
