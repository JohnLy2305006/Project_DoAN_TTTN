<?php
$title = $exam['tieu_de'];
$pageTitle = $exam['tieu_de'];
$breadcrumbs = [
    ['label' => 'Đề kiểm tra', 'url' => url('/dao-tao/de-kiem-tra')],
    ['label' => $exam['ma_de']],
];
$statusLabels = [
    'nhap' => 'Nháp',
    'da_xuat_ban' => 'Đang mở',
    'da_dong' => 'Đã đóng',
];
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="saas-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="badge bg-primary"><?= e($exam['ma_de']) ?></span>
                <a href="<?= e(url('/dao-tao/de-kiem-tra/' . $exam['id'] . '/edit')) ?>" class="btn btn-sm btn-light border" data-modal-link>
                    <i class="bi bi-pencil"></i> Sửa
                </a>
            </div>
            <h5 class="fw-bold mb-2"><?= e($exam['tieu_de']) ?></h5>
            <p class="small text-muted mb-3"><?= e($exam['mo_ta'] ?: 'Không có mô tả.') ?></p>
            <ul class="list-group list-group-flush small mb-3">
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Khóa học</span><strong><?= e($exam['ten_khoa_hoc'] ?? 'Áp dụng chung') ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Lớp học</span><strong><?= e($exam['ten_lop'] ?? 'Tất cả lớp') ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Số câu hỏi</span><strong><?= e((string) count($questions)) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Tổng điểm</span><strong class="text-primary"><?= e((string) $exam['diem_toi_da']) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Thời gian</span><strong><?= e((string) $exam['thoi_gian_lam_phut']) ?> phút</strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Nguồn file</span><strong><?= e($exam['nguon_file_ten'] ?: 'Tạo thủ công') ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Trạng thái</span><span class="badge bg-info bg-opacity-10 text-info"><?= e($statusLabels[$exam['trang_thai']] ?? $exam['trang_thai']) ?></span></li>
            </ul>
            <a href="<?= e(url('/dao-tao/de-kiem-tra/' . $exam['id'] . '/lam-bai')) ?>" class="btn btn-primary w-100 btn-sm">
                <i class="bi bi-play-circle me-1"></i>Làm thử / Xem giao diện thi
            </a>
        </div>

        <div class="saas-card p-4">
            <h6 class="fw-bold mb-3">Lịch sử học viên làm bài (<?= e((string) count($submissions)) ?>)</h6>
            <?php if (empty($submissions)): ?>
                <div class="text-muted small">Chưa có học viên nào nộp bài.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead><tr><th>Học viên</th><th>Đúng</th><th>Điểm</th></tr></thead>
                        <tbody>
                            <?php foreach ($submissions as $sub): ?>
                                <tr>
                                    <td class="small">
                                        <div class="fw-semibold"><?= e($sub['ho_ten']) ?></div>
                                        <div class="text-muted"><?= e($sub['ma_hoc_vien']) ?></div>
                                    </td>
                                    <td class="small"><?= e((string) $sub['so_cau_dung']) ?>/<?= e((string) $sub['tong_so_cau']) ?></td>
                                    <td class="fw-bold text-primary small"><?= e((string) $sub['tong_diem']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="saas-card p-4 mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary me-1"></i>Thêm câu hỏi thủ công</h6>
            <form method="POST" action="<?= e(url('/dao-tao/de-kiem-tra/' . $exam['id'] . '/cau-hoi')) ?>" class="row g-2" data-loading>
                <?= csrf_field() ?>
                <div class="col-12">
                    <textarea name="noi_dung" rows="2" class="form-control form-control-sm" placeholder="Nội dung câu hỏi..." required></textarea>
                </div>
                <div class="col-md-6"><input type="text" name="opt_a" class="form-control form-control-sm" placeholder="Phương án A" required></div>
                <div class="col-md-6"><input type="text" name="opt_b" class="form-control form-control-sm" placeholder="Phương án B" required></div>
                <div class="col-md-6"><input type="text" name="opt_c" class="form-control form-control-sm" placeholder="Phương án C"></div>
                <div class="col-md-6"><input type="text" name="opt_d" class="form-control form-control-sm" placeholder="Phương án D"></div>
                <div class="col-md-3">
                    <select name="dap_an_dung" class="form-select form-select-sm">
                        <option value="A">Đáp án: A</option>
                        <option value="B">Đáp án: B</option>
                        <option value="C">Đáp án: C</option>
                        <option value="D">Đáp án: D</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" name="diem" value="1" min="0.25" step="0.25" class="form-control form-control-sm" title="Điểm">
                </div>
                <div class="col-md-5">
                    <input type="text" name="giai_thich" class="form-control form-control-sm" placeholder="Giải thích đáp án (tùy chọn)">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-dark w-100">+ Thêm câu</button>
                </div>
            </form>
        </div>

        <div class="saas-card p-4">
            <h6 class="fw-bold mb-3">Danh sách câu hỏi (<?= e((string) count($questions)) ?>)</h6>
            <?php if (empty($questions)): ?>
                <?php partial('components/empty_state', ['title' => 'Đề kiểm tra chưa có câu hỏi']); ?>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($questions as $idx => $q): ?>
                        <div class="border rounded-3 p-3 bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="fw-semibold small">
                                    <span class="badge bg-primary me-1">Câu <?= e((string) ($idx + 1)) ?></span>
                                    <?= nl2br(e($q['noi_dung'])) ?>
                                    <span class="text-muted fw-normal ms-1">(<?= e((string) $q['diem']) ?> điểm)</span>
                                </div>
                                <form action="<?= e(url('/dao-tao/de-kiem-tra/' . $exam['id'] . '/cau-hoi/' . $q['id'])) ?>" method="POST">
                                    <?= csrf_field() ?>
                                    <?= method_field('DELETE') ?>
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0" data-confirm-form data-confirm-message="Xóa câu hỏi này?"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                            <?php if (! empty($q['phuong_an'])): ?>
                                <div class="row g-2 small">
                                    <?php foreach ($q['phuong_an'] as $optKey => $optVal): ?>
                                        <?php $isRight = strtoupper((string) $q['dap_an_dung']) === strtoupper((string) $optKey); ?>
                                        <div class="col-md-6">
                                            <div class="px-2 py-1 rounded border <?= $isRight ? 'bg-success bg-opacity-10 border-success text-success fw-semibold' : 'bg-white' ?>">
                                                <strong><?= e((string) $optKey) ?>.</strong> <?= e((string) $optVal) ?>
                                                <?php if ($isRight): ?>
                                                    <i class="bi bi-check-circle-fill ms-1"></i>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (! empty($q['giai_thich'])): ?>
                                <div class="small text-muted mt-2"><i class="bi bi-lightbulb text-warning me-1"></i><?= e($q['giai_thich']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

