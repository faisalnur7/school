<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class RowActionsMenuTest extends TestCase
{
    public function test_menu_renders_a_labelled_toggle_and_hidden_menu(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-row-actions label="Actions for Rahim">
                <x-row-actions.item href="/students/1" icon="fa-eye">View</x-row-actions.item>
                <x-row-actions.item href="/students/1/edit" icon="fa-pen">Edit</x-row-actions.item>
            </x-row-actions>
            BLADE);

        $this->assertStringContainsString('data-row-actions', $html);
        $this->assertStringContainsString('aria-label="Actions for Rahim"', $html);
        $this->assertStringContainsString('aria-haspopup="menu"', $html);
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringContainsString('fa-ellipsis-v', $html);
        $this->assertMatchesRegularExpression('/class="row-actions__menu" role="menu" hidden/', $html);
        $this->assertStringContainsString('<a href="/students/1" role="menuitem" class="row-actions__item">', $html);
        $this->assertStringContainsString('<span>Edit</span>', $html);
    }

    public function test_form_item_spoofs_the_method_and_carries_the_confirm_copy(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-row-actions>
                <x-row-actions.item action="/students/1" method="DELETE" icon="fa-trash" danger
                    confirm="Delete student?" confirm-text="Gone for good." confirm-action="Delete student" confirm-cancel="Keep student">Delete</x-row-actions.item>
            </x-row-actions>
            BLADE);

        $this->assertStringContainsString('<form method="POST" action="/students/1" class="row-actions__form row-actions__form--danger"', $html);
        $this->assertStringContainsString('name="_method" value="DELETE"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('data-confirm="Delete student?"', $html);
        $this->assertStringContainsString('data-confirm-text="Gone for good."', $html);
        $this->assertStringContainsString('data-confirm-action="Delete student"', $html);
        $this->assertStringContainsString('data-confirm-cancel="Keep student"', $html);
        $this->assertStringContainsString('type="submit" role="menuitem" class="row-actions__item row-actions__item--danger"', $html);
    }

    public function test_menu_with_no_permitted_items_renders_nothing(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-row-actions>
                @if(false)
                    <x-row-actions.item href="/x">Edit</x-row-actions.item>
                @endif
            </x-row-actions>
            BLADE);

        $this->assertSame('', trim($html));
    }

    public function test_master_layout_loads_the_menu_assets(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/master.blade.php'));

        $this->assertStringContainsString('<x-row-actions-assets />', $layout);
    }
}
