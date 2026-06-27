<script setup>
import { ref, onMounted, computed, watch, nextTick } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import Dialog from 'primevue/dialog';

// 🚀 SOTTO-COMPONENTI ATOMICI ESTERNALIZZATI
import TerminalinoPresenze from '../components/dashboard/TerminalinoPresenze.vue';
import TaskCalendario from '../components/dashboard/TaskCalendario.vue';
import StoricoPresenze from '../components/dashboard/StoricoPresenze.vue';
import ResocontoStatistiche from '../components/dashboard/ResocontoStatistiche.vue';

// --- 1. VARIABILI REATTIVE ---
const presenzeList = ref([]);   
const searchQuery = ref('');     
const todayTasks = ref([]);
const selectedTaskDate = ref(new Date());
const isEditModalVisible = ref(false);
const editingTask = ref({});
const clientiList = ref([]);
const commesseFiltrate = ref([]);
const currentMonthTasks = ref([]);
const selectedClientForAnalysis = ref(null);
const isTaskModalVisible = ref(false);
const isStoricoModalVisible = ref(false);
const isStatisticheModalVisible = ref(false);
const currentUser = ref(null); // 🚀 INIZIALIZZATO PER PASSARE I DATI ANAGRAFICI AI REPORT

// SELETTORE DEL MESE DINAMICO
const selectedPeriod = ref(null);
const periodOptions = ref([]);

const router = useRouter();

// Genera la lista degli ultimi 12 mesi a ritroso nel dropdown
const generatePeriodOptions = () => {
    const options = [];
    const intentDate = new Date();
    
    for (let i = 0; i < 12; i++) {
        const d = new Date(intentDate.getFullYear(), intentDate.getMonth() - i, 1);
        const label = d.toLocaleString('it-IT', { month: 'long', year: 'numeric' });
        const value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
        
        options.push({ label: label.charAt(0).toUpperCase() + label.slice(1), value });
    }
    periodOptions.value = options;
    selectedPeriod.value = options[0].value; // Default: mese corrente
};

// --- CONVERSIONE ORE DECIMALI IN STRINGA LEGGIBILE ---
const formatDecimalToHoursAndMinutes = (decimalValue) => {
    if (!decimalValue || isNaN(decimalValue)) return '0 min';
    const totalMinutes = Math.round(parseFloat(decimalValue) * 60);
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;

    if (hours === 0) return `${minutes} min`;
    else if (minutes === 0) return `${hours} ore`;
    else return `${hours} ore e ${minutes} min`;
};

// --- FORMATTAZIONE DATA E ORA ---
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

// --- 2. FUNZIONI BACKEND ---
// 🚀 SINCRONIZZATO: Ora popola l'oggetto anagrafico currentUser reale per i PDF
const fetchMe = async () => {
    try {
        const response = await axios.get('http://localhost:8080/api/profilo', { withCredentials: true });
        currentUser.value = response.data;
    } catch (error) {
        console.error('Errore nel recupero profilo corrente:', error);
    }
};

const fetchPresenze = async () => {
    try {
        const response = await axios.get('http://localhost:8080/attendance/list', { withCredentials: true });
        presenzeList.value = response.data;
    } catch (error) {
        console.error('Errore nel caricamento presenze:', error);
        if (error.response && error.response.status === 401) {
            localStorage.clear();
            router.push('/login');
        }
    }
};

const clockIn = async () => {
    try {
        const response = await axios.post('http://localhost:8080/attendance/clock-in', {}, { withCredentials: true });
        if (response.data.success) {
            presenzeList.value.unshift(response.data.data);
            await fetchTodayTasks();
        } else {
            alert(response.data.message);
        }
    } catch (error) {
        console.error('Errore entrata:', error);
    }
};

const clockOut = async () => {
    try {
        const response = await axios.post('http://localhost:8080/attendance/clock-out', {}, { withCredentials: true });
        if (response.data.success) {
            await fetchPresenze(); 
        } else {
            alert(response.data.message);
        }
    } catch (error) {
        console.error('Errore uscita:', error);
    }
};

const fetchTodayTasks = async () => {
    const oggi = new Date().toLocaleDateString('sv-SE', { timeZone: 'Europe/Rome' }); 
    try {
        const response = await axios.get('http://localhost:8080/api/attivita-progetti/range', {
            params: { start: oggi, end: oggi },
            withCredentials: true
        });
        todayTasks.value = response.data;
    } catch (error) {
        console.error('Errore caricamento task di oggi:', error);
    }
};

const fetchTasksForSelectedPeriod = async (periodStr) => {
    if (!periodStr) return;
    const [year, month] = periodStr.split('-');
    const firstDay = `${year}-${month}-01`;
    const lastDay = new Date(year, month, 0).toLocaleDateString('sv-SE', { timeZone: 'Europe/Rome' });

    try {
        const response = await axios.get('http://localhost:8080/api/attivita-progetti/range', {
            params: { start: firstDay, end: lastDay },
            withCredentials: true
        });
        currentMonthTasks.value = response.data;
    } catch (error) {
        console.error('Errore caricamento task del periodo selezionato:', error);
    }
};

const loadFormData = async () => {
    try {
        const response = await axios.get('http://localhost:8080/api/form-data', { withCredentials: true });
        clientiList.value = response.data.clienti || [];
    } catch (error) {
        console.error("Errore recupero anagrafiche:", error);
    }
};

const loadCommesse = async (clienteId) => {
    if (!clienteId) {
        commesseFiltrate.value = [];
        return;
    }
    try {
        // Interroghiamo l'endpoint del cliente per estrapolare le sue commesse reali
        const response = await axios.get(`http://localhost:8080/api/clienti/${clienteId}`, { withCredentials: true });
        
        if (response.data && Array.isArray(response.data.progetti)) {
            // 🚀 FILTRO DI SICUREZZA ASSOLUTO: Carica nel dropdown SOLO le commesse attive!
            // Qualsiasi progetto salvato come CHIUSA (attivo === 0) viene tagliato fuori automaticamente.
            commesseFiltrate.value = response.data.progetti.filter(p => p.attivo === 1 || p.attivo === true);
        } else {
            commesseFiltrate.value = [];
        }
    } catch (error) {
        console.error("Errore nel filtraggio delle commesse attive:", error);
        commesseFiltrate.value = [];
    }
};

const openEditModal = async (task) => {
    editingTask.value = { ...task }; 
    await loadCommesse(task.cliente_id);
    isEditModalVisible.value = true;
};

watch(() => editingTask.value.cliente_id, (newVal, oldVal) => {
    if (newVal && oldVal !== undefined && newVal !== oldVal) {
        editingTask.value.progetto_id = null; 
        loadCommesse(newVal);
    }
});

watch(selectedPeriod, (newPeriod) => {
    fetchTasksForSelectedPeriod(newPeriod);
});

watch(selectedTaskDate, (newDate) => {
    if (!newDate) return;
    const yyyy = newDate.getFullYear();
    const mm = String(newDate.getMonth() + 1).padStart(2, '0');
    const dd = String(newDate.getDate()).padStart(2, '0');
    const targetDateStr = `${yyyy}-${mm}-${dd}`;

    axios.get('http://localhost:8080/api/attivita-progetti/range', {
        params: { start: targetDateStr, end: targetDateStr },
        withCredentials: true
    }).then(response => {
        todayTasks.value = response.data;
    }).catch(err => console.error("Errore cambio data calendario:", err));
});

const saveEditTask = async () => {
    try {
        await axios.put(`http://localhost:8080/api/attivita-progetti/${editingTask.value.id}`, editingTask.value, { withCredentials: true });
        isEditModalVisible.value = false;

        if (selectedTaskDate.value) {
            const yyyy = selectedTaskDate.value.getFullYear();
            const mm = String(selectedTaskDate.value.getMonth() + 1).padStart(2, '0');
            const dd = String(selectedTaskDate.value.getDate()).padStart(2, '0');
            const targetDateStr = `${yyyy}-${mm}-${dd}`;

            const response = await axios.get('http://localhost:8080/api/attivita-progetti/range', {
                params: { start: targetDateStr, end: targetDateStr },
                withCredentials: true
            });
            todayTasks.value = response.data;
        } else {
            await fetchTodayTasks();
        }

        if (selectedPeriod.value) await fetchTasksForSelectedPeriod(selectedPeriod.value);
    } catch (e) {
        alert("Si è verificato un errore durante il salvataggio.");
    }
};

const deleteTask = async (id) => {
    if (!confirm('Sei sicuro di voler eliminare permanentemente questa attività?')) return;
    try {
        await axios.delete(`http://localhost:8080/api/attivita-progetti/${id}`, { withCredentials: true });
        await fetchTodayTasks(); 
        if (selectedPeriod.value) await fetchTasksForSelectedPeriod(selectedPeriod.value);
    } catch (e) {
        alert("Errore durante l'eliminazione.");
    }
};

const handleOpenTaskEditorFromHistory = (targetDate) => {
    selectedTaskDate.value = targetDate;
    isTaskModalVisible.value = true;
    isStoricoModalVisible.value = false;
};

// --- 3. LOGICA DI CONTROLLO (Computed) ---
const giaEntrato = computed(() => {
    const oggi = new Date().toLocaleDateString('sv-SE', { timeZone: 'Europe/Rome' });
    return presenzeList.value.some(p => p.giorno === oggi);
});

const giaUscito = computed(() => {
    const oggi = new Date().toLocaleDateString('sv-SE', { timeZone: 'Europe/Rome' });
    const recordOggi = presenzeList.value.find(p => p.giorno === oggi);
    return !!(recordOggi && recordOggi.uscita !== null && recordOggi.uscita !== undefined);
});

const filteredPresenze = computed(() => {
    if (!searchQuery.value) return presenzeList.value;
    return presenzeList.value.filter(p => p.giorno.includes(searchQuery.value));
});

const ultimaPresenza = computed(() => {
    if (presenzeList.value.length === 0) return 'Nessuna attività registrata';
    return formatDateIta(presenzeList.value[0].giorno) + ' - ' + formatTimeIta(presenzeList.value[0].entrata, presenzeList.value[0].giorno);
});

const groupedTodayTasks = computed(() => {
    const groups = {};
    todayTasks.value.forEach(act => {
        const clientName = act.cliente?.nome || 'Attività Varie / Interne';
        if (!groups[clientName]) groups[clientName] = [];
        groups[clientName].push(act);
    });
    return groups;
});

const totalTodayHours = computed(() => {
    const sum = todayTasks.value.reduce((acc, t) => acc + parseFloat(t.ore_lavorate || 0), 0);
    return formatDecimalToHoursAndMinutes(sum);
});

const selectedPeriodLabel = computed(() => {
    const found = periodOptions.value.find(o => o.value === selectedPeriod.value);
    return found ? found.label : '';
});

const selectedTaskDateLabel = computed(() => {
    if (!selectedTaskDate.value) return '';
    return selectedTaskDate.value.toLocaleDateString('it-IT', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
});

const totalWorkingDaysSelectedMonth = computed(() => {
    const prefix = selectedPeriod.value;
    const uniqueDays = new Set();
    presenzeList.value.forEach(p => {
        if (p.giorno && p.giorno.startsWith(prefix)) {
            uniqueDays.add(p.giorno);
        }
    });
    return uniqueDays.size;
});

const totalActualCartellinoHours = computed(() => {
    const periodPrefix = selectedPeriod.value;
    let sum = 0;
    presenzeList.value.forEach(p => {
        if (p && p.giorno && p.giorno.startsWith(periodPrefix)) {
            if (p.entrata && p.uscita && p.uscita !== 'In corso') {
                const [hIn, mIn, sIn] = p.entrata.split(':').map(Number);
                const [hOut, mOut, sOut] = p.uscita.split(':').map(Number);
                const dateIn = new Date(2000, 0, 1, hIn, mIn, sIn || 0);
                const dateOut = new Date(2000, 0, 1, hOut, mOut, sOut || 0);
                let diff = (dateOut - dateIn) / (1000 * 60 * 60);
                if (diff < 0) diff += 24; 
                sum += diff;
            }
        }
    });
    return sum;
});

const totalDeclaredTasksHours = computed(() => {
    return reportTableData.value.reduce((acc, r) => acc + r.ore, 0);
});

const reportTableData = computed(() => {
    const reportMap = {};
    if (Array.isArray(currentMonthTasks.value)) {
        currentMonthTasks.value.forEach(t => {
            if (t) {
                const cName = t.cliente?.nome || 'Varie / Interne';
                if (!reportMap[cName]) {
                    reportMap[cName] = { cliente: cName, ore: 0 };
                }
                reportMap[cName].ore += parseFloat(t.ore_lavorate || 0);
            }
        });
    }
    return Object.values(reportMap).sort((a, b) => a.cliente.localeCompare(b.cliente));
});

const clientCommesseData = computed(() => {
    const projects = {};
    if (!selectedClientForAnalysis.value || !Array.isArray(currentMonthTasks.value)) {
        return { labels: [], datasets: [] };
    }

    currentMonthTasks.value.forEach(t => {
        if (t && t.cliente_id === selectedClientForAnalysis.value) {
            const projectName = t.progetto?.nome_progetto || `Commessa #${t.progetto_id}`;
            if (!projects[projectName]) projects[projectName] = 0;
            projects[projectName] += parseFloat(t.ore_lavorate || 0);
        }
    });

    const labels = Object.keys(projects);
    const data = Object.values(projects).map(v => v.toFixed(2));

    return {
        labels,
        datasets: [{
            label: 'Ore Rendicontate su Commessa',
            backgroundColor: '#8b5cf6', 
            borderRadius: 6,
            data
        }]
    };
});

const totalHoursForSelectedClient = computed(() => {
    if (!selectedClientForAnalysis.value || !Array.isArray(currentMonthTasks.value)) return 0;
    return currentMonthTasks.value
        .filter(t => t.cliente_id === selectedClientForAnalysis.value)
        .reduce((acc, t) => acc + parseFloat(t.ore_lavorate || 0), 0);
});

const barChartData = computed(() => {
    const periodPrefix = selectedPeriod.value;
    const actualMap = new Map();
    const taskMap = new Map();

    presenzeList.value.forEach(p => {
        if (p?.giorno?.startsWith(periodPrefix) && p.entrata && p.uscita && p.uscita !== 'In corso') {
            const [hIn, mIn, sIn] = p.entrata.split(':').map(Number);
            const [hOut, mOut, sOut] = p.uscita.split(':').map(Number);
            let diff = (new Date(2000, 0, 1, hOut, mOut, sOut || 0) - new Date(2000, 0, 1, hIn, mIn, sIn || 0)) / 3600000;
            if (diff < 0) diff += 24;
            actualMap.set(p.giorno, parseFloat(diff.toFixed(2)));
        }
    });

    currentMonthTasks.value.forEach(t => {
        if (t?.giorno?.startsWith(periodPrefix)) {
            taskMap.set(t.giorno, (taskMap.get(t.giorno) || 0) + parseFloat(t.ore_lavorate || 0));
        }
    });

    const labels = Array.from(new Set([...actualMap.keys(), ...taskMap.keys()])).sort();
    return {
        labels,
        datasets: [
            {
                label: 'Ore Cartellino',
                backgroundColor: '#2563eb',
                data: labels.map(label => actualMap.get(label) || 0)
            },
            {
                label: 'Ore Task',
                backgroundColor: '#14b8a6',
                data: labels.map(label => taskMap.get(label) || 0)
            }
        ]
    };
});

const barChartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                font: { size: 11 },
                boxWidth: 10
            }
        },
        tooltip: {
            callbacks: {
                label: (context) => `${context.dataset.label}: ${context.parsed.y ?? context.parsed} h`
            }
        }
    },
    scales: {
        x: {
            ticks: { font: { size: 11 } },
            grid: { display: false }
        },
        y: {
            beginAtZero: true,
            ticks: {
                font: { size: 11 },
                callback: value => `${value}h`
            }
        }
    }
}));

const pieChartData = computed(() => {
    const clientMap = {};
    currentMonthTasks.value.forEach(t => {
        const label = t?.cliente?.nome || 'Varie / Interne';
        clientMap[label] = (clientMap[label] || 0) + parseFloat(t.ore_lavorate || 0);
    });
    const labels = Object.keys(clientMap);
    return {
        labels,
        datasets: [
            {
                label: 'Ore per Cliente',
                backgroundColor: ['#8b5cf6', '#f97316', '#22c55e', '#ec4899', '#0ea5e9', '#f59e0b', '#10b981'].slice(0, labels.length),
                data: labels.map(label => parseFloat(clientMap[label].toFixed(2)))
            }
        ]
    };
});

const pieChartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                font: { size: 11 },
                boxWidth: 10
            }
        }
    }
}));

const selectedClientName = computed(() => {
    const found = clientiList.value.find(c => c.id === selectedClientForAnalysis.value);
    return found ? found.nome : '';
});

// Formattatore per l'intestazione grezza del PDF in calce
const printReportOwnerName = computed(() => {
    if (currentUser.value?.nome && currentUser.value?.cognome) {
        return `${currentUser.value.nome} ${currentUser.value.cognome}`;
    }
    return currentUser.value?.username || 'francesco';
});

onMounted(() => {
    generatePeriodOptions();
    fetchMe(); // 🚀 Sincronizza i dati dell'operatore loggato
    fetchPresenze();
    fetchTodayTasks();
    if (selectedPeriod.value) fetchTasksForSelectedPeriod(selectedPeriod.value);
    loadFormData();
});
</script>

<template>
    <div class="min-h-screen bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100 max-w-7xl mx-auto w-full p-6 md:p-8 screen-only">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
            
            <TerminalinoPresenze 
                :gia-entrato="giaEntrato"
                :gia-uscito="giaUscito"
                :ultima-presenza-str="ultimaPresenza"
                @clock-in="clockIn"
                @clock-out="clockOut"
            />

            <main class="md:col-span-2 flex flex-col gap-5">
                <div v-if="presenzeList.length === 0" class="text-center text-zinc-500 dark:text-zinc-400 py-24 bg-white dark:bg-zinc-900 border border-zinc-100 dark:border-zinc-800 rounded-xl shadow-sm">
                    <i class="pi pi-calendar-clock text-5xl text-zinc-300 mb-4 block"></i>
                    <h2 class="text-lg font-bold mb-1 text-zinc-900 dark:text-zinc-100">Nessun record in memoria</h2>
                    <p class="text-zinc-400 text-sm m-0">Usa la plancia di marcatura a sinistra per registrare il tuo ingresso.</p>
                </div>

                <template v-else>
                    
                    <div class="grid gap-5">
                        <button type="button" @click="isTaskModalVisible = true" class="w-full text-left rounded-2xl border border-zinc-200 bg-white dark:bg-zinc-900 px-5 py-6 shadow-sm hover:border-blue-400 transition duration-150">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <span class="text-xs uppercase tracking-[0.18em] font-semibold text-zinc-400">Sezione</span>
                                    <h2 class="mt-2 text-lg font-bold text-zinc-900 dark:text-zinc-100">I Miei Task del {{ selectedTaskDateLabel }}</h2>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">Apri dialog</span>
                            </div>
                            <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">Visualizza i task odierni, modifica le attività e aggiorna le commesse direttamente dal report.</p>
                        </button>

                        <button type="button" @click="isStoricoModalVisible = true" class="w-full text-left rounded-2xl border border-zinc-200 bg-white dark:bg-zinc-900 px-5 py-6 shadow-sm hover:border-purple-400 transition duration-150">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <span class="text-xs uppercase tracking-[0.18em] font-semibold text-zinc-400">Sezione</span>
                                    <h2 class="mt-2 text-lg font-bold text-zinc-900 dark:text-zinc-100">Storico Presenze</h2>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-purple-700">Apri dialog</span>
                            </div>
                            <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">Filtra le giornate, controlla gli ingressi/uscite e consulta l'archivio delle presenze.</p>
                        </button>

                        <button type="button" @click="isStatisticheModalVisible = true" class="w-full text-left rounded-2xl border border-zinc-200 bg-white dark:bg-zinc-900 px-5 py-6 shadow-sm hover:border-amber-400 transition duration-150">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <span class="text-xs uppercase tracking-[0.18em] font-semibold text-zinc-400">Sezione</span>
                                    <h2 class="mt-2 text-lg font-bold text-zinc-900 dark:text-zinc-100">Resoconti & Statistiche Periodo</h2>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">Apri dialog</span>
                            </div>
                            <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">Analizza i dati mensili, monitora i grafici e genera i report di consuntivo.</p>
                        </button>
                    </div>

                    <Dialog 
                        v-model:visible="isTaskModalVisible" 
                        header="📋 Registro Attività Giornaliere" 
                        :style="{ width: '75rem' }" 
                        modal 
                        :breakpoints="{ '1400px': '85vw', '1199px': '90vw', '960px': '95vw', '640px': '100vw' }" 
                        class="rounded-3xl"
                    >
                        <TaskCalendario 
                            v-model="selectedTaskDate"
                            :current-user="currentUser"
                            
                            v-model:is-edit-modal-visible="isEditModalVisible"
                            
                            :today-tasks="todayTasks"
                            :grouped-today-tasks="groupedTodayTasks"
                            :total-today-hours="totalTodayHours"
                            :today-tasks-order="'order: 0;'"
                            :is-today-tasks-open="true"
                            :editing-task="editingTask"
                            :clienti-list="clientiList"
                            :commesse-filtrate="commesseFiltrate"
                            :hide-header="true"
                            @open-edit="openEditModal"
                            @delete-task="deleteTask"
                            @save-edit="saveEditTask"
                        />
                    </Dialog>

                    <Dialog v-model:visible="isStoricoModalVisible" header="⏱️ Archivio Storico Presenze" :style="{ width: '60rem' }" modal :breakpoints="{ '960px': '95vw', '640px': '100vw' }" class="rounded-3xl">
                        <StoricoPresenze 
                            v-model:search-query="searchQuery"
                            v-model:selected-period="selectedPeriod"
                            :filtered-presenze="filteredPresenze"
                            :period-options="periodOptions"
                            :clienti-list="clientiList"
                            :history-order="'order: 0;'"
                            :is-history-open="true"
                            :hide-header="true"
                            @open-task-editor="handleOpenTaskEditorFromHistory"
                        />
                    </Dialog>

                    <Dialog v-model:visible="isStatisticheModalVisible" header="📈 Centro di Controllo Statistiche & Consuntivi" :style="{ width: '60rem' }" modal :breakpoints="{ '960px': '95vw', '640px': '100vw' }" class="rounded-3xl">
                        <ResocontoStatistiche 
                            v-model:selected-period="selectedPeriod"
                            v-model:selected-client-for-analysis="selectedClientForAnalysis"
                            :current-user="currentUser"
                            :period-options="periodOptions"
                            :current-month-tasks="currentMonthTasks"
                            :selected-period-label="selectedPeriodLabel"
                            :total-actual-cartellino-hours="totalActualCartellinoHours"
                            :total-declared-tasks-hours="totalDeclaredTasksHours"
                            :clienti-list="clientiList"
                            :selected-client-name="selectedClientName"
                            :total-hours-for-selected-client="totalHoursForSelectedClient"
                            :client-commesse-data="clientCommesseData"
                            :stats-order="'order: 0;'"
                            :is-stats-open="true"
                            :report-table-data="reportTableData"
                            :total-working-days-selected-month="totalWorkingDaysSelectedMonth"
                            :bar-chart-data="barChartData"
                            :bar-chart-options="barChartOptions"
                            :pie-chart-data="pieChartData"
                            :pie-chart-options="pieChartOptions"
                            :hide-header="true"
                        />
                    </Dialog>
                </template>
            </main>
        </div>
    </div>

    <div id="printable-report">
        <div class="report-header">
            <div>
                <h1 class="report-title">
                    {{ selectedClientForAnalysis ? 'Consuntivo Ore Attività Cliente' : 'Consuntivo Attività & Registro Presenze' }}
                </h1>
                <p class="report-subtitle">Periodo di riferimento analizzato: <strong>{{ selectedPeriodLabel }}</strong></p>
            </div>
            <div class="report-meta">
                <strong>STATUS: RENDICONTO CERTIFICATO</strong><br>
                <span>Generato il: {{ new Date().toLocaleDateString('it-IT') }}</span>
            </div>
        </div>

        <div class="report-employee-card" style="padding: 16px; border: 1px solid #cbd5e1; background: #f8fafc; border-radius: 12px; margin-bottom: 24px;">
            <span class="report-employee-label" style="display: block; font-size: 10px; letter-spacing: 0.15em; text-transform: uppercase; color: #475569; margin-bottom: 6px;">Dati Operatore</span>
            <p class="report-employee-name" style="margin: 0; font-size: 16px; font-weight: 700; color: #111827;">{{ printReportOwnerName }}</p>
        </div>

        <div v-if="selectedClientForAnalysis">
            <div class="print-stats-grid">
                <div class="print-stat-card card-green" style="width: 100%;">
                    <div class="stat-label">Cliente Selezionato</div>
                    <div class="stat-value" style="color: #6d28d9;">{{ selectedClientName }}</div>
                </div>
            </div>

            <div class="print-section-title">Rendiconto Analitico Commesse</div>

            <table class="report-table">
                <thead>
                    <tr>
                        <th>Descrizione Commessa / Progetto / Task Core</th>
                        <th class="text-right">Monte Ore Prodotto</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(ore, progettoNome) in clientCommesseData.labels.reduce((acc, label, idx) => { acc[label] = clientCommesseData.datasets[0].data[idx]; return acc; }, {})" :key="progettoNome">
                        <td class="font-bold">{{ progettoNome }}</td>
                        <td class="text-right font-mono font-bold" style="color: #6d28d9;">{{ formatDecimalToHoursAndMinutes(ore) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td class="text-right font-bold">Totale Ore Certificate Lavorate per il Cliente:</td>
                        <td class="text-right report-total-cell" style="color: #6d28d9;">{{ formatDecimalToHoursAndMinutes(totalHoursForSelectedClient) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div v-else>
            <div class="print-stats-grid">
                <div class="print-stat-card card-blue">
                    <div class="stat-label">Ore Effettive Totali (Da Cartellino)</div>
                    <div class="stat-value">{{ formatDecimalToHoursAndMinutes(totalActualCartellinoHours) }}</div>
                </div>
                <div class="print-stat-card card-green">
                    <div class="stat-label">Ore Task Dichiarate (Su Commesse)</div>
                    <div class="stat-value">{{ formatDecimalToHoursAndMinutes(totalDeclaredTasksHours) }}</div>
                </div>
            </div>

            <div class="print-section-title">Ripartizione delle Ore di Lavoro Svolte</div>

            <table class="report-table">
                <thead>
                    <tr>
                        <th>Cliente / Azienda Ospedaliera / Ente</th>
                        <th class="text-right">Ore Totali Prodotte</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, idx) in reportTableData" :key="idx">
                        <td class="font-bold">{{ row.cliente }}</td>
                        <td class="text-right font-mono font-bold">{{ formatDecimalToHoursAndMinutes(row.ore) }}</td>
                    </tr>
                    <tr v-if="reportTableData.length === 0">
                        <td colspan="2" style="text-align:center; padding:30px; font-style:italic; color:#64748b">
                            Nessuna attività registrata o allocata nel database per questo mese.
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td class="text-right font-bold">Volume Orario Totale su Clienti:</td>
                        <td class="text-right report-total-cell">{{ formatDecimalToHoursAndMinutes(totalDeclaredTasksHours) }}</td>
                    </tr>
                </tfoot>
            </table>

            <div class="print-section-title" style="margin-top: 30px;">Dettaglio Giorni Attivi nel Mese</div>
            <div style="font-size: 11px; color:#475569; margin-bottom: 15px;">
                Nel mese di {{ selectedPeriodLabel }} sono stati registrati un totale di <strong>{{ totalWorkingDaysSelectedMonth }} giorni</strong> di presenza elettronica sul terminalino aziendale.
            </div>
        </div>

        <div class="report-signatures">
            <div class="signature-box">
                <div class="signature-line"></div>
                <span>Firma Dipendente Registrato</span>
            </div>
            <div class="signature-box">
                <div class="signature-line"></div>
                <span>Timbro Azienda e Firma Direzione</span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.animate-fade-in {
    animation: fadeIn 0.22s ease-out forwards;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-4px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

<style>
/* ===== RIPORTATI STILI DI COPERTURA PER MEDIA PRINT ===== */
#printable-report {
    display: none !important;
    visibility: hidden !important;
    position: fixed !important;
    left: -9999px !important;
    top: -9999px !important;
}

@media print {
    body > *:not(.is-printing) {
        display: none !important;
    }
    #printable-report {
        display: block !important;
        visibility: visible !important;
        position: static !important;
        left: 0 !important;
        top: 0 !important;
        width: 100%;
        min-height: 100vh;
        margin: 0;
        padding: 15mm;
        background: white !important;
        color: black !important;
        box-sizing: border-box;
        z-index: 99999;
    }
    /* ... stili di stampa preservati ... */
}
</style>