<?php $__env->startSection('title', 'Website Sections'); ?>
<?php $__env->startSection('contents'); ?>
<div class="col-12">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">Sections for: <?php echo e($page->title); ?></h3>
            <div>
                <a href="<?php echo e(route('website.pages.index')); ?>" class="btn btn-secondary btn-sm">Back to Pages</a>
                <a href="<?php echo e(route('website.pages.sections.create', $page)); ?>" class="btn btn-primary btn-sm">Add Section</a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead><tr><th>Title</th><th>Key</th><th>Sort</th><th width="160">Action</th></tr></thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $sections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($section->title); ?></td>
                        <td><code><?php echo e($section->section_key); ?></code></td>
                        <td><?php echo e($section->sort_order); ?></td>
                        <td class="text-center">
                            <?php if (isset($component)) { $__componentOriginal46b3bac9d56bec6271aaffa668486026 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal46b3bac9d56bec6271aaffa668486026 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.row-actions','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('row-actions'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
                                <?php if (isset($component)) { $__componentOriginal4f3b86cf0df5335f9a3555c1fb48476a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4f3b86cf0df5335f9a3555c1fb48476a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.row-actions.item','data' => ['href' => ''.e(route('website.pages.sections.edit', [$page, $section])).'','icon' => 'fa-pen']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('row-actions.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('website.pages.sections.edit', [$page, $section])).'','icon' => 'fa-pen']); ?><?php echo e(__('Edit')); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4f3b86cf0df5335f9a3555c1fb48476a)): ?>
<?php $attributes = $__attributesOriginal4f3b86cf0df5335f9a3555c1fb48476a; ?>
<?php unset($__attributesOriginal4f3b86cf0df5335f9a3555c1fb48476a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4f3b86cf0df5335f9a3555c1fb48476a)): ?>
<?php $component = $__componentOriginal4f3b86cf0df5335f9a3555c1fb48476a; ?>
<?php unset($__componentOriginal4f3b86cf0df5335f9a3555c1fb48476a); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginal4f3b86cf0df5335f9a3555c1fb48476a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4f3b86cf0df5335f9a3555c1fb48476a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.row-actions.item','data' => ['action' => ''.e(route('website.pages.sections.destroy', [$page, $section])).'','method' => 'DELETE','icon' => 'fa-trash','danger' => true,'confirm' => ''.e(__('Delete this section?')).'','confirmAction' => ''.e(__('Delete section')).'','confirmCancel' => ''.e(__('Keep section')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('row-actions.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['action' => ''.e(route('website.pages.sections.destroy', [$page, $section])).'','method' => 'DELETE','icon' => 'fa-trash','danger' => true,'confirm' => ''.e(__('Delete this section?')).'','confirm-action' => ''.e(__('Delete section')).'','confirm-cancel' => ''.e(__('Keep section')).'']); ?><?php echo e(__('Delete')); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4f3b86cf0df5335f9a3555c1fb48476a)): ?>
<?php $attributes = $__attributesOriginal4f3b86cf0df5335f9a3555c1fb48476a; ?>
<?php unset($__attributesOriginal4f3b86cf0df5335f9a3555c1fb48476a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4f3b86cf0df5335f9a3555c1fb48476a)): ?>
<?php $component = $__componentOriginal4f3b86cf0df5335f9a3555c1fb48476a; ?>
<?php unset($__componentOriginal4f3b86cf0df5335f9a3555c1fb48476a); ?>
<?php endif; ?>
                             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal46b3bac9d56bec6271aaffa668486026)): ?>
<?php $attributes = $__attributesOriginal46b3bac9d56bec6271aaffa668486026; ?>
<?php unset($__attributesOriginal46b3bac9d56bec6271aaffa668486026); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal46b3bac9d56bec6271aaffa668486026)): ?>
<?php $component = $__componentOriginal46b3bac9d56bec6271aaffa668486026; ?>
<?php unset($__componentOriginal46b3bac9d56bec6271aaffa668486026); ?>
<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="4" class="text-center text-muted">No sections yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        <div class="card-footer"><?php echo e($sections->links()); ?></div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>