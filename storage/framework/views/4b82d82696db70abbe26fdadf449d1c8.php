<?php $__env->startSection('content'); ?>
<div class="w-full max-w-md md:max-w-5xl mx-auto space-y-5">

    <?php if(session('success')): ?>
        <div class="p-3 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-900 text-sm"><?php echo e(session('success')); ?></div>
    <?php endif; ?>
    <?php if(session('error')): ?>
        <div class="p-3 rounded-xl border border-[#FECDD3] bg-[#fff1f2] text-[#9F1239] text-sm"><?php echo e(session('error')); ?></div>
    <?php endif; ?>

    
    <section class="bg-white border border-stone-200 rounded-2xl shadow-sm p-5 text-center space-y-4">
        <h2 class="font-serif text-2xl text-[#2B0D16]">Fichaje</h2>

        <?php if($activeShift): ?>
            <p class="text-sm text-stone-500">Jornada iniciada a las <span class="font-semibold text-stone-800"><?php echo e($activeShift->clock_in->format('H:i')); ?></span></p>
            <form method="POST" action="<?php echo e(route('pda.salir')); ?>">
                <?php echo csrf_field(); ?>
                <button type="submit" class="w-full py-4 rounded-xl bg-[#6E263A] hover:bg-[#2B0D16] text-[#FDF8F4] font-semibold tracking-wide transition">Fichar salida</button>
            </form>
        <?php else: ?>
            <p class="text-sm text-stone-500">Sin jornada activa</p>
            <form method="POST" action="<?php echo e(route('pda.fichar')); ?>">
                <?php echo csrf_field(); ?>
                <button type="submit" class="w-full py-4 rounded-xl bg-[#2B0D16] hover:bg-[#6E263A] text-[#FDF8F4] font-semibold tracking-wide transition">Fichar entrada</button>
            </form>
        <?php endif; ?>
    </section>

    
    <section class="space-y-3">
        <h2 class="font-serif text-2xl text-[#2B0D16]">Mis tareas</h2>

        <div class="grid gap-3 md:grid-cols-2">
            <?php $__empty_1 = true; $__currentLoopData = $tasks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $task): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $mine = $task->assigned_to === auth()->id();
                    $libre = ! $task->assigned_to;
                ?>

                <article class="bg-white border border-stone-200 rounded-2xl shadow-sm p-4 space-y-3">
                    <div class="flex justify-between items-start gap-2">
                        <h3 class="font-semibold text-stone-800"><?php echo e($task->title); ?></h3>
                        <?php if($task->is_urgent): ?>
                            <span class="shrink-0 text-[11px] font-bold tracking-wider uppercase text-[#9F1239] bg-[#fff1f2] border border-[#FECDD3] rounded-full px-2 py-0.5">Urgente</span>
                        <?php endif; ?>
                    </div>

                    <p class="text-sm text-stone-500">
                        Habitación <span class="text-stone-800 font-medium"><?php echo e($task->room?->room_number ?? '—'); ?></span>
                        · Prioridad <span class="text-stone-800 font-medium"><?php echo e($task->priority); ?></span>
                        · Estado <span class="text-stone-800 font-medium"><?php echo e($task->status); ?></span>
                    </p>

                    <?php if($task->description): ?>
                        <p class="text-sm text-stone-600"><?php echo e($task->description); ?></p>
                    <?php endif; ?>

                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <?php if($task->status === 'Pending' && ($libre || $mine)): ?>
                            <form method="POST" action="<?php echo e(route('tasks.accept', $task->id)); ?>">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="w-full py-2 rounded-lg bg-[#2B0D16] hover:bg-[#6E263A] text-[#FDF8F4] text-sm font-medium transition">Aceptar</button>
                            </form>
                        <?php endif; ?>

                        <?php if($mine && in_array($task->status, ['Pending', 'Accepted'])): ?>
                            <form method="POST" action="<?php echo e(route('tasks.reject', $task->id)); ?>">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="w-full py-2 rounded-lg border border-[#6E263A] text-[#6E263A] hover:bg-[#fff1f2] text-sm font-medium transition">Rechazar</button>
                            </form>
                        <?php endif; ?>

                        <?php if($mine && $task->status === 'Accepted'): ?>
                            <form method="POST" action="<?php echo e(route('tasks.start', $task->id)); ?>">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="w-full py-2 rounded-lg bg-stone-700 hover:bg-stone-800 text-[#FDF8F4] text-sm font-medium transition">Empezar</button>
                            </form>
                        <?php endif; ?>

                        <?php if($mine && in_array($task->status, ['Accepted', 'In_Progress'])): ?>
                            <form method="POST" action="<?php echo e(route('tasks.complete', $task->id)); ?>">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="w-full py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-medium transition">Completar</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="md:col-span-2 text-sm text-stone-500 bg-white border border-stone-200 rounded-2xl p-4">No tienes tareas pendientes.</p>
            <?php endif; ?>
        </div>
    </section>

    
    <section class="bg-white border border-stone-200 rounded-2xl shadow-sm p-5 space-y-3">
        <h2 class="font-serif text-2xl text-[#2B0D16]">Últimos fichajes</h2>
        <?php $__empty_1 = true; $__currentLoopData = $recentShifts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $shift): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="flex justify-between text-sm border-b border-stone-100 pb-2 last:border-0">
                <span class="text-stone-700"><?php echo e($shift->clock_in->format('d/m H:i')); ?> – <?php echo e($shift->clock_out?->format('H:i') ?? 'en curso'); ?></span>
                <span class="font-medium text-[#6E263A]"><?php echo e($shift->total_hours ? $shift->total_hours.' h' : ''); ?></span>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="text-sm text-stone-500">Sin fichajes registrados.</p>
        <?php endif; ?>
    </section>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\alons\Documents\GitHub\S.A.L.L.-H.S.-Smart-Allocation-Labor-logistics-for-Hotel-Staff-\resources\views/pda/index.blade.php ENDPATH**/ ?>