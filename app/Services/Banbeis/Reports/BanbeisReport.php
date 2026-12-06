<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use Illuminate\Support\Collection;

/**
 * One BANBEIS table. build() returns plain data (no HTML), so the screen, print view and the
 * later cross-check and exports can all use it:
 *
 * number, title_en, title_bn, rows [{key, label_en, label_bn, missing, subtotal, level}],
 * column_groups [{key, label_en, label_bn, missing}], cells[row][group][boy|girl|total],
 * row_totals, column_totals, grand_total, class_totals[class id], members[row][group][gender] (ids),
 * reconciles_with_master, notice (English text or null), reference[row] (class totals, subset reports),
 * extra_tables (same shape), pass_rates (Report 11), show_row_totals, field_label_en/bn.
 */
interface BanbeisReport
{
    public function number(): int;

    public function titleEn(): string;

    public function titleBn(): string;

    public function build(AcademicSession $session, bool $showEmpty = false): array;

    /**
     * The students behind a set of ids from members, each as
     * [student_id, student_cid, name, class, section, roll, field].
     */
    public function drillDown(AcademicSession $session, array $ids): Collection;
}
