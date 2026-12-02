<?php $__env->startSection('content'); ?>
<div class="max-w-7xl mx-auto space-y-6 text-xs">

    <!-- CABECERA DEL PANEL MAESTRO DE ADMINISTRACIÓN -->
    <header class="bg-[#2B0D16] text-white p-6 rounded-2xl shadow-lg flex flex-wrap justify-between items-center gap-4">
        <div>
            <span class="text-[#E6BE9A] font-bold uppercase text-[10px]">Dirección General · Acceso Total</span>
            <h1 class="text-xl font-bold">PANEL DE ADMINISTRACIÓN — HOTEL S.A.L.L.</h1>
        </div>
        <!-- Accesos directos a todas las áreas del hotel -->
        <div class="flex flex-wrap gap-2">
            <a href="<?php echo e(route('recepcion.index')); ?>" class="px-3 py-1.5 bg-white/10 rounded-lg hover:bg-white/20">Recepción</a>
            <a href="<?php echo e(route('gobernanta.index')); ?>" class="px-3 py-1.5 bg-white/10 rounded-lg hover:bg-white/20">Gobernanta</a>
            <a href="<?php echo e(route('comercial.index')); ?>" class="px-3 py-1.5 bg-white/10 rounded-lg hover:bg-white/20">Comercial</a>
            <a href="<?php echo e(route('pda.index')); ?>" class="px-3 py-1.5 btn-3d-bronze rounded-lg font-bold">Terminal PDA</a>
        </div>
    </header>

    <!--  INDICADORES GLOBALES (KPIS DE TODO EL HOTEL) -->
    <section class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border">
            <span class="text-slate-500 font-bold uppercase">Ocupación</span>
            <p class="text-2xl font-extrabold mt-1"><?php echo e($ocupadas); ?> / <?php echo e($totalHabitaciones); ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border">
            <span class="text-slate-500 font-bold uppercase">Por Limpiar</span>
            <p class="text-2xl font-extrabold text-rose-600 mt-1"><?php echo e($sucias); ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border">
            <span class="text-slate-500 font-bold uppercase">Eventos</span>
            <p class="text-2xl font-extrabold text-amber-600 mt-1"><?php echo e($eventosActivos); ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border">
            <span class="text-slate-500 font-bold uppercase">Urgentes PDA</span>
            <p class="text-2xl font-extrabold text-emerald-600 mt-1"><?php echo e($tareasUrgentes); ?></p>
        </div>
    </section>

    <!--  RESUMEN DE DEPARTAMENTOS Y PLANTILLA ASIGNADA -->
    <section class="bg-white p-5 rounded-xl border space-y-3">
        <h2 class="text-sm font-bold uppercase text-slate-700">Departamentos</h2>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <?php $__currentLoopData = $departamentos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dept): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="p-3 bg-slate-50 rounded-lg border">
                    <p class="font-bold text-[#2B0D16]"><?php echo e($dept->name); ?></p>
                    <p class="text-slate-500 mt-1"><?php echo e($dept->users->count()); ?> empleados</p>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </section>

    <!-- HISTORIAL DE FICHAJES INDIVIDUALIZADO POR EMPLEADO -->
    <section class="bg-white p-5 rounded-xl border space-y-4">
        <h2 class="text-sm font-bold uppercase text-slate-700">Historial de Fichajes por Empleado</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php $__currentLoopData = $empleadosConFichajes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $emp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="p-4 bg-slate-50 rounded-xl border space-y-2">
                    <div class="flex justify-between font-bold border-b pb-2">
                        <span><?php echo e($emp->name); ?> <small class="text-slate-500">(<?php echo e($emp->department->name ?? $emp->role); ?>)</small></span>
                        <span class="text-[#2B0D16]">Total: <?php echo e(round($emp->shifts->sum('total_hours'), 2)); ?> h</span>
                    </div>

                    <?php $__empty_1 = true; $__currentLoopData = $emp->shifts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $turno): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div class="flex justify-between bg-white px-2.5 py-1.5 rounded border text-[11px]">
                            <span><?php echo e(\Carbon\Carbon::parse($turno->clock_in)->format('d/m/Y')); ?></span>
                            <span><?php echo e(\Carbon\Carbon::parse($turno->clock_in)->format('H:i')); ?> - <?php echo e($turno->clock_out ? \Carbon\Carbon::parse($turno->clock_out)->format('H:i') : 'En turno'); ?></span>
                            <span class="font-bold"><?php echo e($turno->total_hours !== null ? $turno->total_hours . ' h' : '●'); ?></span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-slate-400 italic">Sin fichajes registrados.</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </section>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\alons\Documents\GitHub\S.A.L.L.-H.S.-Smart-Allocation-Labor-logistics-for-Hotel-Staff-\resources\views/admin/index.blade.php ENDPATH**/ ?>