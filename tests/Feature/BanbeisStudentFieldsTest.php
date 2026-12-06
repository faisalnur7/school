<?php

namespace Tests\Feature;

use App\Models\DisabilityType;
use App\Models\Student;
use Database\Seeders\BanbeisLookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BanbeisStudentFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BanbeisLookupSeeder::class);
    }

    public function test_student_has_new_relations_and_defaults(): void
    {
        $student = Student::create(['full_name_en' => 'Mong Marma', 'student_cid' => 'STD-1', 'status' => 1])->fresh();

        $this->assertSame('Bangladeshi', $student->nationality);
        $this->assertFalse($student->is_ethnic_minority);

        $student->disabilityTypes()->attach(DisabilityType::where('name', 'Visual')->value('id'));
        $this->assertSame(1, $student->disabilityTypes()->count());
        $this->assertNull($student->ethnicGroup);
        $this->assertNull($student->monthlyIncomeRange);
    }
}
