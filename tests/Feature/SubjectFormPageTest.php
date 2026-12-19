<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SubjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectFormPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_edit_forms_use_the_compact_layout_and_keep_script_hooks(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $subject = app(SubjectService::class)->createSubject(['name' => 'Layout Subject', 'type' => 'mandatory']);

        foreach ([route('subjects.create'), route('subjects.edit', $subject)] as $url) {
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertSee('ds-crumb', false)
                ->assertSee('ds-card subject-edit-card', false)
                ->assertDontSee('subject-help-panel', false)
                ->assertSee('id="save_subject_btn"', false)
                ->assertSee('id="total_marks"', false)
                ->assertSee('id="calculated_pass_mark"', false)
                ->assertSee('id="papers_section"', false)
                ->assertSee('id="add_class_config_btn"', false);
        }
    }

    public function test_form_hints_are_display_only_and_do_not_remove_or_disable_fields(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $subject = app(SubjectService::class)->createSubject(['name' => 'Hint Subject', 'type' => 'mandatory']);

        // The impact note belongs to the edit page only.
        $this->actingAs($user)->get(route('subjects.create'))
            ->assertOk()
            ->assertDontSee('id="edit-impact-note"', false);

        $this->actingAs($user)->get(route('subjects.edit', $subject))
            ->assertOk()
            ->assertSee('id="edit-impact-note"', false)
            ->assertSee('id="pass_line"', false)
            ->assertSee('id="paper_split_note"', false)
            ->assertSee('id="marks_section"', false)
            ->assertSee('id="class_marks_section"', false)
            // Fields that must keep being submitted stay in the form.
            ->assertSee('name="type"', false)
            ->assertSee('name="combine_papers_for_result"', false)
            ->assertSee('name="exclusive_group_key"', false)
            ->assertDontSee('name="creative_marks" id="creative_marks" class="form-control marks-input" disabled', false);
    }

    public function test_choice_group_picker_lists_existing_groups_with_their_other_subjects(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $class = \App\Models\SchoolClass::create(['name_en' => 'Ten', 'name_bn' => 'দশম', 'status' => 1]);
        $service = app(SubjectService::class);
        $biology = $service->createSubject(['name' => 'Biology', 'type' => 'optional']);
        $math = $service->createSubject(['name' => 'Higher Math', 'type' => 'optional']);

        foreach ([$biology, $math] as $subject) {
            \App\Models\SubjectClassAssignment::create([
                'subject_id' => $subject->id,
                'school_class_id' => $class->id,
                'gender' => 'all',
                'religion' => 'all',
                'is_optional' => true,
                'is_compulsory' => false,
                'exclusive_group_key' => 'science_choice',
                'is_active' => true,
            ]);
        }

        // Editing Biology lists the group with only the other subject in it.
        $this->actingAs($user)->get(route('subjects.edit', $biology))
            ->assertOk()
            ->assertSee('id="choice_group_cards"', false)
            ->assertSee('data-key="science_choice"', false)
            ->assertSee('Higher Math', false)
            // The saved field is still the plain text input with the same name.
            ->assertSee('name="exclusive_group_key" id="exclusive_group_key"', false)
            ->assertDontSee('name="choice_group_picker"', false)
            ->assertDontSee('name="choice_card"', false);

        $this->actingAs($user)->get(route('subjects.create'))
            ->assertOk()
            ->assertSee('data-key="science_choice"', false);
    }
}
