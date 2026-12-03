document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('edutechSidebar');
    const backdrop = document.getElementById('edutechSidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');

    if (toggleBtn && sidebar && backdrop) {
        const closeSidebar = () => {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        };
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });
        backdrop.addEventListener('click', closeSidebar);
    }

    if (window.bootstrap) {
        document.querySelectorAll('.toast.auto-show').forEach((el) => {
            const toast = new window.bootstrap.Toast(el, { delay: 4500 });
            toast.show();
        });

        const confirmModalEl = document.getElementById('edutechConfirmModal');
        if (confirmModalEl) {
            const confirmModal = new window.bootstrap.Modal(confirmModalEl);
            const confirmMessageEl = document.getElementById('edutechConfirmMessage');
            const confirmSubmitBtn = document.getElementById('edutechConfirmSubmit');
            let targetForm = null;

            document.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-confirm-form]');
                if (!btn) return;
                e.preventDefault();
                targetForm = btn.closest('form');
                const message = btn.getAttribute('data-confirm-message') || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
                if (confirmMessageEl) {
                    confirmMessageEl.textContent = message;
                }
                confirmModal.show();
            });

            if (confirmSubmitBtn) {
                confirmSubmitBtn.addEventListener('click', () => {
                    if (targetForm) {
                        confirmSubmitBtn.disabled = true;
                        confirmSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Đang xử lý...';
                        targetForm.submit();
                    }
                });
            }
        }
        const formModalEl = document.getElementById('edutechFormModal');
        const formModalTitle = document.getElementById('edutechFormModalTitle');
        const formModalBody = document.getElementById('edutechFormModalBody');

        if (formModalEl && formModalTitle && formModalBody) {
            const formModal = new window.bootstrap.Modal(formModalEl);
            let activeFetchController = null;

            const executeScripts = (container) => {
                container.querySelectorAll('script').forEach((oldScript) => {
                    const newScript = document.createElement('script');
                    Array.from(oldScript.attributes).forEach((attr) => {
                        newScript.setAttribute(attr.name, attr.value);
                    });
                    newScript.textContent = oldScript.textContent;
                    oldScript.replaceWith(newScript);
                });
            };

            const renderModalHtml = (htmlText) => {
                const wrapper = document.createElement('div');
                wrapper.innerHTML = htmlText;
                const fragment = wrapper.querySelector('[data-modal-fragment]');
                if (fragment) {
                    const title = fragment.getAttribute('data-modal-title');
                    if (title) {
                        formModalTitle.textContent = title;
                    }
                    formModalBody.innerHTML = fragment.innerHTML;
                } else {
                    formModalBody.innerHTML = htmlText;
                }
                executeScripts(formModalBody);
                const firstField = formModalBody.querySelector('input:not([type="hidden"]):not([readonly]), select, textarea');
                if (firstField) {
                    firstField.focus();
                }
            };

            const showModalLoading = () => {
                formModalTitle.textContent = 'Đang tải...';
                formModalBody.innerHTML = '<div class="text-center py-4 text-muted small"><div class="spinner-border spinner-border-sm me-2" role="status"></div>Đang tải biểu mẫu...</div>';
            };

            const showModalFetchError = (message) => {
                formModalTitle.textContent = 'Không thể tải biểu mẫu';
                formModalBody.innerHTML = `<div class="alert alert-danger mb-3 small">${message}</div><div class="text-end"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Đóng</button></div>`;
            };

            document.addEventListener('click', async (e) => {
                const link = e.target.closest('a[data-modal-link]');
                if (!link) return;
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;

                e.preventDefault();
                if (activeFetchController) {
                    activeFetchController.abort();
                }
                activeFetchController = new AbortController();

                showModalLoading();
                formModal.show();

                try {
                    const targetUrl = new URL(link.href, window.location.origin);
                    targetUrl.searchParams.set('modal', '1');
                    const res = await fetch(targetUrl.toString(), {
                        headers: { 'X-Modal-Request': '1' },
                        signal: activeFetchController.signal,
                    });
                    const contentType = res.headers.get('content-type') || '';
                    if (contentType.includes('application/json')) {
                        const data = await res.json();
                        if (data && data.redirect) {
                            window.location.assign(data.redirect);
                            return;
                        }
                    }
                    const html = await res.text();
                    renderModalHtml(html);
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    showModalFetchError('Đã xảy ra lỗi kết nối khi tải biểu mẫu. Vui lòng thử lại.');
                }
            });

            formModalBody.addEventListener('submit', async (e) => {
                const form = e.target.closest('form');
                if (!form) return;

                e.preventDefault();
                const submitBtn = e.submitter || form.querySelector('button[type="submit"]');
                const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.disabled = true;
                    const text = submitBtn.getAttribute('data-loading-text') || 'Đang xử lý...';
                    submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>${text}`;
                }

                try {
                    const formData = new FormData(form);
                    if (e.submitter && e.submitter.name) {
                        formData.append(e.submitter.name, e.submitter.value);
                    }
                    const actionUrl = new URL(form.action, window.location.origin);
                    const res = await fetch(actionUrl.toString(), {
                        method: (form.method || 'POST').toUpperCase(),
                        body: formData,
                        headers: { 'X-Modal-Request': '1' },
                    });
                    const contentType = res.headers.get('content-type') || '';
                    if (contentType.includes('application/json')) {
                        const data = await res.json();
                        if (data && data.ok && data.redirect) {
                            window.location.assign(data.redirect);
                            return;
                        }
                    }
                    const html = await res.text();
                    renderModalHtml(html);
                } catch (err) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnHtml;
                    }
                    const existingAlert = formModalBody.querySelector('.edutech-modal-network-error');
                    if (existingAlert) existingAlert.remove();
                    const alertEl = document.createElement('div');
                    alertEl.className = 'alert alert-danger small mb-3 edutech-modal-network-error';
                    alertEl.textContent = 'Không thể gửi biểu mẫu. Vui lòng kiểm tra kết nối và thử lại.';
                    formModalBody.prepend(alertEl);
                }
            });
        }
    }

    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented || form.closest('#edutechFormModalBody')) return;
            const btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                const text = btn.getAttribute('data-loading-text') || 'Đang xử lý...';
                btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>${text}`;
            }
        });
    });

    // Lọc dữ liệu theo thời gian thực cho các bảng danh sách
    document.querySelectorAll('form[data-realtime-filter]').forEach((filterForm) => {
        const resultsSelector = filterForm.getAttribute('data-filter-target') || '[data-filter-results]';
        let debounceTimer = null;
        let activeFilterController = null;

        const buildFilterUrl = (pageUrl = null) => {
            if (pageUrl) {
                return new URL(pageUrl, window.location.origin);
            }
            const targetUrl = new URL(filterForm.action || window.location.pathname, window.location.origin);
            const formData = new FormData(filterForm);
            formData.forEach((value, key) => {
                const strVal = String(value).trim();
                if (strVal !== '') {
                    targetUrl.searchParams.set(key, strVal);
                }
            });
            return targetUrl;
        };

        const runRealtimeFilter = async (pageUrl = null) => {
            const resultsEl = document.querySelector(resultsSelector);
            if (!resultsEl) return;

            if (activeFilterController) {
                activeFilterController.abort();
            }
            activeFilterController = new AbortController();

            const targetUrl = buildFilterUrl(pageUrl);
            window.history.replaceState({}, '', targetUrl.toString());
            resultsEl.style.opacity = '0.55';
            resultsEl.style.transition = 'opacity 0.15s ease';

            try {
                const res = await fetch(targetUrl.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-Filter-Request': '1',
                    },
                    cache: 'no-store',
                    signal: activeFilterController.signal,
                });
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const freshResults = doc.querySelector(resultsSelector);
                if (freshResults) {
                    resultsEl.innerHTML = freshResults.innerHTML;
                }
            } catch (err) {
                if (err && err.name === 'AbortError') return;
            } finally {
                resultsEl.style.opacity = '1';
            }
        };

        filterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(debounceTimer);
            runRealtimeFilter();
        });

        filterForm.addEventListener('change', (e) => {
            if (e.target.matches('select, input[type="date"]')) {
                clearTimeout(debounceTimer);
                runRealtimeFilter();
            }
        });

        filterForm.addEventListener('input', (e) => {
            if (e.target.matches('input:not([type="hidden"])')) {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => runRealtimeFilter(), 180);
            }
        });

        document.addEventListener('click', (e) => {
            const pageLink = e.target.closest(`${resultsSelector} a.page-link`);
            if (!pageLink) return;
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
            const href = pageLink.getAttribute('href');
            if (!href || href === '#') return;
            e.preventDefault();
            runRealtimeFilter(pageLink.href);
        });
    });
});

