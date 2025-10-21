/**
 * 관리자 패널 JavaScript
 */

// DOM Ready
document.addEventListener('DOMContentLoaded', function() {
    // Bootstrap 툴팁 초기화
    initTooltips();

    // 폼 유효성 검증
    initFormValidation();

    // 데이터 테이블 정렬
    initTableSort();

    // 확인 다이얼로그
    initConfirmDialogs();

    // 실시간 시계
    initClock();

    // 차트 초기화 (통계 페이지용)
    if (document.getElementById('statsChart')) {
        initStatsChart();
    }
});

/**
 * Bootstrap 툴팁 초기화
 */
function initTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * 폼 유효성 검증
 */
function initFormValidation() {
    // Bootstrap 유효성 검증
    const forms = document.querySelectorAll('.needs-validation');

    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // 비밀번호 확인
    const passwordConfirm = document.getElementById('password_confirm');
    if (passwordConfirm) {
        passwordConfirm.addEventListener('input', function() {
            const password = document.getElementById('password').value;
            if (this.value !== password) {
                this.setCustomValidity('비밀번호가 일치하지 않습니다.');
            } else {
                this.setCustomValidity('');
            }
        });
    }
}

/**
 * 테이블 정렬 기능
 */
function initTableSort() {
    const tables = document.querySelectorAll('table.sortable');

    tables.forEach(table => {
        const headers = table.querySelectorAll('th[data-sort]');

        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                const sortKey = header.dataset.sort;
                const sortOrder = header.dataset.order === 'asc' ? 'desc' : 'asc';

                sortTable(table, sortKey, sortOrder);

                // 정렬 순서 업데이트
                header.dataset.order = sortOrder;

                // 정렬 아이콘 업데이트
                headers.forEach(h => h.classList.remove('sorted-asc', 'sorted-desc'));
                header.classList.add('sorted-' + sortOrder);
            });
        });
    });
}

/**
 * 테이블 정렬 함수
 */
function sortTable(table, sortKey, sortOrder) {
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));

    rows.sort((a, b) => {
        const aValue = a.querySelector(`[data-${sortKey}]`)?.textContent || '';
        const bValue = b.querySelector(`[data-${sortKey}]`)?.textContent || '';

        if (sortOrder === 'asc') {
            return aValue.localeCompare(bValue, 'ko', {numeric: true});
        } else {
            return bValue.localeCompare(aValue, 'ko', {numeric: true});
        }
    });

    tbody.innerHTML = '';
    rows.forEach(row => tbody.appendChild(row));
}

/**
 * 확인 다이얼로그
 */
function initConfirmDialogs() {
    const deleteButtons = document.querySelectorAll('[data-confirm]');

    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const message = this.dataset.confirm || '정말로 삭제하시겠습니까?';

            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });
}

/**
 * 실시간 시계
 */
function initClock() {
    const clockElement = document.getElementById('clock');
    if (clockElement) {
        setInterval(() => {
            const now = new Date();
            const timeString = now.toLocaleTimeString('ko-KR', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            clockElement.textContent = timeString;
        }, 1000);
    }
}

/**
 * AJAX 요청 헬퍼
 */
function ajaxRequest(url, options = {}) {
    const defaultOptions = {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    };

    options = Object.assign({}, defaultOptions, options);

    // CSRF 토큰 추가
    if (options.method === 'POST' || options.method === 'PUT' || options.method === 'DELETE') {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        if (csrfToken) {
            options.headers['X-CSRF-Token'] = csrfToken;
        }
    }

    return fetch(url, options)
        .then(response => {
            if (!response.ok) {
                throw new Error('네트워크 응답이 올바르지 않습니다.');
            }
            return response.json();
        })
        .catch(error => {
            console.error('AJAX 요청 실패:', error);
            alert('요청 처리 중 오류가 발생했습니다.');
        });
}

/**
 * 참가자 즉시 크롤링
 */
function crawlParticipant(participantId) {
    if (!confirm('즉시 크롤링을 실행하시겠습니까?')) {
        return;
    }

    const button = event.target;
    const originalText = button.innerHTML;
    button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> 크롤링 중...';
    button.disabled = true;

    ajaxRequest('/admin/api/crawl.php?participant_id=' + participantId)
        .then(data => {
            if (data.success) {
                showAlert('success', '크롤링이 완료되었습니다.');
                setTimeout(() => location.reload(), 1500);
            } else {
                showAlert('danger', '크롤링 실패: ' + data.error);
            }
        })
        .finally(() => {
            button.innerHTML = originalText;
            button.disabled = false;
        });
}

/**
 * 알림 메시지 표시
 */
function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3`;
    alertDiv.style.zIndex = '9999';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    document.body.appendChild(alertDiv);

    // 3초 후 자동 제거
    setTimeout(() => {
        alertDiv.remove();
    }, 3000);
}

/**
 * 파일 업로드 미리보기
 */
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);

    if (input.files && input.files[0]) {
        const reader = new FileReader();

        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };

        reader.readAsDataURL(input.files[0]);
    }
}

/**
 * 데이터 내보내기
 */
function exportData(type) {
    const params = new URLSearchParams(window.location.search);
    params.append('export', type);

    window.location.href = window.location.pathname + '?' + params.toString();
}

/**
 * 통계 차트 초기화
 */
function initStatsChart() {
    // Chart.js를 사용한다고 가정
    const ctx = document.getElementById('statsChart').getContext('2d');

    // 샘플 데이터 (실제로는 서버에서 가져옴)
    const chartData = {
        labels: ['월', '화', '수', '목', '금', '토', '일'],
        datasets: [{
            label: '성공',
            data: [12, 19, 3, 5, 2, 3, 15],
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            borderColor: 'rgba(75, 192, 192, 1)',
            borderWidth: 1
        }, {
            label: '실패',
            data: [2, 3, 20, 5, 1, 4, 2],
            backgroundColor: 'rgba(255, 99, 132, 0.2)',
            borderColor: 'rgba(255, 99, 132, 1)',
            borderWidth: 1
        }]
    };

    // 차트 생성
    if (typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'bar',
            data: chartData,
            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
}

/**
 * 검색 필터 초기화
 */
function resetFilters() {
    const form = document.querySelector('form.filter-form');
    if (form) {
        form.reset();
        form.submit();
    }
}

/**
 * 대량 작업
 */
function bulkAction(action) {
    const checkboxes = document.querySelectorAll('input[name="selected[]"]:checked');

    if (checkboxes.length === 0) {
        alert('선택된 항목이 없습니다.');
        return;
    }

    if (!confirm(`선택한 ${checkboxes.length}개 항목에 대해 ${action} 작업을 수행하시겠습니까?`)) {
        return;
    }

    const ids = Array.from(checkboxes).map(cb => cb.value);

    ajaxRequest('/admin/api/bulk-action.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            action: action,
            ids: ids
        })
    }).then(data => {
        if (data.success) {
            showAlert('success', '작업이 완료되었습니다.');
            setTimeout(() => location.reload(), 1500);
        }
    });
}

/**
 * 전체 선택/해제
 */
function toggleSelectAll(checkbox) {
    const checkboxes = document.querySelectorAll('input[name="selected[]"]');
    checkboxes.forEach(cb => cb.checked = checkbox.checked);
}

/**
 * 날짜 범위 선택기
 */
function initDateRangePicker() {
    const dateInputs = document.querySelectorAll('input[type="date"]');

    dateInputs.forEach(input => {
        // 기본값 설정
        if (!input.value && input.dataset.default) {
            const days = parseInt(input.dataset.default);
            const date = new Date();
            date.setDate(date.getDate() + days);
            input.value = date.toISOString().split('T')[0];
        }
    });
}

// 페이지 로드 시 날짜 선택기 초기화
document.addEventListener('DOMContentLoaded', initDateRangePicker);

/**
 * 자동 저장
 */
function autoSave(formId) {
    const form = document.getElementById(formId);
    if (!form) return;

    let saveTimeout;
    const inputs = form.querySelectorAll('input, textarea, select');

    inputs.forEach(input => {
        input.addEventListener('input', () => {
            clearTimeout(saveTimeout);

            // 입력 후 2초 뒤에 자동 저장
            saveTimeout = setTimeout(() => {
                const formData = new FormData(form);

                ajaxRequest(form.action, {
                    method: 'POST',
                    body: formData
                }).then(data => {
                    if (data.success) {
                        showAlert('info', '자동 저장되었습니다.');
                    }
                });
            }, 2000);
        });
    });
}

// 글로벌 함수로 내보내기
window.crawlParticipant = crawlParticipant;
window.exportData = exportData;
window.resetFilters = resetFilters;
window.bulkAction = bulkAction;
window.toggleSelectAll = toggleSelectAll;
window.previewImage = previewImage;
window.autoSave = autoSave;