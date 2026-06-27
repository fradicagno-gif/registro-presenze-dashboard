<script setup>
import { computed } from 'vue';
import InputText from 'primevue/inputtext';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import Tag from 'primevue/tag';
import Dropdown from 'primevue/dropdown';
import Button from 'primevue/button';

// 📥 Riceve i dati dal Padre
const props = defineProps({
    filteredPresenze: {
        type: Array,
        required: true
    },
    historyOrder: {
        type: String,
        required: true
    },
    isHistoryOpen: {
        type: Boolean,
        required: true
    },
    hideHeader: {
        type: Boolean,
        default: false
    },
    searchQuery: {
        type: String,
        required: true
    },
    selectedPeriod: {
        type: String,
        required: false,
        default: null
    },
    periodOptions: {
        type: Array,
        required: false,
        default: () => []
    },
    clientiList: {
        type: Array,
        required: false,
        default: () => []
    }
});

// 📤 Emette i cambi al Padre
const emit = defineEmits([
    'toggle-open', 
    'update:searchQuery', 
    'update:selectedPeriod',
    'open-task-editor'
]);

// computed di appoggio per la ricerca (ora conterrà il giorno ISO selezionato dal dropdown)
const localSearchQuery = computed({
    get: () => props.searchQuery,
    set: (val) => emit('update:searchQuery', val)
});

// computed per il periodo mensile
const localSelectedPeriod = computed({
    get: () => props.selectedPeriod,
    set: (val) => {
        emit('update:selectedPeriod', val);
        localSearchQuery.value = ''; // 🚀 RESET del giorno se cambio il mese, per non incastrare i filtri
    }
});

// 🚀 1. GENERA LE OPZIONI DEL DROPDOWN DEI GIORNI IN BASE AL MESE SELEZIONATO
const disponibiliGiorniOptions = computed(() => {
    if (!props.filteredPresenze || !localSelectedPeriod.value) return [];

    // Prende le presenze del mese selezionato, estrae i giorni e crea le label per la tendina
    return props.filteredPresenze
        .filter(p => p.giorno && p.giorno.startsWith(localSelectedPeriod.value))
        .map(p => ({
            label: formatDateIta(p.giorno), // Quello che vede l'utente: DD/MM/YYYY
            value: p.giorno                // Il valore ISO reale: YYYY-MM-DD
        }))
        .sort((a, b) => b.value.localeCompare(a.value)); // Ordine dal più recente
});

// 🚀 2. FILTRAGGIO FINALE APPLICATO ALLA TABELLA
const presenzeFilteredByMonth = computed(() => {
    if (!props.filteredPresenze) return [];
    
    return props.filteredPresenze.filter(p => {
        if (!p.giorno) return false;
        
        // Controllo 1: Corrispondenza del mese
        const matchMese = !localSelectedPeriod.value || p.giorno.startsWith(localSelectedPeriod.value);
        
        // Controllo 2: Corrispondenza del singolo giorno specifico scelto dalla seconda tendina
        const matchGiorno = !localSearchQuery.value || p.giorno === localSearchQuery.value;
        
        return matchMese && matchGiorno;
    });
});

// --- METODI DI FORMATTAZIONE ITALIANA DATA E ORA ---
const formatDateIta = (dateStr) => {
    if (!dateStr) return '';
    const [year, month, day] = dateStr.split('-');
    return `${day}/${month}/${year}`;
};

const formatTimeIta = (timeStr, dateStr) => {
    if (!timeStr) return '--:--:--';
    try {
        const d = new Date(`${dateStr}T${timeStr}Z`);
        return d.toLocaleTimeString('it-IT', { timeZone: 'Europe/Rome' });
    } catch (e) {
        return timeStr; 
    }
};

const handleManageActivities = (giorno) => {
    const [year, month, day] = giorno.split('-').map(Number);
    const targetDate = new Date(year, month - 1, day);
    emit('open-task-editor', targetDate);
};
</script>

<template>
    <div :style="historyOrder" class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-zinc-200 dark:border-zinc-800 overflow-hidden transition-all duration-300">
        
        <div v-if="!props.hideHeader" @click="emit('toggle-open')" class="p-4.5 flex justify-between items-center bg-zinc-50/50 dark:bg-zinc-900/30 cursor-pointer hover:bg-zinc-100/40 dark:hover:bg-zinc-800/20 transition duration-150">
            <div class="flex items-center gap-3">
                <i class="pi text-xs transition-transform duration-200 text-zinc-400" :class="isHistoryOpen ? 'pi-chevron-down text-purple-500' : 'pi-chevron-right'"></i>
                <i class="pi pi-history text-purple-500 text-sm"></i>
                <h2 class="text-sm font-bold text-zinc-800 dark:text-zinc-100 m-0">Storico Presenze</h2>
            </div>
            <span class="text-[11px] font-bold text-zinc-500 bg-zinc-100 dark:bg-zinc-800 px-2.5 py-1 rounded-md border border-zinc-200 dark:border-zinc-700">
                Totale: {{ presenzeFilteredByMonth.length }} giorni
            </span>
        </div>

        <div v-if="isHistoryOpen" class="p-5 border-t border-zinc-100 dark:border-zinc-800 animate-fade-in space-y-4">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="text-[11px] font-semibold text-zinc-500 uppercase block mb-2">Filtra per Mese</label>
                    <Dropdown 
                        v-model="localSelectedPeriod" 
                        :options="periodOptions" 
                        optionLabel="label" 
                        optionValue="value"
                        placeholder="Seleziona un mese..."
                        class="w-full text-xs"
                    />
                </div>
                <div>
                    <label class="text-[11px] font-semibold text-zinc-500 uppercase block mb-2">Scegli Giorno Specifico</label>
                    <Dropdown 
                        v-model="localSearchQuery" 
                        :options="disponibiliGiorniOptions" 
                        optionLabel="label" 
                        optionValue="value"
                        placeholder="Mostra tutti i giorni"
                        class="w-full text-xs"
                        :disabled="!localSelectedPeriod"
                        showClear
                    />
                </div>
            </div>

            <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
                <div v-if="presenzeFilteredByMonth.length === 0" class="text-center py-8 text-zinc-400 text-sm">
                    <i class="pi pi-inbox block text-3xl mb-2 opacity-50"></i>
                    <p>Nessuna presenza registrata per il periodo selezionato.</p>
                </div>

                <div 
                    v-for="presenza in presenzeFilteredByMonth" 
                    :key="presenza.id" 
                    class="border-l-4 border-l-purple-500 bg-zinc-50/40 dark:bg-zinc-800/20 p-4 rounded-r-lg border border-zinc-200 dark:border-zinc-700 flex justify-between items-center text-xs gap-3 hover:bg-zinc-100/60 dark:hover:bg-zinc-800/40 transition duration-150"
                >
                    <div class="w-28 flex-shrink-0">
                        <span class="text-[9px] text-zinc-400 uppercase block font-semibold">Giorno</span>
                        <span class="font-bold text-zinc-800 dark:text-zinc-100">{{ formatDateIta(presenza.giorno) }}</span>
                    </div>

                    <div class="flex-1 text-center">
                        <span class="text-[9px] text-zinc-400 uppercase block font-semibold">Entrata</span>
                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ formatTimeIta(presenza.entrata, presenza.giorno) }}</span>
                    </div>

                    <div class="flex-1 text-center">
                        <span class="text-[9px] text-zinc-400 uppercase block font-semibold">Uscita</span>
                        <span class="font-mono font-bold text-rose-600 dark:text-rose-400">{{ presenza.uscita ? formatTimeIta(presenza.uscita, presenza.giorno) : '--:--:--' }}</span>
                    </div>

                    <div class="w-20 flex-shrink-0 text-center">
                        <Tag 
                            :value="presenza.uscita ? 'Chiuso' : 'Attivo'" 
                            :severity="presenza.uscita ? 'success' : 'warning'" 
                            class="text-[9px] px-2 rounded"
                        />
                    </div>

                    <Button 
                        icon="pi pi-pencil"
                        @click="handleManageActivities(presenza.giorno)"
                        class="p-button-rounded p-button-text p-button-sm text-purple-500 hover:text-purple-700 dark:text-purple-400 dark:hover:text-purple-300 flex-shrink-0"
                        v-tooltip="'Gestisci attività di questa giornata'"
                    />
                </div>
            </div>
        </div>
    </div>
</template>