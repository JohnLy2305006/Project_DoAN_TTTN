<?php
$title = 'Làm bài: ' . $exam['tieu_de'];
$pageTitle = $exam['tieu_de'];
$breadcrumbs = [
    ['label' => 'Đề kiểm tra', 'url' => url('/dao-tao/de-kiem-tra')],
    ['label' => 'Làm bài kiểm tra'],
];
$submissionResult = flash('exam_submission_result');
$reviewDetails = is_array($submissionResult['details'] ?? null) ? $submissionResult['details'] : [];
?>
<div class="saas-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="small">
        <span class="badge bg-primary me-2"><?= e($exam['ma_de']) ?></span>
        <strong><?= e((string) count($questions)) ?> câu hỏi</strong> · Tổng điểm: <strong><?= e((string) $exam['diem_toi_da']) ?></strong>
        <?php if (! empty($exam['ten_khoa_hoc'])): ?>
            · <?= e($exam['ten_khoa_hoc']) ?>
        <?php endif; ?>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-warning bg-opacity-25 text-dark fs-6 px-3 py-2" id="examTimerBadge">
            <i class="bi bi-stopwatch me-1"></i><span id="examCountdown"><?= e((string) $exam['thoi_gian_lam_phut']) ?>:00</span>
        </span>
        <a href="<?= e(url('/dao-tao/de-kiem-tra')) ?>" class="btn btn-sm btn-light border">Danh sách đề</a>
    </div>
</div>

<?php if ($submissionResult): ?>
    <div class="alert alert-success border-0 shadow-sm mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="fw-bold"><i class="bi bi-award-fill me-1"></i>Kết quả bài làm vừa nộp</div>
            <div class="small mt-1 d-flex flex-wrap gap-3 align-items-center">
                <span>Số câu đúng: <strong><?= e((string) $submissionResult['so_cau_dung']) ?> / <?= e((string) $submissionResult['tong_so_cau']) ?></strong></span>
                <span>Tổng điểm: <strong class="fs-6"><?= e((string) $submissionResult['tong_diem']) ?> / <?= e((string) $exam['diem_toi_da']) ?></strong></span>
                <?php if (! empty($submissionResult['elapsed_label'])): ?>
                    <span><i class="bi bi-stopwatch me-1"></i>Thời gian làm bài: <strong><?= e((string) $submissionResult['elapsed_label']) ?></strong></span>
                <?php endif; ?>
            </div>
        </div>
        <a href="<?= e(url('/dao-tao/de-kiem-tra/' . $exam['id'] . '/lam-bai')) ?>" class="btn btn-sm btn-success">
            <i class="bi bi-arrow-repeat me-1"></i>Làm lại bài mới
        </a>
    </div>
<?php elseif ($latestSubmission): ?>
    <?php
    $lastElapsedLabel = '';
    if (! empty($latestSubmission['bat_dau_luc']) && ! empty($latestSubmission['nop_luc'])) {
        $startSec = strtotime((string) $latestSubmission['bat_dau_luc']);
        $endSec = strtotime((string) $latestSubmission['nop_luc']);
        if ($startSec !== false && $endSec !== false && $endSec >= $startSec) {
            $diffSec = $endSec - $startSec;
            $m = intdiv($diffSec, 60);
            $s = $diffSec % 60;
            $lastElapsedLabel = $m . ' phút' . ($s > 0 ? ' ' . $s . ' giây' : '');
        }
    }
    ?>
    <div class="alert alert-light border shadow-sm mb-4 small d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <i class="bi bi-clock-history text-primary me-1"></i>Lần nộp gần nhất:
            <strong><?= e((string) $latestSubmission['so_cau_dung']) ?> / <?= e((string) $latestSubmission['tong_so_cau']) ?> câu đúng</strong> ·
            Tổng điểm: <strong><?= e((string) $latestSubmission['tong_diem']) ?> / <?= e((string) $exam['diem_toi_da']) ?></strong>
            <?php if ($lastElapsedLabel !== ''): ?>
                · Thời gian làm: <strong><?= e($lastElapsedLabel) ?></strong>
            <?php endif; ?>
        </div>
        <span class="text-muted">Đáp án đúng sẽ hiển thị ở bên dưới mỗi câu sau khi bạn nộp bài.</span>
    </div>
<?php endif; ?>

<form method="POST" action="<?= e(url('/dao-tao/de-kiem-tra/' . $exam['id'] . '/nop-bai')) ?>" id="examTakeForm" data-loading>
    <?= csrf_field() ?>
    <input type="hidden" name="started_at" value="<?= e((string) time()) ?>">
    <div class="d-flex flex-column gap-3">
        <?php foreach ($questions as $idx => $q): ?>
            <?php
            $qid = (string) $q['id'];
            $rev = $reviewDetails[$qid] ?? null;
            ?>
            <div class="saas-card p-4">
                <div class="fw-semibold mb-3">
                    <span class="badge bg-primary me-2">Câu <?= e((string) ($idx + 1)) ?></span>
                    <?= nl2br(e($q['noi_dung'])) ?>
                    <span class="small text-muted fw-normal">(<?= e((string) $q['diem']) ?> điểm)</span>
                </div>

                <?php if (! empty($q['phuong_an'])): ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($q['phuong_an'] as $optKey => $optVal): ?>
                            <?php
                            $inputId = 'q_' . $qid . '_' . $optKey;
                            $isChosen = $rev && ($rev['chosen'] ?? '') === (string) $optKey;
                            ?>
                            <label class="d-flex align-items-center gap-2 p-2 rounded border" for="<?= e($inputId) ?>" style="cursor: pointer;">
                                <input class="form-check-input mt-0" type="radio" name="answers[<?= e($qid) ?>]" id="<?= e($inputId) ?>" value="<?= e((string) $optKey) ?>" <?= $isChosen ? 'checked' : '' ?>>
                                <span class="small"><strong><?= e((string) $optKey) ?>.</strong> <?= e((string) $optVal) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($rev): ?>
                    <?php
                    $chosenAns = (string) ($rev['chosen'] ?? '');
                    $correctAns = (string) ($rev['correct'] ?? '');
                    $isRight = ! empty($rev['is_correct']);
                    ?>
                    <div class="small mt-3 pt-2 border-top d-flex flex-wrap align-items-center gap-2">
                        <?php if ($correctAns !== ''): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">
                                <i class="bi bi-check-circle-fill me-1"></i>Đáp án đúng: <strong><?= e($correctAns) ?></strong>
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border">Chưa có đáp án mẫu</span>
                        <?php endif; ?>
                        <?php if ($chosenAns !== ''): ?>
                            <span class="<?= $isRight ? 'text-success fw-semibold' : 'text-danger fw-semibold' ?>">
                                · Bạn chọn: <?= e($chosenAns) ?> (<?= $isRight ? 'Chính xác' : 'Chưa đúng' ?>)
                            </span>
                        <?php else: ?>
                            <span class="text-muted">· Bạn chưa chọn đáp án</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($rev && ! empty($q['giai_thich'])): ?>
                    <div class="small text-muted mt-2">
                        <i class="bi bi-lightbulb text-warning me-1"></i><strong>Giải thích:</strong> <?= e($q['giai_thich']) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary px-4" data-loading-text="Đang chấm điểm...">
            <i class="bi bi-send-check me-1"></i>Nộp bài kiểm tra
        </button>
    </div>
</form>

<?php
ob_start();
?>
<script>
(() => {
    let remaining = <?= (int) $exam['thoi_gian_lam_phut'] ?> * 60;
    const display = document.getElementById('examCountdown');
    const form = document.getElementById('examTakeForm');
    if (!display || !form) return;

    const timer = setInterval(() => {
        remaining--;
        if (remaining <= 0) {
            clearInterval(timer);
            display.textContent = '00:00';
            form.submit();
            return;
        }
        const mins = String(Math.floor(remaining / 60)).padStart(2, '0');
        const secs = String(remaining % 60).padStart(2, '0');
        display.textContent = `${mins}:${secs}`;
    }, 1000);
})();
</script>
<?php $scripts = ob_get_clean(); ?>

