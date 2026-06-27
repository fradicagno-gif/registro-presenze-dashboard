<script setup>
import { ref, nextTick, computed } from 'vue';
import Dropdown from 'primevue/dropdown';
import Button from 'primevue/button';
import Chart from 'primevue/chart';
import Dialog from 'primevue/dialog';

// 📥 Riceve tutte le modifiche matematiche, i dati dei grafici e lo stato dal Padre
const props = defineProps({
    selectedPeriod: {
        type: String,
        required: true
    },
    periodOptions: {
        type: Array,
        required: true
    },
    currentMonthTasks: {
        type: Array,
        required: true
    },
    selectedPeriodLabel: {
        type: String,
        required: true
    },
    totalActualCartellinoHours: {
        type: Number,
        required: true
    },
    totalDeclaredTasksHours: {
        type: Number,
        required: true
    },
    barChartData: {
        type: Object,
        required: true
    },
    barChartOptions: {
        type: Object,
        required: true
    },
    pieChartData: {
        type: Object,
        required: true
    },
    pieChartOptions: {
        type: Object,
        required: true
    },
    selectedClientForAnalysis: {
        type: [Number, String],
        default: null
    },
    clientiList: {
        type: Array,
        required: true
    },
    selectedClientName: {
        type: String,
        required: true
    },
    totalHoursForSelectedClient: {
        type: Number,
        required: true
    },
    clientCommesseData: {
        type: Object,
        required: true
    },
    statsOrder: {
        type: String,
        required: true
    },
    isStatsOpen: {
        type: Boolean,
        required: true
    },
    hideHeader: {
        type: Boolean,
        default: false
    },
    totalWorkingDaysSelectedMonth: {
        type: Number,
        required: true
    },
    reportTableData: {
        type: Array,
        required: true
    },
    currentUser: {
        type: Object,
        default: null
    }
});

const reportOwnerName = computed(() => {
    if (!props.currentUser) {
        return 'Operatore Non Identificato';
    }

    const fullName = [props.currentUser.nome, props.currentUser.cognome].filter(Boolean).join(' ');
    return fullName || props.currentUser.username || 'Operatore Non Identificato';
});

// 📤 Emette i cambi di filtri verso la DashboardView
const emit = defineEmits([
    'toggle-open',
    'update:selectedPeriod',
    'update:selectedClientForAnalysis'
]);

// 🚀 STATI DI VISIBILITÀ DELLE MODALI PER I GRAFICI
const isChartBarModalVisible = ref(false);
const isChartPieModalVisible = ref(false);
const isClientAnalysisModalVisible = ref(false);

// Utility locale per formattare le scritte orarie nei contatori e nelle tabelle
const formatDecimalToHoursAndMinutes = (decimalValue) => {
    if (!decimalValue || isNaN(decimalValue)) return '0 min';
    const totalMinutes = Math.round(parseFloat(decimalValue) * 60);
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;
    if (hours === 0) return `${minutes} min`;
    else if (minutes === 0) return `${hours} ore`;
    else return `${hours} ore e ${minutes} min`;
};

const delay = (ms) => new Promise(resolve => setTimeout(resolve, ms));

const moveReportToBody = (report) => {
    const originalParent = report.parentNode;
    const nextSibling = report.nextSibling;
    document.body.appendChild(report);
    return { report, originalParent, nextSibling };
};

const restoreReport = ({ report, originalParent, nextSibling }) => {
    if (!originalParent) return;
    if (nextSibling && nextSibling.parentNode === originalParent) {
        originalParent.insertBefore(report, nextSibling);
    } else {
        originalParent.appendChild(report);
    }
};

const printReportGenerale = async () => {
    const oldClient = props.selectedClientForAnalysis;
    emit('update:selectedClientForAnalysis', null);
    await nextTick();

    const report = document.getElementById('printable-report-generale');
    if (!report) return;

    const portal = moveReportToBody(report);
    report.classList.add('is-printing');
    await delay(250);
    window.print();
    report.classList.remove('is-printing');
    restoreReport(portal);
    emit('update:selectedClientForAnalysis', oldClient);
};

const printReportCliente = async () => {
    if (!props.selectedClientForAnalysis) return;
    await nextTick();

    const report = document.getElementById('printable-report-cliente');
    if (!report) return;

    const portal = moveReportToBody(report);
    report.classList.add('is-printing');
    await delay(250);
    window.print();
    report.classList.remove('is-printing');
    restoreReport(portal);
};
</script>

<template>
    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-zinc-200 dark:border-zinc-800 overflow-hidden transition-all duration-300">
        
        <div v-if="!props.hideHeader" @click="emit('toggle-open')" class="p-4.5 flex justify-between items-center bg-zinc-50/50 dark:bg-zinc-900/30 cursor-pointer hover:bg-zinc-100/40 dark:hover:bg-zinc-800/20 transition duration-150">
            <div class="flex items-center gap-3">
                <i class="pi text-xs transition-transform duration-200 text-zinc-400" :class="isStatsOpen ? 'pi-chevron-down text-amber-500' : 'pi-chevron-right'"></i>
                <i class="pi pi-chart-bar text-amber-500 text-sm"></i>
                <h2 class="text-sm font-bold text-zinc-800 dark:text-zinc-100 m-0">Resoconti & Statistiche Periodo</h2>
            </div>
        </div>

        <div v-if="isStatsOpen" class="p-5 border-t border-zinc-100 dark:border-zinc-800 animate-fade-in space-y-4">
            
            <div class="p-4 rounded-xl bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 space-y-4">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                    <div>
                        <span class="text-[10px] uppercase font-bold text-zinc-400 block tracking-wider">Filtro Storico Mese</span>
                        <span class="text-xs text-zinc-500">Scegli il periodo per riallineare i grafici e la stampa aziendale globale.</span>
                    </div>
                    <Dropdown 
                        :modelValue="selectedPeriod" 
                        @update:modelValue="val => emit('update:selectedPeriod', val)" 
                        :options="periodOptions" 
                        optionLabel="label" 
                        optionValue="value" 
                        placeholder="Seleziona Mese" 
                        class="w-full sm:w-52 text-xs font-semibold" 
                    />
                </div>
                <div v-if="currentMonthTasks.length > 0" class="flex justify-end pt-2 border-t border-zinc-100 dark:border-zinc-900">
                    <Button label="Stampa Consuntivo Totale" icon="pi pi-print" class="p-button-outlined p-button-sm p-button-secondary rounded-lg text-xs font-bold px-4" @click.stop="printReportGenerale" />
                </div>
            </div>

            <div v-if="currentMonthTasks.length === 0" class="text-center text-zinc-400 py-8 bg-zinc-50/50 dark:bg-zinc-950/20 border border-dashed border-zinc-200 rounded-xl text-xs">
                Nessun foglio di lavoro o attività registrata per il periodo di {{ selectedPeriodLabel }}.
            </div>

            <div v-else class="grid grid-cols-1 gap-3 animate-fade-in">
                
                <div @click="isChartBarModalVisible = true" class="p-3.5 bg-zinc-50/60 dark:bg-zinc-950/40 border border-zinc-200 dark:border-zinc-800 rounded-xl flex justify-between items-center cursor-pointer hover:bg-zinc-100/60 transition shadow-sm">
                    <div class="flex items-center gap-3">
                        <i class="pi pi-chart-bar text-blue-500 text-sm"></i>
                        <span class="font-bold text-xs text-zinc-700 dark:text-zinc-300">Bilancio Presenze vs Task Giornalieri</span>
                    </div>
                    <span class="text-[11px] font-bold text-blue-500 bg-blue-500/10 px-2 py-0.5 rounded-md">Apri Analisi</span>
                </div>

                <div @click="isChartPieModalVisible = true" class="p-3.5 bg-zinc-50/60 dark:bg-zinc-950/40 border border-zinc-200 dark:border-zinc-800 rounded-xl flex justify-between items-center cursor-pointer hover:bg-zinc-100/60 transition shadow-sm">
                    <div class="flex items-center gap-3">
                        <i class="pi pi-chart-pie text-emerald-500 text-sm"></i>
                        <span class="font-bold text-xs text-zinc-700 dark:text-zinc-300">Assorbimento Orario Utente per Cliente</span>
                    </div>
                    <span class="text-[11px] font-bold text-emerald-500 bg-emerald-500/10 px-2 py-0.5 rounded-md">Apri Grafico</span>
                </div>

                <div @click="isClientAnalysisModalVisible = true" class="p-3.5 bg-zinc-50/60 dark:bg-zinc-950/40 border border-zinc-200 dark:border-zinc-800 rounded-xl flex justify-between items-center cursor-pointer hover:bg-zinc-100/60 transition shadow-sm">
                    <div class="flex items-center gap-3">
                        <i class="pi pi-user text-purple-500 text-sm"></i>
                        <span class="font-bold text-xs text-zinc-700 dark:text-zinc-300">Analisi Orizzontale & Report per Singolo Cliente</span>
                    </div>
                    <span class="text-[11px] font-bold text-purple-500 bg-purple-500/10 px-2 py-0.5 rounded-md">Esplodi Commesse</span>
                </div>

            </div>
        </div>

        <Dialog v-model:visible="isChartBarModalVisible" header="📊 Bilancio Presenze vs Task Giornalieri" modal :style="{ width: '55rem' }" :breakpoints="{ '1199px': '85vw', '575px': '95vw' }">
            <div class="space-y-4 pt-2">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="bg-zinc-50 dark:bg-zinc-950 p-3.5 rounded-xl border border-zinc-200 dark:border-zinc-850 flex items-center gap-3 shadow-sm">
                        <div class="w-9 h-9 rounded-lg bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <i class="pi pi-clock text-xs"></i>
                        </div>
                        <div>
                            <span class="text-[9px] uppercase font-bold text-zinc-400 block tracking-wider">Ore Effettive (Cartellino)</span>
                            <span class="text-sm font-extrabold text-blue-600 dark:text-blue-400">{{ formatDecimalToHoursAndMinutes(props.totalActualCartellinoHours) }}</span>
                        </div>
                    </div>
                    <div class="bg-zinc-50 dark:bg-zinc-950 p-3.5 rounded-xl border border-zinc-200 dark:border-zinc-850 flex items-center gap-3 shadow-sm">
                        <div class="w-9 h-9 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <i class="pi pi-stopwatch text-xs"></i>
                        </div>
                        <div>
                            <span class="text-[9px] uppercase font-bold text-zinc-400 block tracking-wider">Ore Dichiarate (Task)</span>
                            <span class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400">{{ formatDecimalToHoursAndMinutes(props.totalDeclaredTasksHours) }}</span>
                        </div>
                    </div>
                </div>
                <div class="h-80 bg-white dark:bg-zinc-950 p-2 rounded-xl border border-zinc-200 dark:border-zinc-800">
                    <Chart type="bar" :data="barChartData" :options="barChartOptions" class="h-full w-full" />
                </div>
            </div>
        </Dialog>

        <Dialog v-model:visible="isChartPieModalVisible" header="🍩 Assorbimento Orario Utente per Cliente" modal :style="{ width: '40rem' }" :breakpoints="{ '1199px': '85vw', '575px': '95vw' }">
            <div class="pt-2 flex justify-center items-center">
                <div class="h-80 w-full max-w-md">
                    <Chart type="doughnut" :data="pieChartData" :options="pieChartOptions" class="h-full w-full" />
                </div>
            </div>
        </Dialog>

        <Dialog v-model:visible="isClientAnalysisModalVisible" header="🔍 Analisi Orizzontale per Singolo Cliente" modal :style="{ width: '55rem' }" :breakpoints="{ '1199px': '85vw', '575px': '95vw' }">
            <div class="space-y-4 pt-2">
                <div class="flex flex-col sm:flex-row gap-4 items-stretch bg-zinc-50 dark:bg-zinc-950 p-4 rounded-xl border border-zinc-200 dark:border-zinc-800">
                    <div class="flex-1 flex flex-col justify-between">
                        <label class="text-[10px] font-bold text-zinc-400 uppercase block mb-1.5">1. Scegli Cliente</label>
                        <Dropdown 
                            :modelValue="selectedClientForAnalysis" 
                            @update:modelValue="val => emit('update:selectedClientForAnalysis', val)" 
                            :options="clientiList" 
                            optionLabel="nome" 
                            optionValue="id" 
                            placeholder="Seleziona Cliente..." 
                            class="w-full text-xs font-semibold h-10 flex items-center" 
                        />
                    </div>
                    <div class="flex-1 flex flex-col justify-between">
                        <label class="text-[10px] font-bold text-zinc-400 uppercase block mb-1.5">2. Mese di Riferimento</label>
                        <Dropdown 
                            :modelValue="selectedPeriod" 
                            @update:modelValue="val => emit('update:selectedPeriod', val)" 
                            :options="periodOptions" 
                            optionLabel="label" 
                            optionValue="value" 
                            placeholder="Seleziona Mese..." 
                            class="w-full text-xs font-semibold h-10 flex items-center" 
                        />
                    </div>
                    <div class="flex-1 flex flex-col justify-end">
                        <Button label="Stampa Report" icon="pi pi-file-pdf" severity="help" class="p-button-outlined w-full text-[11px] font-bold h-10 rounded-xl shadow-sm flex items-center justify-center tracking-wider transition duration-150 whitespace-nowrap" @click.stop="printReportCliente" :disabled="!selectedClientForAnalysis || currentMonthTasks.length === 0" />
                    </div>
                </div>

                <div v-if="selectedClientForAnalysis" class="space-y-4 pt-2">
                    <div class="p-3 bg-purple-500/5 border border-purple-500/10 rounded-xl flex justify-between items-center text-xs">
                        <span class="font-bold text-zinc-700 dark:text-zinc-300">Volume Orario Complessivo per <span class="text-purple-600 font-black">{{ selectedClientName }}</span>:</span>
                        <span class="font-black text-purple-600 bg-purple-500/10 px-3 py-1 rounded-md text-sm">{{ formatDecimalToHoursAndMinutes(totalHoursForSelectedClient) }}</span>
                    </div>

                    <div class="h-64 bg-white dark:bg-zinc-900 p-2 rounded-xl border border-zinc-200 dark:border-zinc-800">
                        <Chart type="bar" :data="clientCommesseData" :options="barChartOptions" class="h-full w-full" />
                    </div>

                    <div class="overflow-x-auto text-xs bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-800">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-zinc-50 dark:bg-zinc-950/40 text-zinc-400 font-bold border-b border-zinc-100 dark:border-zinc-800">
                                    <th class="p-2.5">Descrizione Commessa / Progetto</th>
                                    <th class="p-2.5 text-right">Ore Certificate Lavorate</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800 text-zinc-700 dark:text-zinc-300">
                                <tr v-for="(ore, proyectoNome) in clientCommesseData.labels.reduce((acc, label, idx) => { acc[label] = clientCommesseData.datasets[0].data[idx]; return acc; }, {})" :key="proyectoNome" class="hover:bg-zinc-50/50">
                                    <td class="p-2.5 font-medium">{{ proyectoNome }}</td>
                                    <td class="p-2.5 text-right font-mono font-bold text-purple-600">{{ formatDecimalToHoursAndMinutes(ore) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div v-else class="text-center text-zinc-400 italic text-xs py-8">
                    Scegli un cliente dal menu a tendina per esplodere l'analisi analitica delle commesse.
                </div>
            </div>
        </Dialog>

        <div id="printable-report-cliente" class="hidden-print-layout">
            <div class="report-header">
                <div>
                    <h1 class="report-title">Consuntivo Ore Attività Cliente</h1>
                    <p class="report-subtitle">Periodo di riferimento analizzato: <strong>{{ selectedPeriodLabel }}</strong></p>
                </div>
                <div class="report-meta">
                    <strong>STATUS: RENDICONTO CERTIFICATO</strong><br>
                    <span>Generato il: {{ new Date().toLocaleDateString('it-IT') }}</span>
                </div>
            </div>

            <div class="report-employee-card">
                <div>
                    <span class="report-employee-label">Dati Operatore</span>
                    <p class="report-employee-name">{{ reportOwnerName }}</p>
                </div>
            </div>

            <div class="space-y-6">
                <div class="print-stats-grid">
                    <div class="print-stat-card card-green">
                        <span class="stat-label">Cliente Selezionato</span>
                        <span class="stat-value" style="color: #6d28d9;">{{ selectedClientName }}</span>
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
                        <tr v-for="(ore, proyectoNome) in clientCommesseData.labels.reduce((acc, label, idx) => { acc[label] = clientCommesseData.datasets[0].data[idx]; return acc; }, {})" :key="proyectoNome">
                            <td class="font-bold">{{ proyectoNome }}</td>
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

            <div class="report-signatures">
                <div class="signature-box"><div class="signature-line"></div><span>Firma Dipendente Registrato</span></div>
                <div class="signature-box"><div class="signature-line"></div><span>Timbro Azienda e Firma Direzione</span></div>
            </div>
        </div>

        <div id="printable-report-generale" class="hidden-print-layout">
            <div class="report-header">
                <div>
                    <h1 class="report-title">Consuntivo Attività & Registro Presenze</h1>
                    <p class="report-subtitle">Periodo di riferimento analizzato: <strong>{{ selectedPeriodLabel }}</strong></p>
                </div>
                <div class="report-meta">
                    <strong>STATUS: RENDICONTO CERTIFICATO</strong><br>
                    <span>Generato il: {{ new Date().toLocaleDateString('it-IT') }}</span>
                </div>
            </div>

            <div class="report-employee-card">
                <div>
                    <span class="report-employee-label">Dati Operatore</span>
                    <p class="report-employee-name">{{ reportOwnerName }}</p>
                </div>
            </div>

            <div class="space-y-6">
                <div class="print-stats-grid">
                    <div class="print-stat-card card-blue">
                        <span class="stat-label">Ore Effettive Totali (Da Cartellino)</span>
                        <span class="stat-value">{{ formatDecimalToHoursAndMinutes(totalActualCartellinoHours) }}</span>
                    </div>
                    <div class="print-stat-card card-green">
                        <span class="stat-label">Ore Task Dichiarate (Su Commesse)</span>
                        <span class="stat-value">{{ formatDecimalToHoursAndMinutes(totalDeclaredTasksHours) }}</span>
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
                    Nel mese di {{ selectedPeriodLabel }} sono stati registrati un totale di <strong>{{ totalWorkingDaysSelectedMonth }} giorni</strong>.
                </div>
            </div>

            <div class="report-signatures">
                <div class="signature-box"><div class="signature-line"></div><span>Firma Dipendente Registrato</span></div>
                <div class="signature-box"><div class="signature-line"></div><span>Timbro Azienda e Firma Direzione</span></div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* 🚀 DI BASE NASCONDIAMO I LAYOUT DI STAMPA A SCHERMO REGOLANDO CON IL PORTAL DEL DOM */
.hidden-print-layout {
    display: none !important;
}

/* 🚀 RENDIAMO I SELETTORI DI STAMPA GLOBALI USANDO :GLOBAL PERCHE' QUANDO IL COMPONENTE VIENE APPESO AL BODY PERDE LO SCOPED */
@media print {
    :global(.screen-only) {
        display: none !important;
    }

    :global(.hidden-print-layout.is-printing) {
        display: block !important;
        background: white !important;
        color: black !important;
        width: 100% !important;
        padding: 12mm !important;
        box-sizing: border-box !important;
    }

    :global(.report-header) {
        display: flex !important;
        justify-content: space-between !important;
        gap: 20px !important;
        align-items: flex-start !important;
        padding-bottom: 18px !important;
        margin-bottom: 24px !important;
        border-bottom: 2px solid #000 !important;
    }

    :global(.report-title) {
        margin: 0 0 8px !important;
        font-size: 22px !important;
        line-height: 1.1 !important;
        font-weight: bold !important;
        color: #000 !important;
    }

    :global(.report-subtitle) {
        margin: 0 !important;
        font-size: 12px !important;
        color: #475569 !important;
    }

    :global(.report-meta) {
        text-align: right !important;
        font-size: 12px !important;
        color: #0f172a !important;
    }

    :global(.report-employee-card) {
        padding: 16px !important;
        border: 1px solid #cbd5e1 !important;
        background: #f8fafc !important;
        border-radius: 12px !important;
        margin-bottom: 24px !important;
    }

    :global(.report-employee-label) {
        display: block !important;
        font-size: 10px !important;
        letter-spacing: 0.15em !important;
        text-transform: uppercase !important;
        color: #475569 !important;
        margin-bottom: 6px !important;
    }

    :global(.report-employee-name) {
        margin: 0 !important;
        font-size: 16px !important;
        font-weight: 700 !important;
        color: #111827 !important;
    }

    :global(.print-stats-grid) {
        display: flex !important;
        gap: 16px !important;
        margin-bottom: 24px !important;
    }

    :global(.print-stat-card) {
        padding: 16px !important;
        border-radius: 12px !important;
        border: 1px solid #cbd5e1 !important;
        background: #ffffff !important;
        flex: 1 !important;
    }

    :global(.card-blue) {
        background: #eff6ff !important;
        border-color: #bfdbfe !important;
    }

    :global(.card-green) {
        background: #ecfdf5 !important;
        border-color: #a7f3d0 !important;
    }

    :global(.stat-label) {
        display: block !important;
        font-size: 10px !important;
        letter-spacing: 0.14em !important;
        text-transform: uppercase !important;
        color: #475569 !important;
        margin-bottom: 8px !important;
    }

    :global(.stat-value) {
        font-size: 20px !important;
        font-weight: 800 !important;
        color: #111827 !important;
    }

    :global(.print-section-title) {
        font-size: 14px !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        margin-bottom: 12px !important;
        margin-top: 24px !important;
        border-bottom: 1px solid #000 !important;
        padding-bottom: 4px !important;
    }

    :global(.report-table) {
        width: 100% !important;
        border-collapse: collapse !important;
        margin-bottom: 24px !important;
    }

    :global(.report-table th, .report-table td) {
        padding: 10px 12px !important;
        border: 1px solid #cbd5e1 !important;
    }

    :global(.report-table th) {
        background: #f1f5f9 !important;
        font-weight: 700 !important;
        color: #111827 !important;
        border-bottom: 2px solid #000 !important;
    }

    :global(.report-table td) {
        color: #334155 !important;
    }

    :global(.report-total-cell) {
        font-size: 14px !important;
        font-weight: 700 !important;
        background: #f1f5f9 !important;
    }

    :global(.report-signatures) {
        display: flex !important;
        justify-content: space-between !important;
        gap: 24px !important;
        margin-top: 60px !important;
        page-break-inside: avoid !important;
    }

    :global(.signature-box) {
        width: 45% !important;
        text-align: center !important;
    }

    :global(.signature-line) {
        height: 35px !important;
        margin-bottom: 10px !important;
        border-bottom: 1px solid #000 !important;
    }

    :global(.signature-box span) {
        display: block !important;
        font-size: 11px !important;
        letter-spacing: 0.08em !important;
        text-transform: uppercase !important;
        color: #0f172a !important;
        font-weight: 700 !important;
    }
}
</style>