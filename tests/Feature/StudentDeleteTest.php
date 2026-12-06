<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeSet;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use App\Services\StudentMobileAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Student $student;
    private FeeSet $feeSet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $session = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_en' => 'Six', 'name_bn' => 'Six', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_en' => 'A', 'name_bn' => 'A']);
        $this->feeSet = FeeSet::create(['name' => 'Tuition', 'academic_session_id' => $session->id, 'school_class_id' => $class->id, 'frequency' => 'monthly']);

        $this->student = Student::create(['full_name_en' => 'Added By Mistake', 'student_cid' => 'STD-1', 'gender' => 1, 'religion' => 1, 'status' => 1]);
        StudentAcademicInformation::create([
            'student_id' => $this->student->id, 'academic_session_id' => $session->id, 'school_class_id' => $class->id,
            'section_id' => $section->id, 'roll' => '1', 'academic_status' => 'active', 'is_current' => true,
        ]);
    }

    private function fee(array $extra = []): Fee
    {
        return Fee::create(array_merge(['student_id' => $this->student->id, 'fee_set_id' => $this->feeSet->id, 'amount' => 500, 'paid_amount' => 0, 'due_date' => now(), 'status' => 'pending'], $extra));
    }

    private function deleteStudent()
    {
        return $this->actingAs($this->admin)->from(route('students.index'))->delete(route('students.delete', $this->student->id));
    }

    public function test_a_student_with_no_money_history_is_deleted_with_their_records(): void
    {
        $this->fee();
        $account = app(StudentMobileAccountService::class)->createOrReset($this->student);

        $this->deleteStudent()->assertRedirect(route('students.index'))->assertSessionHas('success');

        $this->assertNull(Student::find($this->student->id));
        $this->assertSame(0, StudentAcademicInformation::where('student_id', $this->student->id)->count());
        $this->assertSame(0, Fee::where('student_id', $this->student->id)->count());
        $this->assertNull(User::find($account->id), 'the student app login goes too');
        $this->assertNotNull(User::find($this->admin->id));
    }

    public function test_photo_and_document_scans_are_removed(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('student-documents/bc.pdf', 'scan');
        $photo = 'uploads/students/test-delete-' . uniqid() . '.jpg';
        @mkdir(public_path('uploads/students'), 0777, true);
        file_put_contents(public_path($photo), 'img');
        $this->student->update(['image' => $photo, 'birth_certificate_file' => 'student-documents/bc.pdf']);

        $this->deleteStudent()->assertSessionHas('success');

        $this->assertFileDoesNotExist(public_path($photo));
        Storage::disk('local')->assertMissing('student-documents/bc.pdf');
    }

    public function test_a_student_with_a_payment_is_kept(): void
    {
        Payment::create(['student_id' => $this->student->id, 'amount' => 500, 'receipt_no' => 'R-1', 'payment_date' => now()->toDateString(), 'payment_method' => 'Cash', 'collected_by' => $this->admin->id, 'status' => 'completed']);

        $this->deleteStudent()->assertRedirect(route('students.index'))->assertSessionHas('error');

        $this->assertNotNull(Student::find($this->student->id));
        $this->assertSame(1, Payment::where('student_id', $this->student->id)->count());
    }

    public function test_a_student_with_a_partly_paid_fee_is_kept(): void
    {
        $this->fee(['paid_amount' => 200, 'status' => 'partial']);

        $this->deleteStudent()->assertSessionHas('error');

        $this->assertNotNull(Student::find($this->student->id));
    }

    public function test_a_student_with_an_invoice_is_kept(): void
    {
        DB::table('invoices')->insert(['invoice_no' => 'INV-1', 'student_id' => $this->student->id, 'total_amount' => 500, 'due_date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);

        $this->deleteStudent()->assertSessionHas('error');

        $this->assertNotNull(Student::find($this->student->id));
    }

    public function test_user_without_permission_cannot_delete(): void
    {
        $this->actingAs(User::factory()->create())->delete(route('students.delete', $this->student->id))->assertForbidden();

        $this->assertNotNull(Student::find($this->student->id));
    }

    public function test_missing_student_returns_404(): void
    {
        $this->actingAs($this->admin)->delete(route('students.delete', 999999))->assertNotFound();
    }

    public function test_the_list_shows_why_a_delete_was_refused(): void
    {
        $this->fee(['paid_amount' => 200, 'status' => 'partial']);

        $this->actingAs($this->admin)->followingRedirects()->delete(route('students.delete', $this->student->id), [], ['referer' => route('students.index')])
            ->assertSee('has payment records', false);
    }
}
