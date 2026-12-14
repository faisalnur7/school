@php
    $columnKeys = array_keys($permissionColumns);
@endphp

<div class="permission-card-grid">
    @foreach ($permissionSections as $section)
        @php
            $sectionPermissionIds = collect($section['rows'])
                ->flatMap(fn ($row) => collect($row['cells'])->filter()->pluck('id'))
                ->values()
                ->all();
            $mutablePermissionIds = collect($section['rows'])
                ->flatMap(fn ($row) => collect($row['cells'])->filter(fn ($permission) => $permission && $permission->name !== 'view_dashboard')->pluck('id'))
                ->values()
                ->all();
            $selectedCount = collect($sectionPermissionIds)
                ->filter(fn ($id) => in_array($id, $selectedPermissionIds))
                ->count();
            $mutableSelectedCount = collect($mutablePermissionIds)
                ->filter(fn ($id) => in_array($id, $selectedPermissionIds))
                ->count();
            $modalId = 'permissionModal_' . $section['slug'];
            $allChecked = !empty($mutablePermissionIds) && count($mutablePermissionIds) === $mutableSelectedCount;
        @endphp

        <button type="button"
            class="permission-card-tile"
            data-toggle="modal"
            data-target="#{{ $modalId }}">
            <span class="permission-card-tile__copy">
                <span class="permission-card-tile__title">{{ $section['name'] }}</span>
                <span class="permission-card-tile__subtitle">
                    {{ count($sectionPermissionIds) }} permissions · <span data-perm-tile-count="{{ $section['slug'] }}">{{ $selectedCount }}</span> selected
                </span>
            </span>
            <span class="permission-card-tile__icon" aria-hidden="true">
                <i class="fas fa-chevron-right"></i>
            </span>
        </button>

        <div class="modal fade permission-modal" id="{{ $modalId }}" tabindex="-1" role="dialog"
            data-perm-section="{{ $section['slug'] }}" aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
                <div class="modal-content permission-modal__content">
                    <div class="modal-header permission-modal__header">
                        <div>
                            <h5 class="modal-title mb-0" id="{{ $modalId }}Label">{{ $section['name'] }}</h5>
                            <small class="permission-modal__sub" aria-live="polite">
                                <span data-perm-count>{{ $selectedCount }}</span> {{ __('of') }} {{ count($sectionPermissionIds) }} {{ __('selected') }}
                            </small>
                        </div>
                        <div class="d-flex align-items-center ml-auto">
                            <label class="permission-modal__all">
                                <input type="checkbox" class="permission-modal-toggle permission-checkbox"
                                    {{ $allChecked ? 'checked' : '' }} {{ empty($mutablePermissionIds) ? 'checked disabled' : '' }}>
                                {{ __('Select all') }}
                            </label>
                            <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    </div>

                    <div class="modal-body permission-modal__body">
                        <table class="permission-matrix" data-no-stack>
                            <thead>
                                <tr>
                                    <th class="permission-matrix__module">{{ __('Module') }}</th>
                                    @foreach ($permissionColumns as $columnKey => $columnLabel)
                                        @php $columnHasAny = collect($section['rows'])->contains(fn ($row) => ! empty($row['cells'][$columnKey])); @endphp
                                        <th class="permission-matrix__action">
                                            <label>
                                                <span>{{ __($columnLabel) }}</span>
                                                <input type="checkbox" class="permission-checkbox" data-perm-col="{{ $columnKey }}"
                                                    aria-label="{{ __('All :column permissions', ['column' => $columnLabel]) }}" @disabled(! $columnHasAny)>
                                            </label>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($section['rows'] as $row)
                                    <tr>
                                        <td class="permission-row-label">
                                            <label>
                                                <input type="checkbox" class="permission-checkbox" data-perm-row>
                                                <span>{{ $row['label'] }}</span>
                                            </label>
                                        </td>
                                        @foreach ($permissionColumns as $columnKey => $columnLabel)
                                            @php
                                                $permission = $row['cells'][$columnKey] ?? null;
                                                $isRequiredPermission = $permission?->name === 'view_dashboard';
                                            @endphp
                                            <td class="permission-cell">
                                                @if ($permission)
                                                    <label @if($isRequiredPermission) title="{{ __('Every role has this') }}" @endif>
                                                        <input type="checkbox" class="perm-check permission-checkbox"
                                                            id="perm_{{ $permission->id }}" name="permissions[]" value="{{ $permission->id }}"
                                                            data-col="{{ $columnKey }}" aria-label="{{ $columnLabel }}: {{ $row['label'] }}"
                                                            data-fixed-permission="{{ $isRequiredPermission ? 'true' : 'false' }}"
                                                            {{ $isRequiredPermission ? 'checked disabled' : (in_array($permission->id, $selectedPermissionIds) ? 'checked' : '') }}>
                                                    </label>
                                                @else
                                                    <span class="permission-cell__none" aria-hidden="true">—</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="modal-footer permission-modal__footer">
                        <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Done') }}</button>
                        <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-check" aria-hidden="true"></i>{{ request()->routeIs('platform-admins.*') ? __('Save') : __('Save role') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<style>
    /* The pop-up's own styles, shared by the role form and Platform Admin. */
    .permission-modal .permission-modal__content { border: 1px solid var(--c-border); border-radius: var(--r-md); }
    .permission-modal .permission-modal__header { align-items: center; padding: var(--sp-3) var(--sp-4); }
    .permission-modal__sub { color: var(--c-text-muted); }
    .permission-modal__all { display: flex; align-items: center; gap: var(--sp-2); margin: 0 var(--sp-4) 0 0; font-size: var(--fs-sm); font-weight: var(--fw-semibold); cursor: pointer; }
    .permission-modal .permission-modal__header .close { margin: 0; padding: var(--sp-1) var(--sp-2); }
    .permission-modal .permission-modal__body { padding: 0; overflow: auto; }
    .permission-modal .permission-matrix { width: 100%; min-width: 620px; margin: 0; table-layout: fixed; border-collapse: separate; border-spacing: 0; }
    .permission-modal .permission-matrix th, .permission-modal .permission-matrix td { padding: 0; border: 0; border-bottom: 1px solid var(--c-border); vertical-align: middle; text-align: center; }
    .permission-modal .permission-matrix thead th { position: sticky; top: 0; z-index: 2; background: var(--c-surface-muted); color: var(--c-text-muted); font-size: 11px; font-weight: var(--fw-semibold); letter-spacing: .05em; text-transform: uppercase; }
    .permission-modal .permission-matrix__module, .permission-modal .permission-row-label { width: 32%; text-align: left; }
    .permission-modal .permission-matrix thead .permission-matrix__module { padding: 0 var(--sp-4); }
    .permission-modal .permission-matrix label { display: flex; align-items: center; justify-content: center; gap: var(--sp-2); width: 100%; min-height: 38px; margin: 0; cursor: pointer; }
    .permission-modal .permission-matrix thead label { flex-direction: column; gap: 4px; min-height: 52px; }
    .permission-modal .permission-row-label label { justify-content: flex-start; padding: 0 var(--sp-4); font-size: var(--fs-sm); font-weight: var(--fw-semibold); color: var(--c-text); }
    .permission-modal .permission-checkbox { width: 17px; height: 17px; margin: 0; accent-color: var(--c-primary); cursor: pointer; }
    .permission-modal .permission-checkbox:disabled { cursor: default; opacity: .5; }
    .permission-modal .permission-matrix tbody tr:hover td { background: var(--c-primary-soft); }
    .permission-cell__none { color: var(--c-text-muted); opacity: .5; }
    .permission-modal .permission-modal__footer { padding: var(--sp-2) var(--sp-4); gap: var(--sp-2); }
</style>

<script>
    (function () {
        document.querySelectorAll('[data-perm-section]').forEach(function (modal) {
            const boxes = Array.from(modal.querySelectorAll('.perm-check'));
            const changeable = (list) => list.filter((box) => box.dataset.fixedPermission !== 'true');
            // Each "tick them all" box and the permissions it covers.
            const groups = [[modal.querySelector('.permission-modal-toggle'), boxes]]
                .concat(Array.from(modal.querySelectorAll('[data-perm-col]'), (toggle) => [toggle, boxes.filter((box) => box.dataset.col === toggle.dataset.permCol)]))
                .concat(Array.from(modal.querySelectorAll('[data-perm-row]'), (toggle) => [toggle, Array.from(toggle.closest('tr').querySelectorAll('.perm-check'))]));

            function sync() {
                groups.forEach(function ([toggle, list]) {
                    const mine = changeable(list);
                    const ticked = mine.filter((box) => box.checked).length;
                    toggle.disabled = mine.length === 0;
                    toggle.checked = mine.length > 0 && ticked === mine.length;
                    toggle.indeterminate = ticked > 0 && ticked < mine.length;
                });
                const count = boxes.filter((box) => box.checked).length;
                modal.querySelector('[data-perm-count]').textContent = count;
                const tile = document.querySelector(`[data-perm-tile-count="${modal.dataset.permSection}"]`);
                if (tile) tile.textContent = count;
            }

            modal.addEventListener('change', function (event) {
                const group = groups.find(([toggle]) => toggle === event.target);
                if (group) changeable(group[1]).forEach((box) => { box.checked = group[0].checked; });
                sync();
            });

            sync();
        });
    })();
</script>
