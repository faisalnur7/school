<?php

namespace App\Http\Controllers;

use App\Support\LookupLists;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The Student Lists page: ethnic groups, shifts, versions and the other BANBEIS lists. */
class LookupListController extends Controller
{
    public function index(Request $request, string $list = LookupLists::DEFAULT)
    {
        $model = LookupLists::model($list);
        $items = $model::query()->ordered()->get();
        $editing = $request->filled('edit') ? $items->firstWhere('id', (int) $request->input('edit')) : null;
        $counts = collect(LookupLists::all())->map(fn ($meta) => $meta['model']::count());

        return view('pages.lookups.index', [
            'lists' => LookupLists::all(),
            'list' => $list,
            'title' => LookupLists::title($list),
            'items' => $items,
            'editing' => $editing,
            'counts' => $counts,
        ]);
    }

    public function store(Request $request, string $list)
    {
        $model = LookupLists::model($list);
        $data = $this->validated($request, (new $model)->getTable());

        $model::create($data + ['status' => 'active']);

        return redirect()->route('lookups.index', $list)->with('success', __('Item added.'));
    }

    public function update(Request $request, string $list, int $id)
    {
        $item = LookupLists::model($list)::findOrFail($id);
        $item->update($this->validated($request, $item->getTable(), $item->id));

        return redirect()->route('lookups.index', $list)->with('success', __('Item updated.'));
    }

    public function toggle(string $list, int $id)
    {
        $item = LookupLists::model($list)::findOrFail($id);
        $item->update(['status' => $item->isActive() ? 'inactive' : 'active']);

        return redirect()->route('lookups.index', $list)->with('success', $item->isActive() ? __('Item activated.') : __('Item deactivated.'));
    }

    private function validated(Request $request, string $table, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique($table, 'name')->ignore($ignoreId)],
            'bn_name' => ['required', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
