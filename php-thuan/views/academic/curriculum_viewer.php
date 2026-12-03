<?php
$title = 'Xem giáo trình bảo mật: ' . $material['ten_tai_lieu'];
$pageTitle = $material['ten_tai_lieu'];
$breadcrumbs = ! empty($material['khoa_hoc_id'])
    ? [
        ['label' => 'Khóa học', 'url' => url('/dao-tao/khoa-hoc')],
        ['label' => $material['ten_khoa_hoc'], 'url' => url('/dao-tao/khoa-hoc/' . $material['khoa_hoc_id'])],
        ['label' => 'Xem giáo trình bảo mật'],
    ]
    : [
        ['label' => 'Giáo trình', 'url' => url('/dao-tao/giao-trinh')],
        ['label' => 'Xem giáo trình bảo mật'],
    ];
$watermarkText = ($actor['name'] ?? 'Học viên') . ' · ' . ($actor['email'] ?? '') . ' · ' . date('d/m/Y H:i') . ' · ' . ($_SERVER['REMOTE_ADDR'] ?? '');
$restrictCapture = empty($isPrivilegedViewer);
?>
<style>
<?php if ($restrictCapture): ?>
@media print {
    html, body, body * {
        display: none !important;
        visibility: hidden !important;
    }
}
<?php endif; ?>

.protected-viewer-wrap {
    position: relative;
    <?php if ($restrictCapture): ?>
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
    -webkit-touch-callout: none;
    <?php endif; ?>
    overflow: hidden;
    background: #1E293B;
    border-radius: 0.75rem;
    min-height: 520px;
}

.protected-viewer-stage {
    position: relative;
    padding: 1.5rem;
    max-height: 76vh;
    overflow-y: auto;
    transition: filter 0.15s ease;
}

.protected-viewer-stage.is-obscured {
    filter: blur(28px) brightness(0.4);
    pointer-events: none;
}

.protected-viewer-canvas {
    display: block;
    margin: 0 auto 1rem;
    max-width: 100%;
    height: auto !important;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
    border-radius: 0.375rem;
    background: #ffffff;
    pointer-events: none;
}

.protected-doc-paper {
    max-width: 860px;
    margin: 0 auto;
    background: #ffffff;
    color: #0F172A;
    padding: 2rem 2.25rem;
    border-radius: 0.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    line-height: 1.7;
}

.protected-watermark-layer {
    position: absolute;
    inset: 0;
    pointer-events: none;
    z-index: 15;
    overflow: hidden;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 3.5rem 2rem;
    padding: 2rem;
    align-content: space-around;
}

.protected-watermark-item {
    transform: rotate(-24deg);
    font-size: 0.78rem;
    font-weight: 700;
    color: rgba(220, 38, 38, 0.16);
    text-align: center;
    white-space: nowrap;
    letter-spacing: 0.03em;
}

.protected-curtain {
    position: absolute;
    inset: 0;
    z-index: 30;
    background: rgba(15, 23, 42, 0.92);
    color: #F8FAFC;
    display: none;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 2rem;
}

.protected-curtain.show {
    display: flex;
}
</style>

<div class="saas-card p-3 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="d-flex align-items-center gap-2">
                <?php if ($restrictCapture): ?>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                        <i class="bi bi-shield-lock-fill me-1"></i>Giáo trình bảo mật — Không tải về / Không chụp màn hình
                    </span>
                <?php else: ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                        <i class="bi bi-unlock-fill me-1"></i>Nhân viên / Admin / Giảng viên — Cho phép chụp màn hình &amp; tải về
                    </span>
                <?php endif; ?>
                <?php if (! empty($ext)): ?>
                    <span class="badge bg-light text-dark border text-uppercase"><?= e($ext) ?></span>
                <?php endif; ?>
            </div>
            <div class="small text-muted mt-1">
                <?php if (! empty($material['ten_khoa_hoc'])): ?>
                    <?= e($material['ten_chuong']) ?> › <?= e($material['ten_bai_hoc']) ?>
                <?php else: ?>
                    Giáo trình dùng chung — Chỉ xem trực tiếp, không tải về
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <?php if ($ext === 'pdf'): ?>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-light border" id="pdfZoomOutBtn" title="Thu nhỏ"><i class="bi bi-zoom-out"></i></button>
                    <button type="button" class="btn btn-light border" id="pdfZoomResetBtn">100%</button>
                    <button type="button" class="btn btn-light border" id="pdfZoomInBtn" title="Phóng to"><i class="bi bi-zoom-in"></i></button>
                </div>
            <?php endif; ?>
            <?php if (! $restrictCapture && $material['loai_nguon'] === 'tep_tin'): ?>
                <a href="<?= e(url('/dao-tao/tai-lieu/' . $material['id'] . '/tai-xuong')) ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-download me-1"></i>Tải về
                </a>
            <?php endif; ?>
            <?php $backUrl = ! empty($material['khoa_hoc_id']) ? url('/dao-tao/khoa-hoc/' . $material['khoa_hoc_id']) : url('/dao-tao/giao-trinh'); ?>
            <a href="<?= e($backUrl) ?>" class="btn btn-sm btn-light border">
                <i class="bi bi-arrow-left me-1"></i>Quay lại
            </a>
        </div>
    </div>
</div>

<div class="protected-viewer-wrap shadow" id="protectedViewerWrap">
    <?php if ($restrictCapture): ?>
        <div class="protected-watermark-layer" aria-hidden="true">
            <?php for ($i = 0; $i < 15; $i++): ?>
                <div class="protected-watermark-item"><?= e($watermarkText) ?></div>
            <?php endfor; ?>
        </div>

        <div class="protected-curtain" id="protectedCurtain">
            <div style="max-width: 440px;">
                <div class="display-6 text-warning mb-2"><i class="bi bi-eye-slash-fill"></i></div>
                <h5 class="fw-bold mb-2">Nội dung đang được bảo vệ</h5>
                <p class="small text-secondary mb-3" id="protectedCurtainReason">
                    Cửa sổ đang mất tiêu điểm hoặc phát hiện thao tác chụp/in màn hình. Để tránh lộ giáo trình ra bên ngoài, nội dung đã được tạm che.
                </p>
                <button type="button" class="btn btn-primary btn-sm" id="protectedResumeBtn">
                    <i class="bi bi-unlock me-1"></i>Tiếp tục xem giáo trình
                </button>
            </div>
        </div>
    <?php endif; ?>

    <div class="protected-viewer-stage" id="protectedViewerStage">
        <?php if ($material['loai_nguon'] === 'lien_ket' && ! empty($material['url_ngoai'])): ?>
            <div class="protected-doc-paper text-center py-5">
                <i class="bi bi-link-45deg fs-1 text-primary"></i>
                <h5 class="fw-bold mt-2"><?= e($material['ten_tai_lieu']) ?></h5>
                <p class="text-muted small mb-3">Tài liệu này là liên kết tham khảo được chia sẻ bởi giảng viên.</p>
                <a href="<?= e($material['url_ngoai']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Mở liên kết tham khảo</a>
            </div>
        <?php elseif ($ext === 'pdf' && $streamUrl): ?>
            <div id="pdfCanvasContainer" class="text-center">
                <div class="text-white-50 small py-5">
                    <div class="spinner-border spinner-border-sm me-2"></div>Đang giải mã &amp; kết xuất trang giáo trình...
                </div>
            </div>
        <?php elseif (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true) && $streamUrl): ?>
            <div class="text-center">
                <canvas id="protectedImageCanvas" class="protected-viewer-canvas"></canvas>
            </div>
        <?php elseif ($ext === 'pptx' && ! empty($pptxSlides)): ?>
            <div class="d-flex flex-column gap-3" style="max-width: 860px; margin: 0 auto;">
                <?php foreach ($pptxSlides as $slide): ?>
                    <div class="protected-doc-paper">
                        <div class="badge bg-primary bg-opacity-10 text-primary mb-2">Slide <?= e((string) $slide['slide']) ?></div>
                        <?php if (empty($slide['lines'])): ?>
                            <div class="text-muted small">(Slide không có văn bản)</div>
                        <?php else: ?>
                            <?php foreach ($slide['lines'] as $idx => $line): ?>
                                <p class="<?= $idx === 0 ? 'fw-bold fs-6 mb-2' : 'mb-1 small' ?>"><?= e($line) ?></p>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif (! empty($extractedLines)): ?>
            <div class="protected-doc-paper">
                <h4 class="fw-bold border-bottom pb-2 mb-3"><?= e($material['ten_tai_lieu']) ?></h4>
                <?php foreach ($extractedLines as $line): ?>
                    <p class="mb-2"><?= e($line) ?></p>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="protected-doc-paper text-center py-5">
                <i class="bi bi-file-earmark-lock fs-1 text-warning"></i>
                <h5 class="fw-bold mt-2">Định dạng không hỗ trợ xem trực tiếp trên trình duyệt</h5>
                <p class="text-muted small mb-0">Để bảo vệ giáo trình khỏi việc tải về, hệ thống chỉ cho phép học viên xem trực tiếp các tệp <strong>PDF, DOCX, PPTX, TXT, PNG, JPG</strong>.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
ob_start();
?>
<?php if ($ext === 'pdf' && $streamUrl): ?>
<script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"></script>
<?php endif; ?>
<script>
(() => {
    <?php if ($restrictCapture): ?>
    const wrap = document.getElementById('protectedViewerWrap');
    const stage = document.getElementById('protectedViewerStage');
    const curtain = document.getElementById('protectedCurtain');
    const curtainReason = document.getElementById('protectedCurtainReason');
    const resumeBtn = document.getElementById('protectedResumeBtn');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const alertUrl = <?= json_encode(url('/dao-tao/tai-lieu/' . $material['id'] . '/canh-bao-bao-mat')) ?>;

    function reportAttempt(reason) {
        const fd = new FormData();
        fd.append('_token', csrfToken);
        fd.append('reason', reason);
        fetch(alertUrl, { method: 'POST', body: fd, keepalive: true }).catch(() => {});
    }

    function obscureContent(reasonText, logReason = null) {
        stage?.classList.add('is-obscured');
        if (curtainReason && reasonText) {
            curtainReason.textContent = reasonText;
        }
        curtain?.classList.add('show');
        if (logReason) {
            reportAttempt(logReason);
        }
    }

    resumeBtn?.addEventListener('click', () => {
        stage?.classList.remove('is-obscured');
        curtain?.classList.remove('show');
    });

    // Chặn chuột phải, copy, cắt, bôi đen và kéo thả (áp dụng với học viên)
    ['contextmenu', 'copy', 'cut', 'selectstart', 'dragstart'].forEach((evt) => {
        wrap?.addEventListener(evt, (e) => e.preventDefault());
    });

    // Chặn phím tắt in, lưu, sao chép, DevTools và chụp màn hình
    document.addEventListener('keydown', (e) => {
        const key = (e.key || '').toLowerCase();
        const ctrlOrMeta = e.ctrlKey || e.metaKey;

        if (key === 'printscreen' || e.keyCode === 44) {
            e.preventDefault();
            navigator.clipboard?.writeText('').catch(() => {});
            obscureContent('Phát hiện phím PrintScreen! Hệ thống không cho phép chụp màn hình giáo trình.', 'printscreen_key');
            return;
        }

        if (e.metaKey && e.shiftKey && ['s', '3', '4', '5'].includes(key)) {
            e.preventDefault();
            obscureContent('Phát hiện tổ hợp phím chụp màn hình! Nội dung giáo trình đã được che.', 'meta_shift_screenshot');
            return;
        }

        if (key === 'f12' || (ctrlOrMeta && e.shiftKey && ['i', 'j', 'c', 's'].includes(key))) {
            e.preventDefault();
            obscureContent('Không cho phép mở công cụ kiểm tra hoặc chụp màn hình trong trình xem bảo mật.', 'devtools_or_snip_shortcut');
            return;
        }

        if (ctrlOrMeta && ['p', 's', 'u', 'c', 'a'].includes(key)) {
            e.preventDefault();
            if (key === 'p' || key === 's') {
                obscureContent('Không cho phép in hoặc lưu giáo trình về thiết bị cá nhân.', 'print_or_save_shortcut');
            }
        }
    });

    document.addEventListener('keyup', (e) => {
        if ((e.key || '').toLowerCase() === 'printscreen' || e.keyCode === 44) {
            navigator.clipboard?.writeText('').catch(() => {});
            obscureContent('Phát hiện phím PrintScreen! Nội dung đã được làm mờ để chống chụp màn hình.', 'printscreen_keyup');
        }
    });

    window.addEventListener('blur', () => {
        obscureContent('Cửa sổ xem tài liệu vừa mất tiêu điểm (ví dụ chuyển sang công cụ chụp màn hình). Bấm Tiếp tục để xem lại.');
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            obscureContent('Tab trình duyệt đang ẩn. Bấm Tiếp tục để xem lại giáo trình.');
        }
    });
    <?php endif; ?>

    <?php if ($ext === 'pdf' && $streamUrl): ?>
    if (window.pdfjsLib) {
        window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
        const container = document.getElementById('pdfCanvasContainer');
        const streamUrl = <?= json_encode($streamUrl) ?>;
        let currentScale = 1.35;
        let pdfDoc = null;

        const renderPdfPages = async () => {
            if (!pdfDoc || !container) return;
            container.innerHTML = '';
            const zoomLabel = document.getElementById('pdfZoomResetBtn');
            if (zoomLabel) {
                zoomLabel.textContent = Math.round((currentScale / 1.35) * 100) + '%';
            }
            for (let pageNum = 1; pageNum <= pdfDoc.numPages; pageNum++) {
                const page = await pdfDoc.getPage(pageNum);
                const viewport = page.getViewport({ scale: currentScale });
                const canvas = document.createElement('canvas');
                canvas.className = 'protected-viewer-canvas';
                canvas.width = viewport.width;
                canvas.height = viewport.height;
                container.appendChild(canvas);
                await page.render({
                    canvasContext: canvas.getContext('2d'),
                    viewport,
                }).promise;
            }
        };

        window.pdfjsLib.getDocument({ url: streamUrl, withCredentials: true }).promise
            .then((doc) => {
                pdfDoc = doc;
                return renderPdfPages();
            })
            .catch(() => {
                if (container) {
                    container.innerHTML = '<div class="protected-doc-paper text-danger">Không thể tải nội dung PDF bảo mật. Vui lòng tải lại trang.</div>';
                }
            });

        document.getElementById('pdfZoomInBtn')?.addEventListener('click', () => {
            currentScale = Math.min(2.4, currentScale + 0.2);
            renderPdfPages();
        });
        document.getElementById('pdfZoomOutBtn')?.addEventListener('click', () => {
            currentScale = Math.max(0.8, currentScale - 0.2);
            renderPdfPages();
        });
        document.getElementById('pdfZoomResetBtn')?.addEventListener('click', () => {
            currentScale = 1.35;
            renderPdfPages();
        });
    }
    <?php elseif (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true) && $streamUrl): ?>
    (async () => {
        const canvas = document.getElementById('protectedImageCanvas');
        if (!canvas) return;
        try {
            const res = await fetch(<?= json_encode($streamUrl) ?>, { credentials: 'same-origin' });
            const blob = await res.blob();
            const objUrl = URL.createObjectURL(blob);
            const img = new Image();
            img.onload = () => {
                canvas.width = img.naturalWidth;
                canvas.height = img.naturalHeight;
                canvas.getContext('2d').drawImage(img, 0, 0);
                URL.revokeObjectURL(objUrl);
            };
            img.src = objUrl;
        } catch (e) {
            // ignore
        }
    })();
    <?php endif; ?>
})();
</script>
<?php $scripts = ob_get_clean(); ?>

