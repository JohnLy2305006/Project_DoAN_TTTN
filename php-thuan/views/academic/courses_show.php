<?php
$title = $course['ten_khoa_hoc'];
$pageTitle = $course['ten_khoa_hoc'];
$breadcrumbs = [
    ['label' => 'Khóa học', 'url' => url('/dao-tao/khoa-hoc')],
    ['label' => $course['ma_khoa_hoc']],
];
$canManageCourse = Auth::can('courses.manage');
$canManageCurriculum = Auth::can('curriculums.manage');
$canDownloadMaterial = Auth::hasAnyRole(['admin', 'staff', 'teacher']) || $canManageCurriculum;
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="saas-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="badge bg-primary"><?= e($course['ma_khoa_hoc']) ?></span>
                <?php if ($canManageCourse): ?>
                    <a href="<?= e(url('/dao-tao/khoa-hoc/' . $course['id'] . '/edit')) ?>" class="btn btn-sm btn-light border" data-modal-link><i class="bi bi-pencil"></i> Sửa</a>
                <?php endif; ?>
            </div>
            <h5 class="fw-bold mb-2"><?= e($course['ten_khoa_hoc']) ?></h5>
            <p class="small text-muted mb-3"><?= e($course['mo_ta'] ?: 'Chưa có mô tả.') ?></p>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Loại khóa học</span><strong><?= e($course['ten_loai'] ?? '') ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Học phí</span><strong class="text-primary"><?= e(format_money($course['hoc_phi'])) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Thời lượng</span><strong><?= e((string) $course['thoi_luong_gio']) ?> giờ / <?= e((string) $course['so_buoi_hoc']) ?> buổi</strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Điểm đạt tối thiểu</span><strong><?= e((string) $course['diem_dat_toi_thieu']) ?> / 10</strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span>Sĩ số mặc định</span><strong><?= e((string) $course['si_so_toi_da_mac_dinh']) ?> học viên</strong></li>
            </ul>
        </div>

        <div class="saas-card p-4">
            <h6 class="fw-bold mb-3">Tỷ trọng điểm cấu hình (Tổng = 100%)</h6>
            <?php foreach ($gradeComponents as $tp): ?>
                <div class="d-flex justify-content-between small py-1 border-bottom">
                    <span><?= e($tp['ten_thanh_phan']) ?></span>
                    <strong><?= e((string) $tp['ty_trong']) ?>%</strong>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="saas-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="h6 fw-bold mb-0"><i class="bi bi-list-nested text-primary me-2"></i>Chương trình học &amp; Giáo trình</h5>
                <?php if ($canManageCurriculum): ?>
                    <a href="<?= e(url('/dao-tao/khoa-hoc/' . $course['id'] . '/day-giao-trinh')) ?>" class="btn btn-sm btn-primary" data-modal-link>
                        <i class="bi bi-cloud-arrow-up me-1"></i>Đẩy giáo trình
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($canManageCurriculum): ?>
                <form action="<?= e(url('/dao-tao/khoa-hoc/' . $course['id'] . '/chuong')) ?>" method="POST" class="row g-2 mb-4 p-3 bg-light rounded-3 border" data-loading>
                    <?= csrf_field() ?>
                    <div class="col-md-5">
                        <input type="text" name="ten_chuong" class="form-control form-control-sm" placeholder="Tên chương mới..." required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="thu_tu" value="<?= e((string) (count($chapters) + 1)) ?>" class="form-control form-control-sm" min="1" required>
                    </div>
                    <div class="col-md-3">
                        <select name="trang_thai_xuat_ban" class="form-select form-select-sm">
                            <option value="da_xuat_ban">Xuất bản</option>
                            <option value="nhap">Nháp</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-plus"></i> Chương</button>
                    </div>
                </form>
            <?php endif; ?>

            <?php if (empty($chapters)): ?>
                <?php partial('components/empty_state', ['title' => 'Chưa có chương trình học', 'description' => 'Thêm chương và bài học cho khóa học này.']); ?>
            <?php else: ?>
                <?php foreach ($chapters as $chapter): ?>
                    <div class="border rounded-3 mb-3 overflow-hidden">
                        <div class="bg-light px-3 py-2 d-flex justify-content-between align-items-center border-bottom">
                            <div>
                                <span class="fw-bold small"><?= e((string) $chapter['thu_tu']) ?>. <?= e($chapter['ten_chuong']) ?></span>
                                <span class="badge <?= $chapter['trang_thai_xuat_ban'] === 'da_xuat_ban' ? 'bg-success' : 'bg-secondary' ?> ms-2"><?= e($chapter['trang_thai_xuat_ban']) ?></span>
                            </div>
                            <?php if ($canManageCurriculum): ?>
                                <form action="<?= e(url('/dao-tao/chuong/' . $chapter['id'])) ?>" method="POST">
                                    <?= csrf_field() ?>
                                    <?= method_field('DELETE') ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0" data-confirm-form data-confirm-message="Xóa chương học này?"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <div class="p-3">
                            <?php foreach ($chapter['bai_hocs'] as $lesson): ?>
                                <div class="mb-3 pb-2 border-bottom">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="fw-semibold small">
                                                <?= e((string) $lesson['thu_tu']) ?>. <?= e($lesson['tieu_de']) ?>
                                                <?php if (! empty($lesson['bat_buoc'])): ?>
                                                    <span class="badge bg-info bg-opacity-10 text-info ms-1">Bắt buộc</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-muted small"><?= e((string) $lesson['thoi_luong_du_kien_phut']) ?> phút — <?= e($lesson['noi_dung'] ?? '') ?></div>
                                        </div>
                                        <?php if ($canManageCurriculum): ?>
                                            <form action="<?= e(url('/dao-tao/bai-hoc/' . $lesson['id'])) ?>" method="POST">
                                                <?= csrf_field() ?>
                                                <?= method_field('DELETE') ?>
                                                <button type="button" class="btn btn-sm btn-link text-danger p-0" data-confirm-form data-confirm-message="<?= e('Xóa bài học ' . $lesson['tieu_de'] . '?') ?>"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>

                                    <div class="mt-2 ps-3">
                                        <?php foreach ($lesson['tai_lieus'] as $mat): ?>
                                            <div class="d-flex align-items-center justify-content-between small py-1 gap-2">
                                                <div class="d-flex align-items-center gap-2 min-w-0">
                                                    <a href="<?= e(url('/dao-tao/tai-lieu/' . $mat['id'] . '/xem')) ?>" class="text-decoration-none fw-medium text-truncate">
                                                        <i class="bi bi-shield-lock text-primary me-1"></i>
                                                        <?= e($mat['ten_tai_lieu']) ?>
                                                    </a>
                                                    <span class="badge bg-light text-muted border"><?= e($mat['loai_nguon'] === 'lien_ket' ? 'Link' : strtoupper((string) ($mat['loai_file'] ?? 'FILE'))) ?></span>
                                                </div>
                                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                    <a href="<?= e(url('/dao-tao/tai-lieu/' . $mat['id'] . '/xem')) ?>" class="btn btn-sm btn-outline-primary py-0 px-2" title="Xem giáo trình bảo mật">
                                                        <i class="bi bi-eye me-1"></i>Xem
                                                    </a>
                                                    <?php if ($canDownloadMaterial && $mat['loai_nguon'] === 'tep_tin'): ?>
                                                        <a href="<?= e(url('/dao-tao/tai-lieu/' . $mat['id'] . '/tai-xuong')) ?>" class="btn btn-sm btn-light border py-0 px-2" title="Tải về (chỉ dành cho giảng viên/quản lý)">
                                                            <i class="bi bi-download"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if ($canManageCurriculum): ?>
                                                        <form action="<?= e(url('/dao-tao/tai-lieu/' . $mat['id'])) ?>" method="POST" class="d-inline">
                                                            <?= csrf_field() ?>
                                                            <?= method_field('DELETE') ?>
                                                            <button type="button" class="btn btn-sm btn-link text-danger p-0" data-confirm-form data-confirm-message="Xóa tài liệu?"><i class="bi bi-trash"></i></button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>

                                        <?php if ($canManageCurriculum): ?>
                                            <form action="<?= e(url('/dao-tao/bai-hoc/' . $lesson['id'] . '/tai-lieu')) ?>" method="POST" enctype="multipart/form-data" class="row g-1 mt-1">
                                                <?= csrf_field() ?>
                                                <div class="col-md-4"><input type="text" name="ten_tai_lieu" class="form-control form-control-sm" placeholder="Tên tài liệu..." required></div>
                                                <div class="col-md-2">
                                                    <select name="loai_nguon" class="form-select form-select-sm">
                                                        <option value="tep_tin">Tệp</option>
                                                        <option value="lien_ket">Link</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <input type="file" name="tep_tin" class="form-control form-control-sm">
                                                    <input type="url" name="url_ngoai" class="form-control form-control-sm mt-1" placeholder="Hoặc URL nếu chọn Link">
                                                </div>
                                                <div class="col-md-2"><button type="submit" class="btn btn-sm btn-outline-primary w-100">Đính kèm</button></div>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <?php if ($canManageCurriculum): ?>
                                <form action="<?= e(url('/dao-tao/chuong/' . $chapter['id'] . '/bai-hoc')) ?>" method="POST" class="row g-2 mt-2">
                                    <?= csrf_field() ?>
                                    <div class="col-md-4"><input type="text" name="tieu_de" class="form-control form-control-sm" placeholder="Tiêu đề bài học mới..." required></div>
                                    <div class="col-md-3"><input type="text" name="noi_dung" class="form-control form-control-sm" placeholder="Mô tả nội dung..."></div>
                                    <div class="col-md-1"><input type="number" name="thu_tu" value="<?= e((string) (count($chapter['bai_hocs']) + 1)) ?>" class="form-control form-control-sm" min="1" required></div>
                                    <div class="col-md-2"><input type="number" name="thoi_luong_du_kien_phut" value="60" class="form-control form-control-sm" min="5" required></div>
                                    <input type="hidden" name="bat_buoc" value="1">
                                    <input type="hidden" name="trang_thai_xuat_ban" value="da_xuat_ban">
                                    <div class="col-md-2"><button type="submit" class="btn btn-sm btn-dark w-100">+ Bài học</button></div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
