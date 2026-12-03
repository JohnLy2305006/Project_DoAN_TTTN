<?php
$title = 'Quản lý lịch học';
$pageTitle = 'Lịch học & Lịch giảng dạy';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => url('/dashboard')],
    ['label' => 'Lịch học'],
];
$canManage = Auth::can('schedules.manage');
$todayStr = date('Y-m-d');
?>
<div class="saas-card p-3 mb-4">
    <form method="GET" action="<?= e(url('/dao-tao/lich-hoc')) ?>" class="row g-2 align-items-end" data-realtime-filter>
        <input type="hidden" name="view" value="<?= e($viewMode) ?>">
        <input type="hidden" name="date" value="<?= e($refDate->format('Y-m-d')) ?>">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Lớp học</label>
            <select name="lop_hoc_id" class="form-select">
                <option value="">-- Tất cả lớp --</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= e((string) $c['id']) ?>" <?= (string) $classId === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['ten_lop']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Giảng viên</label>
            <select name="giang_vien_id" class="form-select">
                <option value="">-- Tất cả GV --</option>
                <?php foreach ($teachers as $gv): ?>
                    <option value="<?= e((string) $gv['id']) ?>" <?= (string) $teacherId === (string) $gv['id'] ? 'selected' : '' ?>><?= e($gv['ho_ten']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Phòng học</label>
            <select name="phong_hoc_id" class="form-select">
                <option value="">-- Tất cả phòng --</option>
                <?php foreach ($rooms as $r): ?>
                    <option value="<?= e((string) $r['id']) ?>" <?= (string) $roomId === (string) $r['id'] ? 'selected' : '' ?>><?= e($r['ten_phong']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex justify-content-md-end">
            <?php if ($canManage): ?>
                <a href="<?= e(url('/dao-tao/lich-hoc/create')) ?>" class="btn btn-primary w-100" data-modal-link><i class="bi bi-plus-lg me-1"></i>Xếp lịch</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-3 border-top gap-2">
        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= e(url('/dao-tao/lich-hoc') . query_with(['view' => 'month'])) ?>" class="btn <?= $viewMode === 'month' ? 'btn-primary' : 'btn-outline-secondary' ?>">Lịch Tháng</a>
            <a href="<?= e(url('/dao-tao/lich-hoc') . query_with(['view' => 'list'])) ?>" class="btn <?= $viewMode === 'list' ? 'btn-primary' : 'btn-outline-secondary' ?>">Danh sách</a>
        </div>

        <?php if ($viewMode !== 'list'): ?>
            <?php
            $prevDate = $refDate->modify('-1 month')->format('Y-m-d');
            $nextDate = $refDate->modify('+1 month')->format('Y-m-d');
            ?>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= e(url('/dao-tao/lich-hoc') . query_with(['date' => $prevDate])) ?>" class="btn btn-sm btn-light border"><i class="bi bi-chevron-left"></i></a>
                <span class="small fw-semibold">
                    Tháng <?= e($refDate->format('m/Y')) ?>
                </span>
                <a href="<?= e(url('/dao-tao/lich-hoc') . query_with(['date' => $nextDate])) ?>" class="btn btn-sm btn-light border"><i class="bi bi-chevron-right"></i></a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div data-filter-results>
<?php if ($viewMode === 'month'): ?>
    <div class="saas-card p-3">
        <div class="table-responsive">
            <table class="table table-bordered align-top mb-0" style="table-layout: fixed; min-width: 780px;">
                <thead class="table-light">
                    <tr>
                        <?php foreach (['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'] as $thu): ?>
                            <th class="text-center small"><?= e($thu) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $cursor = $rangeStart; ?>
                    <?php while ($cursor <= $rangeEnd): ?>
                        <tr>
                            <?php for ($i = 0; $i < 7; $i++): ?>
                                <?php
                                $dateKey = $cursor->format('Y-m-d');
                                $dayItems = $groupedByDate[$dateKey] ?? [];
                                $inMonth = $cursor->format('m') === $refDate->format('m');
                                $isToday = $dateKey === $todayStr;
                                ?>
                                <td style="height: 110px;" class="<?= $inMonth ? '' : 'bg-light text-muted' ?>">
                                    <div class="small fw-bold mb-1 <?= $isToday ? 'text-primary' : '' ?>"><?= e($cursor->format('d/m')) ?></div>
                                    <?php foreach ($dayItems as $item): ?>
                                        <div class="badge bg-primary bg-opacity-10 text-primary d-block text-start text-truncate mb-1" title="<?= e($item['ten_lop'] ?? '') ?>">
                                            <?= e(substr($item['gio_bat_dau'], 0, 5)) ?> <?= e($item['ma_lop'] ?? '') ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <?php $cursor = $cursor->modify('+1 day'); ?>
                            <?php endfor; ?>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="saas-card overflow-hidden">
        <?php if (empty($schedules)): ?>
            <?php partial('components/empty_state', ['title' => 'Chưa có lịch học']); ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-saas">
                    <thead>
                        <tr>
                            <th>Ngày học</th>
                            <th>Giờ học</th>
                            <th>Lớp học</th>
                            <th>Giảng viên</th>
                            <th>Phòng học</th>
                            <th>Trạng thái</th>
                            <?php if ($canManage): ?>
                                <th class="text-end">Thao tác</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedules as $lich): ?>
                            <tr>
                                <td class="small fw-semibold"><?= e(format_date($lich['ngay_hoc'])) ?></td>
                                <td class="small"><?= e(substr($lich['gio_bat_dau'], 0, 5)) ?>–<?= e(substr($lich['gio_ket_thuc'], 0, 5)) ?></td>
                                <td class="small fw-semibold"><?= e($lich['ten_lop'] ?? '') ?></td>
                                <td class="small"><?= e($lich['ten_giang_vien'] ?? '') ?></td>
                                <td class="small"><?= e($lich['ten_phong'] ?? '') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($lich['trang_thai']) ?></span></td>
                                <?php if ($canManage): ?>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= e(url('/dao-tao/lich-hoc/' . $lich['id'] . '/edit')) ?>" class="btn btn-sm btn-light border me-1" data-modal-link><i class="bi bi-pencil"></i></a>
                                        <form action="<?= e(url('/dao-tao/lich-hoc/' . $lich['id'])) ?>" method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <?= method_field('DELETE') ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-form data-confirm-message="Xóa lịch học này?"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>

