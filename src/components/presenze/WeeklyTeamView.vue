<script setup>
import { ref, onMounted, computed, watch } from 'vue';
import Card from 'primevue/card';
import axios from 'axios';
import Dialog from 'primevue/dialog';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import DatePicker from 'primevue/datepicker'; // 🚀 IMPORTATO IL DATEPICKER UNIFICATO

// Lista dei dipendenti
const employees = ref([]);
// Campo di ricerca per filtrare i dipendenti
const searchQuery = ref('');
// Oggetto Date reattivo per il selettore (inizializzato a oggi)
const selectedDate = ref(new Date());
// Presenze reali dal Database. { user_id: { 'YYYY-MM-DD': [ ...array_attivita ] } }
const weeklyPresences = ref({});
// Timbrature reali della dashboard. { user_id: { 'YYYY-MM-DD': { entrata: '...', uscita: '...' } } }
const clockTimes = ref({});

// 🚀 HELPER: Converte una stringa oraria nel fuso italiano locale se completa, altrimenti la pulisce
const formatTimeToItaly = (timeStr, dateStr) => {
    if (!timeStr || timeStr === '--:--:--' || timeStr === 'In corso') return timeStr;
    try {
        const baseDate = dateStr ? dateStr : new Date().toISOString().split('T')[0];
        const dateObj = new Date(`${baseDate}T${timeStr.split('.')[0]}Z`);
        
        if (isNaN(dateObj.getTime())) {
            return timeStr.substring(0, 5);
        }
        
        return dateObj.toLocaleTimeString('it-IT', { 
            hour: '2-digit', 
            minute: '2-digit', 
            timeZone: 'Europe/Rome' 
        });
    } catch (e) {
        return timeStr.substring(0, 5); 
    }
};

const fetchEmployees = async () => {    
    try {
        const response = await axios.get('http://localhost:8080/users', { withCredentials: true });
        employees.value = response.data;
    } catch (error) {
        console.error('Errore nel caricamento dei dipendenti:', error);
    }   
};

// --- CARICA ATTIVITÀ E TIMBRATURE DELLA SETTIMANA ---
const fetchWeeklyPresencesFromDb = async () => {
    if (daysOfWeek.value.length === 0) return;
    
    const startDate = daysOfWeek.value[0].date;
    const endDate = daysOfWeek.value[daysOfWeek.value.length - 1].date;

    try {
        const response = await axios.get(`http://localhost:8080/api/attivita-progetti/range`, {
            params: { start: startDate, end: endDate },
            withCredentials: true
        });

        const dataMap = {};
        response.data.forEach(presence => {
            const userId = presence.user_id;
            const dateStr = presence.giorno;

            if (!dataMap[userId]) dataMap[userId] = {};
            if (!dataMap[userId][dateStr]) dataMap[userId][dateStr] = [];
            dataMap[userId][dateStr].push(presence);
        });
        weeklyPresences.value = dataMap;

        const timeMap = {};
        response.data.forEach(presence => {
            const userId = presence.user_id;
            const dateStr = presence.giorno;
            if (!timeMap[userId]) timeMap[userId] = {};
            
            if (!timeMap[userId][dateStr]) {
                timeMap[userId][dateStr] = {
                    entrata: presence.orario_entrata ? formatTimeToItaly(presence.orario_entrata, dateStr) : '--:--:--',
                    uscita: presence.orario_uscita 
                        ? formatTimeToItaly(presence.orario_uscita, dateStr) 
                        : (presence.orario_entrata ? 'In corso' : null)
                };
            }
        });
        clockTimes.value = timeMap;

    } catch (error) {
        console.error('Errore nel recupero delle presenze dal database:', error);
        weeklyPresences.value = {};
    }
};

const weekOffset = ref(0);
const daysOfWeek = ref([]);

// Verificatori dinamici di stato data per le colonne della tabella
const isToday = (dateStr) => {
    return dateStr === new Date().toLocaleDateString('sv-SE');
};

const isSelectedDay = (dateStr) => {
    if (!selectedDate.value) return false;
    return dateStr === selectedDate.value.toLocaleDateString('sv-SE');
};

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
    await fetchWeeklyPresencesFromDb();
};

const previousWeek = () => { weekOffset.value--; generateDaysOfWeek(); };
const nextWeek = () => { weekOffset.value++; generateDaysOfWeek(); };

// 🚀 RESET ORIENTATO AD OGGI COMPLETO
const resetToCurrentWeek = () => {
    weekOffset.value = 0;
    selectedDate.value = new Date(); // Forza il calendario a reimpostarsi ad oggi
    generateDaysOfWeek();
};

// 🚀 REGOLATORE AUTOMATICO DELLA SETTIMANA SULLA DATA SCELTA DAL CALENDARIO
watch(selectedDate, (newDate) => {
    if (!newDate) return;
    
    const oggi = new Date();
    oggi.setHours(0,0,0,0);
    const dayOggi = oggi.getDay();
    const distToMonOggi = dayOggi === 0 ? 6 : dayOggi - 1;
    const lunediOggi = new Date(oggi);
    lunediOggi.setDate(oggi.getDate() - distToMonOggi);

    const scelta = new Date(newDate);
    scelta.setHours(0,0,0,0);
    const dayScelta = scelta.getDay();
    const distToMonScelta = dayScelta === 0 ? 6 : dayScelta - 1;
    const lunediScelta = new Date(scelta);
    lunediScelta.setDate(scelta.getDate() - distToMonScelta);

    const diffTempo = lunediScelta.getTime() - lunediOggi.getTime();
    const diffSettimane = Math.round(diffTempo / (1000 * 60 * 60 * 24 * 7));

    if (weekOffset.value !== diffSettimane) {
        weekOffset.value = diffSettimane;
    }
    generateDaysOfWeek();
}, { immediate: true });

onMounted(async () => {
    await fetchEmployees();
    await generateDaysOfWeek();
});

// Modal dettagli presenza
const isModalVisible = ref(false);
const selectedEmployee = ref(null);
const selectedDay = ref(null);
const dayActivities = ref([]); 
const activeClientIndex = ref(null);

const openModal = (employee, day, activities) => {
    selectedEmployee.value = employee;
    selectedDay.value = day;
    dayActivities.value = activities || [];
    activeClientIndex.value = null; 
    isModalVisible.value = true;
};

// Filtro computato dei dipendenti
const filteredTeamRows = computed(() => {
    const q = (searchQuery.value || '').toLowerCase().trim();
    if (!q) return employees.value || [];

    return (employees.value || []).filter(emp => {
        const parts = [];
        if (emp.nome) parts.push(String(emp.nome));
        if (emp.cognome) parts.push(String(emp.cognome));
        if (emp.username) parts.push(String(emp.username));
        return parts.join(' ').toLowerCase().includes(q);
    });
});

const closeModal = () => {
    isModalVisible.value = false;
    selectedDay.value = null;
    dayActivities.value = [];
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
    if (!selectedEmployee.value || !selectedDay.value) return null;
    
    const record = clockTimes.value[selectedEmployee.value.id]?.[selectedDay.value.date];
    if (!record || !record.entrata || !record.uscita || record.uscita === 'In corso' || record.entrata === '--:--:--') {
        return null;
    }

    try {
        const [hIn, mIn] = record.entrata.split(':').map(Number);
        const [hOut, mOut] = record.uscita.split(':').map(Number);
        const diffMs = new Date(2000, 0, 1, hOut, mOut) - new Date(2000, 0, 1, hIn, mIn);
        return diffMs < 0 ? '0.00' : (diffMs / 3600000).toFixed(2);
    } catch (e) {
        console.error("Errore nel calcolo delle ore effettive:", e);
        return null;
    }
});

const formatDecimalToHoursAndMinutes = (decimalValue) => {
    if (!decimalValue || isNaN(decimalValue)) return '0 min';
    const totalMinutes = Math.round(parseFloat(decimalValue) * 60);
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;
    if (hours === 0) return `${minutes} min`;
    else if (minutes === 0) return `${hours} ore`;
    else return `${hours} ore e ${minutes} min`;
};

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
    <Card class="border border-zinc-200 dark:border-zinc-800 shadow-sm rounded-2xl overflow-hidden">
        <template #title>
            <div class="text-zinc-800 dark:text-zinc-200 text-base md:text-lg font-bold flex items-center gap-2 border-b border-zinc-100 dark:border-zinc-800 pb-3">
                <i class="pi pi-calendar-plus text-emerald-500"></i>
                Registro Presenze - Vista Team Settimanale
            </div>
        </template>
        
        <template #content>
            <div class="space-y-4">
                
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between bg-zinc-50 dark:bg-zinc-900/60 border border-zinc-200/80 dark:border-zinc-800 p-3 rounded-xl gap-3">
                    <div class="flex items-center gap-2">
                        <Button 
                            icon="pi pi-chevron-left" 
                            label="Prec." 
                            class="p-button-outlined p-button-secondary p-button-sm text-xs font-semibold rounded-lg" 
                            @click="previousWeek" 
                        />
                        <Button 
                            v-if="weekOffset !== 0" 
                            label="Corrente" 
                            icon="pi pi-calendar"
                            class="p-button-outlined p-button-secondary p-button-sm text-xs font-semibold rounded-lg" 
                            @click="resetToCurrentWeek" 
                        />
                        <Button 
                            label="Succ." 
                            icon="pi pi-chevron-right" 
                            iconPos="right"
                            class="p-button-outlined p-button-secondary p-button-sm text-xs font-semibold rounded-lg" 
                            @click="nextWeek" 
                        />
                    </div>
                    <Tag 
                        :value="weekOffset === 0 ? 'Settimana Attuale' : `Distanza: ${weekOffset > 0 ? '+' : ''}${weekOffset} Settimane`" 
                        severity="info" 
                        class="text-xs px-3 py-1 font-mono tracking-wide rounded-md w-fit" 
                    />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="flex items-center bg-white border border-zinc-200 rounded-xl px-3 py-2 shadow-sm dark:bg-zinc-950 dark:border-zinc-800 focus-within:border-emerald-500/60 transition duration-150">
                        <i class="pi pi-search text-zinc-400 mr-2 text-sm"></i>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cerca dipendente per nome, cognome o id..."
                            class="outline-none text-xs md:text-sm text-zinc-700 dark:text-zinc-100 bg-transparent w-full"
                        />
                    </div>

                    <div class="flex items-center gap-2 bg-white dark:bg-zinc-800 px-3 py-1.5 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm relative">
                        <span class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider whitespace-nowrap">Seleziona Data:</span>
                        <DatePicker 
                            v-model="selectedDate"
                            dateFormat="dd/mm/yy"
                            showIcon
                            iconDisplay="button"
                            class="text-xs font-semibold flex-1"
                        />
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-800 shadow-sm">
                    <table class="w-full border-collapse bg-white dark:bg-zinc-950 text-xs md:text-sm text-left">
                        <thead>
                            <tr class="border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/60">
                                <th class="px-4 py-3 font-bold text-zinc-700 dark:text-zinc-200">Dipendente</th>
                                <th 
                                    v-for="day in daysOfWeek" 
                                    :key="day.date" 
                                    :class="[
                                        'px-3 py-3 text-center font-bold min-w-[95px] transition-all duration-200',
                                        isSelectedDay(day.date) ? 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-x border-blue-200/50' : 'text-zinc-700 dark:text-zinc-200',
                                        isToday(day.date) ? 'ring-1 ring-emerald-500/30' : ''
                                    ]"
                                >
                                    <span :class="[
                                        'block uppercase text-[10px] tracking-wider font-black',
                                        isToday(day.date) ? 'text-emerald-500' : (isSelectedDay(day.date) ? 'text-blue-500' : 'text-zinc-400')
                                    ]">
                                        {{ day.name.substring(0, 3) }} {{ isToday(day.date) ? '(Oggi)' : '' }}
                                    </span>
                                    <span class="text-[11px] font-mono block mt-0.5" :class="isSelectedDay(day.date) ? 'text-blue-500' : 'text-zinc-500 dark:text-zinc-400'">
                                        {{ day.dataIta.split('/').slice(0,2).join('/') }}
                                    </span> 
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-900">
                            <tr v-for="employee in filteredTeamRows" :key="employee.id" class="hover:bg-zinc-50/40 dark:hover:bg-zinc-900/20 transition duration-150">
                                <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100 bg-zinc-50/20 dark:bg-zinc-950/20">
                                    {{ employee.nome && employee.cognome ? `${employee.nome} ${employee.cognome}` : employee.username }}
                                </td>
                                <td 
                                    v-for="day in daysOfWeek" 
                                    :key="`${employee.id}-${day.date}`" 
                                    :class="[
                                        'px-3 py-2.5 text-center transition-all duration-200',
                                        isSelectedDay(day.date) ? 'bg-blue-50/20 dark:bg-blue-950/10 border-x border-blue-100/40' : ''
                                    ]"
                                >
                                    <div class="flex justify-center items-center">
                                        <template v-if="weeklyPresences[employee.id]?.[day.date] && weeklyPresences[employee.id][day.date].length > 0">
                                            <div 
                                                @click="openModal(employee, day, weeklyPresences[employee.id][day.date])"
                                                :class="[
                                                    'px-2 h-8 w-11 flex items-center justify-center rounded-lg font-black text-xs uppercase transition-all duration-150 shadow-sm cursor-pointer hover:scale-110 relative',
                                                    getStatusClass(weeklyPresences[employee.id][day.date][0].tipo),
                                                    isSelectedDay(day.date) ? 'ring-2 ring-blue-500/50 scale-105' : ''
                                                ]"
                                            >
                                                {{ weeklyPresences[employee.id][day.date][0].tipo }}
                                                <span v-if="weeklyPresences[employee.id][day.date].length > 1" class="absolute -top-1.5 -right-1.5 text-[8px] bg-zinc-900 text-white dark:bg-white dark:text-zinc-900 w-4 h-4 rounded-full flex items-center justify-center font-bold border border-white dark:border-zinc-950 shadow">
                                                    +{{ weeklyPresences[employee.id][day.date].length - 1 }}
                                                </span>
                                            </div>
                                        </template>
                                        <div v-else class="w-11 h-8 flex items-center justify-center rounded-lg opacity-25 border border-dashed border-zinc-300 dark:border-zinc-700 text-zinc-400 select-none">-</div>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredTeamRows.length === 0">
                                <td :colspan="daysOfWeek.length + 1" class="p-8 text-center text-xs italic text-zinc-400 bg-zinc-50/30">
                                    Nessun dipendente corrisponde ai criteri di ricerca inseriti.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>
        </template>
    </Card>

    <Dialog v-model:visible="isModalVisible" header="👁️ Dettaglio Giornaliero & Commesse" modal class="w-11/12 md:w-6/12 lg:w-5/12 rounded-2xl">
        <div v-if="selectedEmployee && selectedDay" class="space-y-4 mt-1">
            
            <div class="flex flex-col justify-between items-start bg-zinc-50 border border-zinc-200 p-4 rounded-xl shadow-sm dark:bg-zinc-900 dark:border-zinc-800 gap-3">
                <div>
                    <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100 m-0">
                        {{ selectedEmployee.nome && selectedEmployee.cognome ? `${selectedEmployee.nome} ${selectedEmployee.cognome}` : selectedEmployee.username }}
                    </h3>
                    <p class="text-xs text-zinc-400 m-0 mt-0.5">{{ selectedDay.label }}</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-4 text-left w-full border-t border-zinc-200 dark:border-zinc-800 pt-3">
                    <div class="flex-1">
                        <span class="text-[10px] text-zinc-400 block font-bold uppercase tracking-wider">Ore Dichiarate (Task)</span>
                        <span class="text-base font-black text-emerald-500">
                            {{ formatDecimalToHoursAndMinutes(totalHoursDeclared) }}
                        </span>
                    </div>
                    <div class="flex-1 border-l-0 sm:border-l border-zinc-200 dark:border-zinc-800 sm:pl-4">
                        <span class="text-[10px] text-zinc-400 block font-bold uppercase tracking-wider">Presenza Effettiva (Cartellino)</span>
                        <span class="text-base font-black text-blue-500">
                            {{ totalPresenceHours ? formatDecimalToHoursAndMinutes(totalPresenceHours) : 'Turno Aperto' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-50 dark:bg-zinc-900 text-zinc-800 dark:text-zinc-100 p-4 rounded-xl shadow-sm space-y-2 border border-zinc-200 dark:border-zinc-800">
                <h4 class="text-[10px] font-bold text-zinc-400 dark:text-zinc-500 uppercase tracking-wider m-0 flex items-center gap-1.5">
                    <i class="pi pi-clock text-blue-500 dark:text-blue-400 text-xs"></i> Orari Rilevati da Dashboard (Cartellino)
                </h4>
                <div class="grid grid-cols-2 gap-4 text-xs pt-1">
                    <div>
                        <span class="text-zinc-400 dark:text-zinc-500 text-[11px] block font-medium mb-0.5">Ora Ingresso:</span>
                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 text-sm flex items-center gap-1">
                            <i class="pi pi-sign-in text-xs text-emerald-500"></i>
                            {{ clockTimes[selectedEmployee.id]?.[selectedDay.date]?.entrata || '--:--:--' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-zinc-400 dark:text-zinc-500 text-[11px] block font-medium mb-0.5">Ora Uscita:</span>
                        <span v-if="clockTimes[selectedEmployee.id]?.[selectedDay.date]?.uscita && clockTimes[selectedEmployee.id]?.[selectedDay.date]?.uscita !== 'In corso'" 
                            class="font-mono font-bold text-rose-600 dark:text-rose-400 text-sm flex items-center gap-1">
                            <i class="pi pi-sign-out text-xs text-rose-500"></i>
                            {{ clockTimes[selectedEmployee.id]?.[selectedDay.date]?.uscita }}
                        </span>
                        <span v-else class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 mt-1 animate-pulse">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 dark:bg-amber-400"></span> In corso...
                        </span>
                    </div>
                </div>
            </div>

            <div class="space-y-2">
                <h4 class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider m-0">Seleziona Cliente per vedere le attività:</h4>
                <div class="flex flex-col gap-2">
                    <div v-for="(attivitaList, clientName, index) in groupedActivitiesByClient" :key="clientName" class="border border-zinc-200 dark:border-zinc-800 rounded-xl overflow-hidden shadow-sm">
                        <div @click="activeClientIndex = activeClientIndex === index ? null : index" class="bg-zinc-100/70 dark:bg-zinc-900 p-3 flex justify-between items-center cursor-pointer hover:bg-zinc-100 dark:hover:bg-zinc-850/80 transition">
                            <div class="flex items-center gap-2">
                                <i class="pi text-sm" :class="activeClientIndex === index ? 'pi-chevron-down text-emerald-500' : 'pi-chevron-right text-zinc-400'"></i>
                                <span class="font-bold text-xs md:text-sm text-zinc-800 dark:text-zinc-200">{{ clientName }}</span>
                            </div>
                            <Tag severity="info" :value="`${attivitaList.length} task`" class="text-xs" />
                        </div>

                        <div v-if="activeClientIndex === index" class="p-3 bg-white dark:bg-zinc-950 space-y-3 border-t border-zinc-100 dark:border-zinc-900">
                            <div v-for="act in attivitaList" :key="act.id" class="bg-zinc-50 dark:bg-zinc-900/40 p-3 rounded-lg border border-zinc-100 dark:border-zinc-900 text-xs space-y-2">
                                <div class="flex justify-between items-center font-semibold border-b border-zinc-200 dark:border-zinc-800 pb-1.5">
                                    <span class="text-zinc-700 dark:text-zinc-300">
                                        Commessa: <span class="text-zinc-900 dark:text-white font-bold">{{ act.progetto?.nome_progetto || 'N/D' }}</span>
                                    </span>
                                    <span class="text-blue-500 font-mono">#{{ act.progetto_id || 'N/D' }}</span>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-zinc-600 dark:text-zinc-400">
                                    <div><strong>Ore Spese:</strong> <span class="text-zinc-900 dark:text-white font-medium">{{ formatDecimalToHoursAndMinutes(act.ore_lavorate) }}</span></div>
                                    <div v-if="act.sede"><strong>Sede:</strong> <span class="text-zinc-900 dark:text-white font-medium">{{ act.sede }}</span></div>
                                </div>
                                <div v-if="act.note" class="mt-2 p-2 bg-amber-50/40 border border-amber-100 dark:bg-amber-950/10 dark:border-amber-900/40 rounded text-zinc-700 dark:text-zinc-300">
                                    <span class="block font-bold text-[9px] text-amber-600 uppercase mb-0.5">Cosa è stato fatto:</span>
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
</template>