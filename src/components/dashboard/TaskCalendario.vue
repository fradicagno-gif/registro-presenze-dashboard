<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import DatePicker from 'primevue/datepicker';
import Dialog from 'primevue/dialog';
import Dropdown from 'primevue/dropdown';
import InputText from 'primevue/inputtext';
import Textarea from 'primevue/textarea';
import axios from 'axios';

// 📥 Props ricevute dal Padre
const props = defineProps({
    todayTasks: { type: Array, required: true },
    groupedTodayTasks: { type: Object, required: true },
    totalTodayHours: { type: String, required: true },
    todayTasksOrder: { type: String, required: true },
    isTodayTasksOpen: { type: Boolean, required: true },
    modelValue: { type: Date, required: true }, // Data del calendario principale
    hideHeader: { type: Boolean, default: false },
    
    // Props per la Modale di Rettifica standard
    isEditModalVisible: { type: Boolean, required: true },
    editingTask: { type: Object, required: true },
    clientiList: { type: Array, required: true },
    commesseFiltrate: { type: Array, required: true },
    
    // Riceve l'utente loggato per isolare la sua settimana personale
    currentUser: { type: Object, default: null }
});

// 📤 Emits verso il Padre
const emit = defineEmits([
    'update:modelValue', 
    'update:isEditModalVisible',
    'toggle-open', 
    'open-edit', 
    'delete-task',
    'save-edit'
]);

// --- STATI REATTIVI PER IL MOTORE SETTIMANALE PERSONALE ---
const weekOffset = ref(0);
const daysOfWeek = ref([]);
const weeklyPresences = ref({});
const clockTimes = ref({});

// Tracciamento locale accordion
const activeClientIndex = ref(null);

// Sincronizzazione visibilità Modale di Rettifica
const localEditModalVisible = computed({
    get: () => props.isEditModalVisible,
    set: (val) => emit('update:isEditModalVisible', val)
});

// --- HELPER FORMATTAZIONE ORARI E DATE ---
const formatTimeToItaly = (timeStr, dateStr) => {
    if (!timeStr || timeStr === '--:--:--' || timeStr === 'In corso') return timeStr;
    try {
        const baseDate = dateStr ? dateStr : new Date().toISOString().split('T')[0];
        const dateObj = new Date(`${baseDate}T${timeStr.split('.')[0]}Z`);
        if (isNaN(dateObj.getTime())) return timeStr.substring(0, 5);
        return dateObj.toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit', timeZone: 'Europe/Rome' });
    } catch (e) {
        return timeStr.substring(0, 5); 
    }
};

const formatDecimalToHoursAndMinutes = (decimalValue) => {
    if (!decimalValue || isNaN(decimalValue)) return '0 min';
    const totalMinutes = Math.round(parseFloat(decimalValue) * 60);
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;
    if (hours === 0) return `${minutes} min`;
    else if (minutes === 0) return `${hours} ore`;
    else return `${hours} ore e ${minutes} min`;
};

const selectedTaskDateLabel = computed(() => {
    if (!props.modelValue) return '';
    return props.modelValue.toLocaleDateString('it-IT', { day: '2-digit', month: '2-digit', year: 'numeric' });
});

// Helper per capire se una data dell'array è il giorno di oggi
const isToday = (dateStr) => {
    return dateStr === new Date().toLocaleDateString('sv-SE');
};

// Helper per capire se una data dell'array è quella selezionata correntemente
const isSelectedDay = (dateStr) => {
    if (!props.modelValue) return false;
    return dateStr === props.modelValue.toLocaleDateString('sv-SE');
};

// --- GENERATORE DI SETTIMANA INDIVIDUALE ---
const generateDaysOfWeek = async () => {
    const today = new Date();
    const currentDay = today.getDay(); 
    const distanceToMonday = currentDay === 0 ? 6 : currentDay - 1;

    const startOfWeek = new Date(today);
    startOfWeek.setDate(today.getDate() - distanceToMonday + (weekOffset.value * 7));

    const days = [];
    for (let i = 0; i < 5; i++) {
        const day = new Date(startOfWeek);
        day.setDate(startOfWeek.getDate() + i);

        const nomeInItaliano = day.toLocaleDateString('it-IT', { weekday: 'long' });
        const dataItaliana = day.toLocaleDateString('it-IT'); 
        const dataFormatoDb = day.toLocaleDateString('sv-SE'); 
        const nomeConMaiuscola = nomeInItaliano.charAt(0).toUpperCase() + nomeInItaliano.slice(1);

        days.push({
            name: nomeConMaiuscola,
            date: dataFormatoDb,
            dataIta: dataItaliana,
            label: `${nomeConMaiuscola} ${dataItaliana}`
        });
    }
    daysOfWeek.value = days;
    await fetchMyWeeklyData();
};

// --- CHIAMATA BACKEND ISOLATA PER L'UTENTE REALE ---
const fetchMyWeeklyData = async () => {
    if (daysOfWeek.value.length === 0) return;
    
    const startDate = daysOfWeek.value[0].date;
    const endDate = daysOfWeek.value[daysOfWeek.value.length - 1].date;

    try {
        const response = await axios.get(`http://localhost:8080/api/attivita-progetti/range`, {
            params: { start: startDate, end: endDate },
            withCredentials: true
        });

        const dataMap = {};
        const timeMap = {};

        response.data.forEach(presence => {
            const dateStr = presence.giorno;
            if (props.currentUser && presence.user_id !== props.currentUser.id) return;

            if (!dataMap[dateStr]) dataMap[dateStr] = [];
            dataMap[dateStr].push(presence);

            if (!timeMap[dateStr]) {
                timeMap[dateStr] = {
                    entrata: presence.orario_entrata ? formatTimeToItaly(presence.orario_entrata, dateStr) : '--:--:--',
                    uscita: presence.orario_uscita 
                        ? formatTimeToItaly(presence.orario_uscita, dateStr) 
                        : (presence.orario_entrata ? 'In corso' : null)
                };
            }
        });

        weeklyPresences.value = dataMap;
        clockTimes.value = timeMap;

    } catch (error) {
        console.error('Errore caricamento dati settimanali individuali:', error);
    }
};

// Navigazione temporale manuale
const previousWeek = () => { weekOffset.value--; generateDaysOfWeek(); };
const nextWeek = () => { weekOffset.value++; generateDaysOfWeek(); };
// 🚀 AGGIORNATO: Ora resetta l'offset e forza tutto il sistema a tornare alla data odierna
const resetToCurrentWeek = () => {
    weekOffset.value = 0;
    const oggi = new Date();
    emit('update:modelValue', oggi); // Aggiorna istantaneamente il DatePicker e i task di oggi
    generateDaysOfWeek();
};



// Al click su una mini-card del riepilogo settimanale, aggiorna il giorno selezionato nel padre
const selectDayFromWidget = (dayStr) => {
    emit('update:modelValue', new Date(dayStr));
};

// 🚀 REGOLATORE AUTOMATICO DELLA SETTIMANA IN BASE ALLA DATA SCELTA
watch(() => props.modelValue, (newDate) => {
    if (!newDate) return;
    
    // Calcoliamo il lunedì della settimana di "oggi"
    const oggi = new Date();
    oggi.setHours(0,0,0,0);
    const dayOggi = oggi.getDay();
    const distToMonOggi = dayOggi === 0 ? 6 : dayOggi - 1;
    const lunediOggi = new Date(oggi);
    lunediOggi.setDate(oggi.getDate() - distToMonOggi);

    // Calcoliamo il lunedì della settimana della data appena selezionata
    const scelta = new Date(newDate);
    scelta.setHours(0,0,0,0);
    const dayScelta = scelta.getDay();
    const distToMonScelta = dayScelta === 0 ? 6 : dayScelta - 1;
    const lunediScelta = new Date(scelta);
    lunediScelta.setDate(scelta.getDate() - distToMonScelta);

    // Trova la differenza matematica esatta in settimane
    const diffTempo = lunediScelta.getTime() - lunediOggi.getTime();
    const diffSettimane = Math.round(diffTempo / (1000 * 60 * 60 * 24 * 7));

    // Se l'offset calcolato è diverso dall'attuale, aggiorna e rigenera
    if (weekOffset.value !== diffSettimane) {
        weekOffset.value = diffSettimane;
    }
    generateDaysOfWeek();
}, { immediate: true });

// Monitoriamo se cambiano i task di oggi per riallineare il tabellone
watch(() => props.todayTasks, () => {
    fetchMyWeeklyData();
}, { deep: true });

onMounted(async () => {
    await generateDaysOfWeek();
});

// --- LOGICA MODALE DETTAGLIO GIORNO INDIVIDUALE ---
const isModalVisible = ref(false);
const selectedDay = ref(null);
const dayActivities = ref([]);

const openModal = (day, activities) => {
    selectedDay.value = day;
    dayActivities.value = activities || [];
    activeClientIndex.value = null; 
    isModalVisible.value = true;
};

const groupedActivitiesByClient = computed(() => {
    const groups = {};
    dayActivities.value.forEach(act => {
        if (act.tipo !== 'A') {
            if (!groups['Altro / Servizio']) groups['Altro / Servizio'] = [];
            groups['Altro / Servizio'].push(act);
        } else {
            const clientName = act.cliente?.nome || 'Cliente Non Specificato';
            if (!groups[clientName]) groups[clientName] = [];
            groups[clientName].push(act);
        }
    });
    return groups;
});

const totalHoursDeclared = computed(() => {
    return dayActivities.value.reduce((sum, act) => sum + parseFloat(act.ore_lavorate || 0), 0).toFixed(2);
});

const totalPresenceHours = computed(() => {
    if (!selectedDay.value) return null;
    const record = clockTimes.value[selectedDay.value.date];
    if (!record || !record.entrata || !record.uscita || record.uscita === 'In corso' || record.entrata === '--:--:--') {
        return null;
    }
    try {
        const [hIn, mIn] = record.entrata.split(':').map(Number);
        const [hOut, mOut] = record.uscita.split(':').map(Number);
        const diffMs = new Date(2000, 0, 1, hOut, mOut) - new Date(2000, 0, 1, hIn, mIn);
        return diffMs < 0 ? '0.00' : (diffMs / 3600000).toFixed(2);
    } catch (e) {
        return null;
    }
});

const statusColors = {
    'A': { bg: 'bg-green-500', text: 'text-white' },
    'P': { bg: 'bg-sky-400', text: 'text-black' },
    'F': { bg: 'bg-blue-600', text: 'text-white' },
    'M': { bg: 'bg-yellow-400', text: 'text-white' },
    'C': { bg: 'bg-orange-400', text: 'text-black' },
    '/': { bg: 'bg-red-600', text: 'text-black' },
    'ALTRO': { bg: 'bg-gray-500', text: 'text-white' }
};

const getStatusClass = (status) => {
    if (!status) return 'bg-zinc-100 text-zinc-400 dark:bg-zinc-900 dark:text-zinc-700';
    const colors = statusColors[status];
    return colors ? `${colors.bg} ${colors.text}` : 'bg-zinc-500 text-white';
};
</script>

<template>
    <div class="bg-white dark:bg-zinc-900 rounded-xl overflow-hidden transition-all duration-300 space-y-6">
        
        <div class="p-4 bg-zinc-50/40 dark:bg-zinc-900/40 border border-zinc-200/60 dark:border-zinc-800 rounded-xl mx-5 mt-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2">
                    <i class="pi pi-th-large text-emerald-500 text-sm"></i>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-700 dark:text-zinc-300 m-0">Il Mio Riepilogo Settimanale</h3>
                </div>
                <div class="flex items-center gap-1.5">
                    <Button icon="pi pi-chevron-left" label="Prec." class="p-button-outlined p-button-secondary p-button-sm text-[11px] font-bold rounded-lg h-7" @click="previousWeek" />
                    <Button v-if="weekOffset !== 0" label="Corrente" class="p-button-outlined p-button-secondary p-button-sm text-[11px] font-bold rounded-lg h-7" @click="resetToCurrentWeek" />
                    <Button icon="pi pi-chevron-right" label="Succ." iconPos="right" class="p-button-outlined p-button-secondary p-button-sm text-[11px] font-bold rounded-lg h-7" @click="nextWeek" />
                </div>
            </div>

            <div div class="grid grid-cols-5 gap-3 overflow-x-auto sm:overflow-x-visible pb-2 pt-1">
                <div 
                    v-for="day in daysOfWeek" 
                    :key="day.date" 
                    @click="selectDayFromWidget(day.date)"
                    :class="[
                        'p-3 rounded-xl border flex flex-col items-center justify-between min-w-[95px] text-center h-24 shadow-sm relative transition-all duration-200 cursor-pointer select-none',
                        isSelectedDay(day.date) 
                            ? 'bg-blue-50/30 border-blue-500 ring-2 ring-blue-500/20 scale-105 dark:bg-blue-950/20' 
                            : 'bg-white dark:bg-zinc-950 border-zinc-200/70 dark:border-zinc-850 hover:border-zinc-400 dark:hover:border-zinc-600',
                        isToday(day.date) ? 'ring-1 ring-emerald-500/40 border-emerald-500' : ''
                    ]"
                >
                    <div>
                        <span :class="[
                            'block text-[9px] uppercase tracking-wider font-black',
                            isToday(day.date) ? 'text-emerald-500' : (isSelectedDay(day.date) ? 'text-blue-500' : 'text-zinc-400')
                        ]">
                            {{ day.name.substring(0, 3) }} {{ isToday(day.date) ? '(Oggi)' : '' }}
                        </span>
                        <span class="text-[10px] font-mono text-zinc-500 block mt-0.5">{{ day.dataIta.split('/').slice(0,2).join('/') }}</span>
                    </div>

                    <div class="flex justify-center items-center relative mt-1" @click.stop>
                        <template v-if="weeklyPresences[day.date] && weeklyPresences[day.date].length > 0">
                            <div 
                                @click="openModal(day, weeklyPresences[day.date])"
                                :class="[
                                    'px-2 h-7 w-11 flex items-center justify-center rounded-md font-black text-[11px] uppercase transition-all duration-150 shadow-sm cursor-pointer hover:scale-110 relative',
                                    getStatusClass(weeklyPresences[day.date][0].tipo) 
                                ]"
                            >
                                {{ weeklyPresences[day.date][0].tipo }}
                                <span v-if="weeklyPresences[day.date].length > 1" class="absolute -top-2 -right-2 text-[8px] bg-zinc-900 text-white dark:bg-white dark:text-zinc-900 w-4 h-4 rounded-full flex items-center justify-center font-bold shadow border border-white dark:border-zinc-900">
                                    +{{ weeklyPresences[day.date].length - 1 }}
                                </span>
                            </div>
                        </template>
                        <div v-else class="w-11 h-7 flex items-center justify-center rounded-md opacity-20 border border-dashed border-zinc-300 dark:border-zinc-700 text-[11px] text-zinc-400 select-none">-</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-4 bg-zinc-50/50 dark:bg-zinc-950/40 border-y border-zinc-100 dark:border-zinc-800 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div class="flex items-center gap-3 w-full sm:w-auto">
                <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-500 flex items-center justify-center shrink-0">
                    <i class="pi pi-calendar text-xs"></i>
                </div>
                <div class="flex flex-col">
                    <span class="text-xs font-bold text-zinc-800 dark:text-zinc-100 leading-tight">Dettaglio Giorno: {{ selectedTaskDateLabel }}</span>
                    <span class="text-[11px] text-zinc-400">Attività analitiche caricate nella data specificata.</span>
                </div>
            </div>
            
            <div class="flex items-center gap-3 w-full sm:w-auto justify-between sm:justify-end">
                <div class="flex items-center gap-2 bg-white dark:bg-zinc-800 px-3 py-1.5 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm relative">
                    <span class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Seleziona Giorno:</span>
                    <DatePicker 
                        :modelValue="props.modelValue"
                        @update:modelValue="(newVal) => emit('update:modelValue', newVal)"
                        dateFormat="dd/mm/yy"
                        showIcon
                        iconDisplay="button"
                        class="text-xs font-semibold"
                    />
                </div>
                <span class="text-[11px] font-bold text-emerald-600 bg-emerald-500/10 border border-emerald-500/20 px-2.5 py-1.5 rounded-xl whitespace-nowrap shadow-sm">
                    Rendicontato Oggi: {{ totalTodayHours }}
                </span>
            </div>
        </div>
        
        <div class="p-5 animate-fade-in space-y-3 mt-0 pt-0">
            <div v-if="todayTasks.length === 0" class="text-center text-zinc-400 italic text-xs py-14 bg-zinc-50/50 dark:bg-zinc-950/20 border border-dashed border-zinc-200 dark:border-zinc-800 rounded-xl">
                Nessun foglio di lavoro o attività registrata per la giornata del <strong>{{ selectedTaskDateLabel }}</strong>.
            </div>
            
            <div v-else class="space-y-3">
                <div v-for="(attivitaList, clientName, index) in groupedTodayTasks" :key="clientName" class="border border-zinc-200 dark:border-zinc-800 rounded-xl overflow-hidden shadow-sm">
                    <div @click.stop="activeClientIndex = activeClientIndex === index ? null : index" class="bg-zinc-50/70 dark:bg-zinc-900/60 p-3 flex justify-between items-center cursor-pointer hover:bg-zinc-100/60 transition">
                        <div class="flex items-center gap-2">
                            <i class="pi text-[9px]" :class="activeClientIndex === index ? 'pi-chevron-down text-blue-500' : 'pi-chevron-right text-zinc-400'"></i>
                            <span class="font-bold text-xs text-zinc-700 dark:text-zinc-300">{{ clientName }}</span>
                        </div>
                        <Tag severity="info" :value="`${attivitaList.length} task`" class="text-[10px] px-2 rounded" />
                    </div>

                    <div v-if="activeClientIndex === index" class="p-3 bg-white dark:bg-zinc-950 space-y-2 border-t border-zinc-100 dark:border-zinc-900">
                        <div v-for="act in attivitaList" :key="act.id" class="bg-zinc-50/30 dark:bg-zinc-900/10 p-3 rounded-lg border border-zinc-100 dark:border-zinc-900 text-xs flex justify-between gap-4 items-center">
                            <div class="flex-1 space-y-2">
                                <div class="flex justify-between items-center font-semibold border-b border-zinc-100 dark:border-zinc-800 pb-1">
                                    <span class="text-zinc-500">Commessa: <span class="text-zinc-800 dark:text-white font-bold">{{ act.progetto?.nome_progetto || 'N/D' }}</span></span>
                                    <span class="text-blue-500 font-mono">#{{ act.progetto_id || 'N/D' }}</span>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-zinc-500">
                                    <div><strong>Ore:</strong> <span class="text-zinc-900 dark:text-zinc-100 font-bold">{{ formatDecimalToHoursAndMinutes(act.ore_lavorate) }}</span></div>
                                    <div v-if="act.sede"><strong>Sede:</strong> <span class="text-zinc-900 dark:text-zinc-100 font-medium">{{ act.sede }}</span></div>
                                </div>
                                <div v-if="act.note" class="p-2 bg-amber-50/20 border border-amber-100/70 dark:bg-amber-950/10 dark:border-amber-900/30 rounded text-zinc-600 dark:text-zinc-400 leading-relaxed">{{ act.note }}</div>
                            </div>
                            
                            <div class="flex flex-col gap-1 shrink-0 justify-center border-l border-zinc-100 dark:border-zinc-800 pl-2">
                                <template v-if="clientName !== 'Attività Varie / Interne'">
                                    <Button icon="pi pi-pencil" class="p-button-rounded p-button-text p-button-sm p-button-info" @click.stop="emit('open-edit', act)" />
                                    <Button icon="pi pi-trash" class="p-button-rounded p-button-text p-button-sm p-button-danger" @click.stop="emit('delete-task', act.id)" />
                                </template>
                                <template v-else>
                                    <i class="pi pi-verified text-emerald-500 text-md p-2" title="Presenza Certificata"></i>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Dialog v-model:visible="isModalVisible" header="👁️ Mio Dettaglio Giornaliero" modal class="w-11/12 md:w-7/12 lg:w-6/12 rounded-2xl">
            <div v-if="selectedDay" class="space-y-4 mt-1">
                <div class="flex flex-col justify-between items-start bg-zinc-50 border border-zinc-200 p-4 rounded-xl dark:bg-zinc-900 dark:border-zinc-800 gap-3">
                    <div>
                        <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100 m-0">{{ props.currentUser?.nome && props.currentUser?.cognome ? `${props.currentUser.nome} ${props.currentUser.cognome}` : props.currentUser?.username }}</h3>
                        <p class="text-xs text-zinc-400 m-0 mt-0.5">{{ selectedDay.label }}</p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-4 text-left w-full border-t border-zinc-200 dark:border-zinc-800 pt-3">
                        <div class="flex-1">
                            <span class="text-[10px] text-zinc-400 block font-bold uppercase tracking-wider">Ore Dichiarate (Task)</span>
                            <span class="text-base font-black text-emerald-500">{{ formatDecimalToHoursAndMinutes(totalHoursDeclared) }}</span>
                        </div>
                        <div class="flex-1 border-l-0 sm:border-l border-zinc-200 dark:border-zinc-800 sm:pl-4">
                            <span class="text-[10px] text-zinc-400 block font-bold uppercase tracking-wider">Presenza Effettiva</span>
                            <span class="text-base font-black text-blue-500">{{ totalPresenceHours ? formatDecimalToHoursAndMinutes(totalPresenceHours) : 'Turno Aperto' }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-zinc-50 dark:bg-zinc-900 text-zinc-800 dark:text-zinc-100 p-4 rounded-xl space-y-2 border border-zinc-200 dark:border-zinc-800">
                    <h4 class="text-[10px] font-bold text-zinc-400 dark:text-zinc-500 uppercase tracking-wider m-0 flex items-center gap-1.5">
                        <i class="pi pi-clock text-blue-500 dark:text-blue-400 text-xs"></i> Orari Rilevati da Dashboard (Cartellino)
                    </h4>
                    <div class="grid grid-cols-2 gap-4 text-xs pt-1">
                        <div>
                            <span class="text-zinc-400 dark:text-zinc-500 text-[11px] block font-medium mb-0.5">Ora Ingresso:</span>
                            <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 text-sm flex items-center gap-1">
                                <i class="pi pi-sign-in text-xs text-emerald-500"></i>
                                {{ clockTimes[selectedDay.date]?.entrata || '--:--:--' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-zinc-400 dark:text-zinc-500 text-[11px] block font-medium mb-0.5">Ora Uscita:</span>
                            <span v-if="clockTimes[selectedDay.date]?.uscita && clockTimes[selectedDay.date]?.uscita !== 'In corso'" class="font-mono font-bold text-rose-600 dark:text-rose-400 text-sm flex items-center gap-1">
                                <i class="pi pi-sign-out text-xs text-rose-500"></i>
                                {{ clockTimes[selectedDay.date]?.uscita }}
                            </span>
                            <span v-else class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 mt-1 animate-pulse">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 dark:bg-amber-400"></span> In corso...
                    </span>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <h4 class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider m-0">Rendiconto Attività:</h4>
                    <div class="flex flex-col gap-2">
                        <div v-for="(attivitaList, clientName, index) in groupedActivitiesByClient" :key="clientName" class="border border-zinc-200 dark:border-zinc-800 rounded-xl overflow-hidden shadow-sm">
                            <div @click="activeClientIndex = activeClientIndex === index ? null : index" class="bg-zinc-100/70 dark:bg-zinc-900 p-3 flex justify-between items-center cursor-pointer hover:bg-zinc-100 dark:hover:bg-zinc-850/80 transition">
                                <span class="font-bold text-xs text-zinc-800 dark:text-zinc-200">{{ clientName }}</span>
                                <Tag severity="info" :value="`${attivitaList.length} task`" class="text-xs" />
                            </div>
                            <div v-if="activeClientIndex === index" class="p-3 bg-white dark:bg-zinc-950 space-y-3 border-t border-zinc-100 dark:border-zinc-900">
                                <div v-for="act in attivitaList" :key="act.id" class="bg-zinc-50 dark:bg-zinc-900/40 p-3 rounded-lg border border-zinc-100 dark:border-zinc-900 text-xs space-y-2">
                                    <div class="flex justify-between items-center font-semibold border-b border-zinc-200 dark:border-zinc-800 pb-1.5">
                                        <span class="text-zinc-700 dark:text-zinc-300">Commessa: <span class="text-zinc-900 dark:text-white font-bold">{{ act.progetto?.nome_progetto || 'N/D' }}</span></span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 text-zinc-600 dark:text-zinc-400">
                                        <div><strong>Ore Spese:</strong> <span class="text-zinc-900 dark:text-white font-medium">{{ formatDecimalToHoursAndMinutes(act.ore_lavorate) }}</span></div>
                                        <div v-if="act.sede"><strong>Sede:</strong> <span class="text-zinc-900 dark:text-white font-medium">{{ act.sede }}</span></div>
                                    </div>
                                    <div v-if="act.note" class="mt-2 p-2 bg-amber-50/40 border border-amber-100 dark:bg-amber-950/10 dark:border-amber-900/40 rounded text-zinc-700 dark:text-zinc-300">
                                        <p class="m-0 leading-relaxed text-xs">{{ act.note }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <template #footer>
                <Button label="Chiudi" @click="closeModal" class="p-button-secondary p-button-sm text-xs rounded-lg px-4" />
            </template>
        </Dialog>

        <Dialog v-model:visible="localEditModalVisible" header="✏️ Rettifica Attività Giornaliera" modal class="w-11/12 md:w-5/12 rounded-xl">
            <div class="space-y-4 pt-2 text-xs">
                <div>
                    <label class="block font-semibold mb-1 text-zinc-500">Cliente / Azienda</label>
                    <Dropdown v-model="editingTask.cliente_id" :options="clientiList" optionLabel="nome" optionValue="id" placeholder="Seleziona Cliente" class="w-full text-xs" />
                </div>
                <div>
                    <label class="block font-semibold mb-1 text-zinc-500">Commessa / Progetto</label>
                    <Dropdown v-model="editingTask.progetto_id" :options="commesseFiltrate" optionLabel="nome_progetto" optionValue="id" placeholder="Seleziona Progetto" class="w-full text-xs" :disabled="!editingTask.cliente_id" />
                </div>
                <div>
                    <label class="block font-semibold mb-1 text-zinc-500">Ore Lavorate (Decimali)</label>
                    <InputText v-model="editingTask.ore_lavorate" type="number" step="0.25" class="w-full" placeholder="Es: 1.5 per 1 ora e 30" />
                </div>
                <div>
                    <label class="block font-semibold mb-1 text-zinc-500">Note e Descrizione</label>
                    <Textarea v-model="editingTask.note" rows="3" autoResize class="w-full" placeholder="Cosa hai sviluppato o svolto..." />
                </div>
            </div>
            <template #footer>
                <Button label="Annulla" class="p-button-text p-button-secondary p-button-sm rounded-lg" @click="localEditModalVisible = false" />
                <Button label="Salva Modifiche" class="p-button-success p-button-sm rounded-lg shadow-sm" @click="emit('save-edit')" />
            </template>
        </Dialog>
    </div>
</template>