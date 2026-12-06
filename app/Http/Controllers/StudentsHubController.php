<?php

namespace App\Http\Controllers;

class StudentsHubController extends Controller
{
    public function index()
    {
        $cards = [
            ['icon' => 'fa-user-plus',          'title' => __('Add Student'),       'subtitle' => __('Enroll a student directly into the current session'), 'route' => 'students.admission', 'permission' => 'view_card_new_admission', 'from' => '#0891b2', 'to' => '#0e7490'],
            ['icon' => 'fa-list',               'title' => __('Student List'),      'subtitle' => __('View all students'),                    'route' => 'students.index', 'permission' => 'view_card_student_list', 'from' => '#4f46e5', 'to' => '#7c3aed'],
            ['icon' => 'fa-chalkboard-teacher', 'title' => __('Assign Teacher'),    'subtitle' => __('Assign teachers to sections'),          'route' => 'teacher-section-assignments.index', 'permission' => 'view_card_assign_teacher', 'from' => '#059669', 'to' => '#047857'],
            ['icon' => 'fa-id-card',            'title' => __('Generate ID Cards'), 'subtitle' => __('Print student ID cards'),               'route' => 'students.id-cards', 'permission' => 'view_card_generate_id_cards', 'from' => '#d97706', 'to' => '#b45309'],
            ['icon' => 'fa-arrow-up',           'title' => __('Promote Students'),  'subtitle' => __('Promote or retain students to next session'), 'route' => 'students.promote', 'permission' => 'view_card_promote_students', 'from' => '#059669', 'to' => '#047857'],
            ['icon' => 'fa-edit',               'title' => __('Mid-Year Correction'),'subtitle' => __('Update class/section within same session'), 'route' => 'students.correction', 'permission' => 'view_card_mid_year_correction', 'from' => '#d97706', 'to' => '#b45309'],
            ['icon' => 'fa-history',            'title' => __('Academic History'),   'subtitle' => __('View full session history per student'),    'route' => 'students.history', 'permission' => 'view_card_academic_history', 'from' => '#7c3aed', 'to' => '#6d28d9'],
            ['icon' => 'fa-certificate',        'title' => __('Certificate Hub'),     'subtitle' => __('Transfer Certificate, Testimonial & templates'), 'route' => 'students.certificates', 'permission' => 'view_card_student_certificates', 'from' => '#0f766e', 'to' => '#0d9488'],
            ['icon' => 'fa-sign-out-alt',       'title' => __('Student Checkout'),  'subtitle' => __('Transfer, graduate, withdraw, expel, or mark dropout'),   'route' => 'students.checkout', 'permission' => 'view_card_student_checkout', 'from' => '#dc2626', 'to' => '#b91c1c'],
            ['icon' => 'fa-user-times',         'title' => __('Checked Out List'),  'subtitle' => __('View all checked out students'),            'route' => 'students.checked-out', 'permission' => 'view_card_student_checkout', 'from' => '#7f1d1d', 'to' => '#991b1b'],
            ['icon' => 'fa-users',              'title' => __('Student Strength'),  'subtitle' => __('Classwise students, admissions and dropouts'), 'route' => 'students.strength-report', 'permission' => 'view_student_strength_report', 'from' => '#0b6b3a', 'to' => '#095a31'],
            ['icon' => 'fa-table',              'title' => __('Annual Survey Reports'),   'subtitle' => __('The 11 student tables for the annual survey'), 'route' => 'annual-survey.reports.index', 'permission' => 'view_annual_survey_reports', 'from' => '#1d4ed8', 'to' => '#1e40af'],
            ['icon' => 'fa-calendar-check',     'title' => __('Annual Survey Settings'), 'subtitle' => __('Reference dates for each session'), 'route' => 'annual-survey.surveys.index', 'permission' => 'manage_annual_survey_settings', 'from' => '#475569', 'to' => '#334155'],
            ['icon' => 'fa-file-signature',     'title' => __('Public Exam Candidates'), 'subtitle' => __('JSC, JDC, SSC and Dakhil registration and results'), 'route' => 'annual-survey.public-exams.index', 'permission' => 'manage_public_exam_results', 'from' => '#7c2d12', 'to' => '#9a3412'],
            ['icon' => 'fa-birthday-cake',      'title' => __('Birthdays'),         'subtitle' => __('Find students by birthday'),            'route' => 'students.birthdays', 'permission' => 'view_card_student_birthdays', 'from' => '#db2777', 'to' => '#9d174d'],
        ];
        $cards = array_values(array_filter($cards, fn ($card) => auth()->user()?->hasPermission($card['permission'])));

        return view('pages.students.hub', compact('cards'));
    }
}
