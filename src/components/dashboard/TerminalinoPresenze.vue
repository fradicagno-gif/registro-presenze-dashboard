<script setup>
import Button from 'primevue/button';

// 📥 Riceve i dati pronti e reattivi dal componente Padre
defineProps({
    giaEntrato: {
        type: Boolean,
        required: true
    },
    giaUscito: {
        type: Boolean,
        required: true
    },
    ultimaPresenzaStr: {
        type: String,
        required: true
    }
});

// 📤 Configura gli eventi per comunicare le azioni al Padre
defineEmits(['clock-in', 'clock-out']);
</script>

<template>
    <aside class="md:col-span-1 bg-white border border-zinc-200 dark:bg-zinc-900 dark:border-zinc-800 shadow-sm rounded-2xl p-6 space-y-6">
        <div class="text-center pb-2">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 mb-3 shadow-inner">
                <i class="pi pi-clock text-xl"></i>
            </div>
            <h2 class="text-md font-bold text-zinc-900 dark:text-white uppercase tracking-wider m-0">Terminalino Presenze</h2>
            <p class="text-xs text-zinc-400 mt-1.5 leading-relaxed">Effettua la marcatura quotidiana del badge aziendale elettronico.</p>
        </div>

        <div class="space-y-4">
            <Button 
                label="TIMBRA INGRESSO" 
                icon="pi pi-sign-in" 
                @click="$emit('clock-in')" 
                :disabled="giaEntrato" 
                severity="success" 
                class="w-full rounded-xl py-4 text-xs font-bold tracking-widest transition duration-200 shadow-sm" 
            />
            <Button 
                label="TIMBRA USCITA" 
                icon="pi pi-sign-out" 
                @click="$emit('clock-out')" 
                :disabled="!giaEntrato || giaUscito" 
                severity="danger" 
                class="w-full rounded-xl py-4 text-xs font-bold tracking-widest transition duration-200 shadow-sm" 
            />
        </div>

        <div class="p-4 bg-zinc-50 dark:bg-zinc-950/60 rounded-xl border border-zinc-100 dark:border-zinc-800 text-center space-y-1">
            <span class="text-[10px] text-zinc-400 block font-bold uppercase tracking-wider">Stato Ultima Registrazione</span>
            <span class="text-zinc-800 dark:text-zinc-200 font-mono font-bold text-xs block pt-1 px-2 rounded">{{ ultimaPresenzaStr }}</span>
        </div>
    </aside>
</template>