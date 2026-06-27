<script setup>
import { ref, onMounted, computed, nextTick, watch } from 'vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import Dialog from 'primevue/dialog';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import DatePicker from 'primevue/datepicker'; 
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Dropdown from 'primevue/dropdown';
import Message from 'primevue/message';
import axios from 'axios';

// --- VARIABILI REATTIVE ---
const dipendenti = ref([]);
const searchEmployeeQuery = ref('');
const isReportModalVisible = ref(false);
const isAnagraficaModalVisible = ref(false); 
const isCommercialistaModalVisible = ref(false); // 🚀 NUOVA MODALE COMMERCIALISTA
const selectedEmployee = ref(null);
const currentUser = ref(null); 
const reportData = ref([]);
const commercialistaReportData = ref([]); // 🚀 DATI REASSUNTIVI TUTTI I DIPENDENTI
const messaggioSuccesso = ref(false);
const loadingCommercialista = ref(false);

// Gestione periodo strutturata
const selectedPeriod = ref(null);
const periodOptions = ref([]);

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

const currentMonthName = computed(() => {
    const found = periodOptions.value.find(o => o.value === selectedPeriod.value);
    return found ? found.label : '';
});

const formAnagrafica = ref({
    id: null,
    username: '',
    nome: '',
    cognome: '',
    codice_fiscale: '',
    email: '',
    telefono: '',
    iban: '',
    tipo_contratto: 'Full-Time',
    ore_contratto_giorno: 8
});

const tipiContrattoOptions = ['Full-Time', 'Part-Time', 'Apprendistato', 'Determinato', 'Co.Co.Co', 'Partita IVA'];

const isSelf = computed(() => {
    return currentUser.value && selectedEmployee.value && currentUser.value.id === selectedEmployee.value.id;
});

const totalReportHours = computed(() => {
    if (!reportData.value) return 0;
    return reportData.value.reduce((acc, row) => acc + (parseFloat(row.oreDichiarate) || 0), 0);
});

// 🚀 ECCO IL MATTONCINO MANCANTE: Calcola il totale delle ore effettive (Cartellino)
const totalCartellinoHours = computed(() => {
    if (!reportData.value) return 0;
    const orePerGiorno = {};
    reportData.value.forEach(row => {
        if (row.giorno) {
            orePerGiorno[row.giorno] = parseFloat(row.oreCartellino) || 0;
        }
    });
    return Object.values(orePerGiorno).reduce((acc, ore) => acc + ore, 0);
});

const filteredDipendenti = computed(() => {
    if (!searchEmployeeQuery.value.trim()) {
        return dipendenti.value;
    }
    const searchLower = searchEmployeeQuery.value.toLowerCase();
    return dipendenti.value.filter(d => 
        (d.nome && d.nome.toLowerCase().includes(searchLower)) ||
        (d.cognome && d.cognome.toLowerCase().includes(searchLower)) ||
        (d.username && d.username.toLowerCase().includes(searchLower))
    );
});

// --- FUNZIONI DI FORMATTAZIONE ---
const formatDecimalToHoursAndMinutes = (decimalValue) => {
    if (!decimalValue || isNaN(decimalValue)) return '0 ore';
    const totalMinutes = Math.round(parseFloat(decimalValue) * 60);
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;

    if (hours === 0) return `${minutes} min`;
    if (minutes === 0) return `${hours} ore`;
    return `${hours}h e ${minutes}m`;
};

// --- CHIAMATE BACKEND ---

const fetchMe = async () => {
    try {
        const response = await axios.get('http://localhost:8080/me', { withCredentials: true });
        if (response.data.success) {
            currentUser.value = response.data.user;
        }
    } catch (error) {
        console.error("Errore recupero utente corrente:", error);
    }
};

const fetchDipendenti = async () => {
    try {
        const response = await axios.get('http://localhost:8080/users', { withCredentials: true });
        dipendenti.value = response.data.map(d => ({
            ...d,
            ruolo: d.ruolo ? d.ruolo.toLowerCase() : 'dipendente',
            nome: d.nome || '',
            cognome: d.cognome || '',
            codice_fiscale: d.codice_fiscale || '',
            email: d.email || '',
            telefono: d.telefono || '',
            iban: d.iban || '',
            tipo_contratto: d.tipo_contratto || 'Full-Time',
            ore_contratto_giorno: parseInt(d.ore_contratto_giorno) || 8
        }));
    } catch (error) {
        console.error("Errore nel recupero dipendenti:", error);
    }
};

const toggleRuolo = async (dipendente) => {
    const nuovoRuolo = dipendente.ruolo === 'admin' ? 'dipendente' : 'admin';
    if (!confirm(`Sei sicuro di voler cambiare il ruolo in ${nuovoRuolo.toUpperCase()} per ${dipendente.username}?`)) return;
    try {
        const response = await axios.patch(`http://localhost:8080/api/utenti/${dipendente.id}/ruolo`, { ruolo: nuovoRuolo }, { withCredentials: true });
        if (response.data.success) {
            dipendente.ruolo = nuovoRuolo;
        }
    } catch (error) {
        console.error("Errore nel cambio ruolo:", error);
    }
};

const loadReportByMonth = async () => {
    if (!selectedEmployee.value || !selectedPeriod.value) return;
    
    const [year, month] = selectedPeriod.value.split('-');
    const firstDay = `${year}-${month}-01`;
    const lastDay = new Date(parseInt(year), parseInt(month), 0).toLocaleDateString('sv-SE', { timeZone: 'Europe/Rome' });

    try {
        // Interroghiamo la rotta range per ottenere sia i task sia i cartellini del periodo
        const response = await axios.get('http://localhost:8080/api/attivita-progetti/range', {
            params: { start: firstDay, end: lastDay },
            withCredentials: true
        });

        const diarioGiornaliero = {};

        // Filtriamo i dati isolando solo quelli del dipendente selezionato
        const datiUtente = response.data.filter(item => item.user_id === selectedEmployee.value.id);

        datiUtente.forEach(item => {
            const dataGiorno = item.giorno; // "YYYY-MM-DD"
            const clienteName = item.cliente?.nome || 'Varie / Interne';
            const progettoName = item.progetto?.nome_progetto || 'N/D';
            
            // Creiamo una chiave unica composta da Giorno + Cliente + Progetto per gestire le giornate multi-task
            const key = `${dataGiorno}|${clienteName}|${progettoName}`;

            if (!diarioGiornaliero[key]) {
                diarioGiornaliero[key] = {
                    giorno: dataGiorno,
                    cliente: clienteName,
                    progetto: progettoName,
                    oreDichiarate: 0,
                    oreCartellino: 0
                };
            }

            // 1. Somma cumulativa delle ore investite sul task specifico
            diarioGiornaliero[key].oreDichiarate += parseFloat(item.ore_lavorate || 0);

            // 2. Calcolo dinamico delle ore totali da cartellino di quel giorno
            if (item.orario_entrata && item.orario_uscita) {
                const tEntrata = new Date(`${item.giorno} ${item.orario_entrata}`);
                const tUscita = new Date(`${item.giorno} ${item.orario_uscita}`);
                const diffMs = tUscita - tEntrata;
                if (diffMs > 0) {
                    diarioGiornaliero[key].oreCartellino = diffMs / (1000 * 60 * 60);
                }
            }
        });

        // Ordinamento cronologico dal giorno 1 alla fine del mese
        reportData.value = Object.values(diarioGiornaliero).sort((a, b) => a.giorno.localeCompare(b.giorno));
    } catch (error) {
        console.error("Errore generazione report giornaliero:", error);
    }
};

// 🚀 NUOVA LOGICA: GENERAZIONE REPORT REASSUNTIVO COMMERCIALISTA
const loadCommercialistaReport = async () => {
    if (!selectedPeriod.value || dipendenti.value.length === 0) return;
    
    loadingCommercialista.value = true;
    const [year, month] = selectedPeriod.value.split('-');
    const firstDay = `${year}-${month}-01`;
    const lastDay = new Date(parseInt(year), parseInt(month), 0).toLocaleDateString('sv-SE', { timeZone: 'Europe/Rome' });

    try {
        // Usiamo la rotta range che restituisce sia le attività che i cartellini timbrati
        const response = await axios.get('http://localhost:8080/api/attivita-progetti/range', {
            params: { start: firstDay, end: lastDay },
            withCredentials: true
        });

        const calcoliUtenti = {};
        
        // Inizializziamo la mappa per ogni dipendente censito
        dipendenti.value.forEach(d => {
            calcoliUtenti[d.id] = {
                id: d.id,
                nominativo: d.nome && d.cognome ? `${d.nome} ${d.cognome}` : d.username,
                codice_fiscale: d.codice_fiscale || 'N/D',
                iban: d.iban || 'N/D',
                tipo_contratto: d.tipo_contratto,
                oreDichiarateTask: 0,
                oreEffettiveCartellino: 0,
                giorniTimbrati: new Set()
            };
        });

        // Elaboriamo le righe inviate dal server per calcolare i totali incrociati
        response.data.forEach(item => {
            const uid = item.user_id;
            if (!calcoliUtenti[uid]) return;

            // 1. Somma ore dichiarate sui task
            calcoliUtenti[uid].oreDichiarateTask += parseFloat(item.ore_lavorate || 0);

            // 2. Somma ore da cartellino (Evitando duplicazioni sullo stesso giorno)
            if (item.orario_entrata && item.orario_uscita && !calcoliUtenti[uid].giorniTimbrati.has(item.giorno)) {
                calcoliUtenti[uid].giorniTimbrati.add(item.giorno);
                
                const tEntrata = new Date(`${item.giorno} ${item.orario_entrata}`);
                const tUscita = new Date(`${item.giorno} ${item.orario_uscita}`);
                const diffMs = tUscita - tEntrata;
                
                if (diffMs > 0) {
                    const oreCartellino = diffMs / (1000 * 60 * 60);
                    calcoliUtenti[uid].oreEffettiveCartellino += oreCartellino;
                }
            }
        });

        commercialistaReportData.value = Object.values(calcoliUtenti);
    } catch (error) {
        console.error("Errore caricamento report commercialista:", error);
    } finally {
        loadingCommercialista.value = false;
    }
};

watch(selectedPeriod, () => {
    if (isReportModalVisible.value) loadReportByMonth();
    if (isCommercialistaModalVisible.value) loadCommercialistaReport();
});

const openCommercialistaModal = () => {
    isCommercialistaModalVisible.value = true;
    loadCommercialistaReport();
};

const openReport = (dipendente) => {
    selectedEmployee.value = dipendente;
    if (periodOptions.value.length > 0) {
        selectedPeriod.value = periodOptions.value[0].value;
    }
    loadReportByMonth();
    isReportModalVisible.value = true;
};

const openAnagrafica = (dipendente) => {
    selectedEmployee.value = dipendente;
    formAnagrafica.value = { ...dipendente }; 
    isAnagraficaModalVisible.value = true;
};

const saveAnagrafica = async () => {
    try {
        let url = 'http://localhost:8080/api/profilo/aggiorna';
        if (!isSelf.value) {
            url = `http://localhost:8080/api/utenti/${formAnagrafica.value.id}/anagrafica`;
        }
        const response = await axios.put(url, formAnagrafica.value, { withCredentials: true });
        if (response.data.success) {
            messaggioSuccesso.value = true;
            setTimeout(() => { messaggioSuccesso.value = false; }, 2500);
            isAnagraficaModalVisible.value = false;
            fetchDipendenti(); 
        }
    } catch (error) {
        console.error("Errore salvataggio anagrafica:", error);
    }
};

const deleteDipendente = async (id, username) => {
    if (!confirm(`ATTENZIONE! Sei sicuro di voler eliminare permanentemente l'utente ${username}?`)) return;
    try {
        const response = await axios.delete(`http://localhost:8080/api/utenti/${id}`, { withCredentials: true });
        if (response.data.success) dipendenti.value = dipendenti.value.filter(d => d.id !== id);
    } catch (error) {
        alert("Impossibile eliminare l'utente.");
    }
};

const delay = (ms) => new Promise(resolve => setTimeout(resolve, ms));

const printReport = async () => {
    const report = document.getElementById('printable-report-dipendente');
    if (!report) return;
    isReportModalVisible.value = false;
    await nextTick();
    document.body.appendChild(report);
    report.classList.add('is-printing');
    await delay(250);
    window.print();
    report.classList.remove('is-printing');
};

// STAMPA DOCUMENTO COMMERCIALISTA GLOBALE
const printCommercialistaReport = async () => {
    const report = document.getElementById('printable-commercialista-report');
    if (!report) return;
    isCommercialistaModalVisible.value = false;
    await nextTick();
    document.body.appendChild(report);
    report.classList.add('is-printing');
    await delay(250);
    window.print();
    report.classList.remove('is-printing');
};

onMounted(async () => {
    generatePeriodOptions();
    await fetchMe();
    await fetchDipendenti();
});
</script>

<template>
    <div class="bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100 max-w-7xl mx-auto w-full p-3 md:p-4 screen-only">
        
        <Message v-if="messaggioSuccesso" severity="success" class="mb-4 animate-fade-in" :closable="false">
            Inquadramento contrattuale aggiornato correttamente!
        </Message>

        <div class="mb-4 flex flex-col gap-3 md:flex-row md:justify-between md:items-end border-b border-zinc-200 dark:border-zinc-800 pb-4">
            <div>
                <h1 class="text-lg md:text-xl font-bold text-zinc-900 dark:text-zinc-100 m-0 flex items-center gap-2">
                    <i class="pi pi-users text-blue-600"></i> Pannello Controllo Organico & HR
                </h1>
                <p class="text-zinc-500 dark:text-zinc-400 text-sm md:text-xs mt-1">Configura l'inquadramento contrattuale del team e monitora le schede anagrafiche.</p>
            </div>
            <Tag severity="info" class="mt-3 md:mt-0 font-bold text-xs px-2 py-1" :value="`${dipendenti.length} Dipendenti in forza`" />
        </div>

        <Card class="bg-white border border-zinc-200 dark:bg-zinc-900 dark:border-zinc-800 shadow-sm rounded-xl overflow-hidden">
            <template #content>
                <div class="mb-4 flex flex-col gap-4 px-3 pt-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex-1 flex items-center bg-white border border-zinc-200 rounded-xl px-3 py-2.5 shadow-sm dark:bg-zinc-950 dark:border-zinc-800 focus-within:border-emerald-500/60 transition duration-150 max-w-xl">
                        <i class="pi pi-search text-zinc-400 text-sm mr-2.5 flex-shrink-0"></i>
                        <input 
                            v-model="searchEmployeeQuery" 
                            placeholder="Ricerca dipendente per nome, cognome o ID account..." 
                            class="bg-transparent outline-none text-sm w-full text-zinc-700 dark:text-zinc-200" 
                        />
                    </div>
                    <Button 
                        label="Resoconto Mensile Commercialista" 
                        icon="pi pi-file-excel" 
                        class="p-button-success p-button-sm font-bold rounded-lg text-xs flex-shrink-0 h-fit" 
                        @click="openCommercialistaModal" 
                    />
                </div>
                
                <div class="space-y-3 md:hidden">
                    <div v-for="dipendente in filteredDipendenti" :key="dipendente.id" class="bg-zinc-50 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-3xl p-4 shadow-sm">
                        <div class="flex flex-col gap-2">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ dipendente.nome && dipendente.cognome ? `${dipendente.nome} ${dipendente.cognome}` : dipendente.username }}</div>
                                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">ID: {{ dipendente.username }}</div>
                                </div>
                                <Tag :value="dipendente.ruolo === 'admin' ? 'Admin' : 'Dipendente'" :severity="dipendente.ruolo === 'admin' ? 'success' : 'info'" class="text-[10px] px-2 uppercase font-bold tracking-wider" />
                            </div>
                            <div class="grid grid-cols-1 gap-2 text-sm">
                                <div class="flex flex-col gap-1">
                                    <span class="text-[10px] uppercase tracking-wider text-zinc-400">Contratto</span>
                                    <div class="text-zinc-700 dark:text-zinc-300 font-medium">{{ dipendente.tipo_contratto }}</div>
                                </div>
                                <div class="flex flex-col gap-1">
                                    <span class="text-[10px] uppercase tracking-wider text-zinc-400">Ore giornaliere</span>
                                    <div class="text-zinc-700 dark:text-zinc-300 font-medium">{{ dipendente.ore_contratto_giorno }} h</div>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2 pt-2">
                                <Button icon="pi pi-id-card" class="p-button-rounded p-button-sm p-button-text p-button-info" title="Vedi Anagrafica" @click="openAnagrafica(dipendente)" />
                                <Button :icon="dipendente.ruolo === 'admin' ? 'pi pi-user-minus' : 'pi pi-shield'" class="p-button-rounded p-button-sm p-button-text p-button-secondary" @click="toggleRuolo(dipendente)" />
                                <Button icon="pi pi-file-pdf" class="p-button-rounded p-button-sm p-button-text p-button-success" title="Esporta Report Ore" @click="openReport(dipendente)" />
                                <Button icon="pi pi-trash" class="p-button-rounded p-button-sm p-button-text p-button-danger" @click="deleteDipendente(dipendente.id, dipendente.username)" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="hidden md:block overflow-x-auto">
                    <DataTable :value="filteredDipendenti" responsiveLayout="scroll" class="p-datatable-sm text-sm min-w-[700px]" stripedRows hoverableRows>
                        <Column field="id" header="ID" class="w-12 font-mono text-zinc-500"></Column>
                        <Column header="Nominativo / Dipendente">
                            <template #body="slotProps">
                                <div class="flex flex-col">
                                    <span class="font-bold text-zinc-800 dark:text-zinc-200 text-sm">
                                        {{ slotProps.data.nome && slotProps.data.cognome ? `${slotProps.data.nome} ${slotProps.data.cognome}` : slotProps.data.username }}
                                    </span>
                                    <span class="text-[11px] text-zinc-400 font-mono">ID Account: {{ slotProps.data.username }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column header="Contratto Stabilito">
                            <template #body="slotProps">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-medium text-xs">{{ slotProps.data.tipo_contratto }}</span>
                                    <Tag :value="`${slotProps.data.ore_contratto_giorno}h / Giorno`" severity="secondary" class="text-[10px]" />
                                </div>
                            </template>
                        </Column>
                        <Column field="ruolo" header="Livello Privilegi">
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.ruolo === 'admin' ? 'Admin' : 'Dipendente'" :severity="slotProps.data.ruolo === 'admin' ? 'success' : 'info'" class="text-[9px] px-2 uppercase font-bold tracking-wider" />
                            </template>
                        </Column>
                        <Column header="Azioni" class="w-64 text-right">
                            <template #body="slotProps">
                                <div class="flex flex-wrap items-center gap-2 justify-end">
                                    <Button icon="pi pi-id-card" class="p-button-rounded p-button-text p-button-sm p-button-info" @click="openAnagrafica(slotProps.data)" />
                                    <Button :icon="slotProps.data.ruolo === 'admin' ? 'pi pi-user-minus' : 'pi pi-shield'" class="p-button-rounded p-button-text p-button-sm p-button-secondary" @click="toggleRuolo(slotProps.data)" />
                                    <Button icon="pi pi-file-pdf" class="p-button-rounded p-button-text p-button-sm p-button-success" @click="openReport(slotProps.data)" />
                                    <Button icon="pi pi-trash" class="p-button-rounded p-button-text p-button-sm p-button-danger" @click="deleteDipendente(slotProps.data.id, slotProps.data.username)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </div>
            </template>
        </Card>

        <Dialog v-model:visible="isAnagraficaModalVisible" header="📋 Scheda Operatore & Configurazione Inquadramento" modal class="w-11/12 md:w-7/12 lg:w-5/12">
            <div class="space-y-4 pt-2">
                <div class="p-3 bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-lg text-xs text-zinc-500 flex items-center gap-2">
                    <i class="pi pi-lock text-amber-500"></i>
                    <span v-if="isSelf">Stai guardando il tuo profilo personale. Tutti i campi sono sbloccati.</span>
                    <span v-else>Sicurezza GDPR: Le generalità personali dei dipendenti sono protette. Puoi modificare solo la sezione contrattuale sotto.</span>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Nome</label>
                        <InputText v-model="formAnagrafica.nome" :class="['w-full', { 'bg-zinc-50 dark:bg-zinc-950 opacity-70 cursor-not-allowed': !isSelf }]" :disabled="!isSelf" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Cognome</label>
                        <InputText v-model="formAnagrafica.cognome" :class="['w-full', { 'bg-zinc-50 dark:bg-zinc-950 opacity-70 cursor-not-allowed': !isSelf }]" :disabled="!isSelf" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Codice Fiscale</label>
                    <InputText v-model="formAnagrafica.codice_fiscale" :class="['w-full uppercase font-mono', { 'bg-zinc-50 dark:bg-zinc-950 opacity-70 cursor-not-allowed': !isSelf }]" :disabled="!isSelf" />
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Email</label>
                        <InputText v-model="formAnagrafica.email" :class="['w-full', { 'bg-zinc-50 dark:bg-zinc-950 opacity-70 cursor-not-allowed': !isSelf }]" :disabled="!isSelf" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Telefono</label>
                        <InputText v-model="formAnagrafica.telefono" :class="['w-full', { 'bg-zinc-50 dark:bg-zinc-950 opacity-70 cursor-not-allowed': !isSelf }]" :disabled="!isSelf" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">IBAN Accredito</label>
                    <InputText v-model="formAnagrafica.iban" :class="['w-full font-mono', { 'bg-zinc-50 dark:bg-zinc-950 opacity-70 cursor-not-allowed': !isSelf }]" :disabled="!isSelf" />
                </div>
                <div class="border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-4">
                    <h3 class="text-xs font-bold text-blue-500 uppercase tracking-wider mb-3">Inquadramento Aziendale (Editabile dall'Admin)</h3>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 bg-zinc-50 dark:bg-zinc-900 p-3 rounded-xl border border-zinc-200 dark:border-zinc-800">
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 mb-1">Tipo Contratto</label>
                            <Dropdown v-model="formAnagrafica.tipo_contratto" :options="tipiContrattoOptions" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 mb-1">Ore Giornaliere Attese</label>
                            <InputNumber v-model="formAnagrafica.ore_contratto_giorno" class="w-full" :min="1" :max="12" showButtons suffix=" ore" />
                        </div>
                    </div>
                </div>
            </div>
            <template #footer>
                <Button label="Annulla" class="p-button-text p-button-secondary p-button-sm rounded-lg" @click="isAnagraficaModalVisible = false" />
                <Button label="Salva Regole Contratto" icon="pi pi-save" class="p-button-success p-button-sm rounded-lg" @click="saveAnagrafica" />
            </template>
        </Dialog>

        <Dialog v-model:visible="isReportModalVisible" header="📋 Anteprima Consuntivo Mensile Operatore" modal class="w-11/12 md:w-8/12 lg:w-6/12 rounded-xl">
            <div v-if="selectedEmployee" class="space-y-4 pt-2">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-zinc-100 dark:bg-zinc-800 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 gap-3">
                    <div>
                        <span class="text-[10px] uppercase font-bold text-zinc-400 block tracking-wider">Dipendente esaminato</span>
                        <h3 class="text-base font-bold m-0 text-zinc-800 dark:text-zinc-100">
                            {{ selectedEmployee.nome && selectedEmployee.cognome ? `${selectedEmployee.nome} ${selectedEmployee.cognome}` : selectedEmployee.username }}
                        </h3>
                    </div>
                    <div class="flex flex-col min-w-52">
                        <span class="text-[10px] uppercase font-bold text-zinc-400 block tracking-wider mb-1">Seleziona Mese di Riferimento</span>
                        <Dropdown v-model="selectedPeriod" :options="periodOptions" optionLabel="label" optionValue="value" placeholder="Scegli Periodo" class="w-full text-xs font-semibold" />
                    </div>
                </div>

                <div v-if="reportData.length > 0" class="border border-zinc-200 dark:border-zinc-800 rounded-xl overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-[650px] w-full text-xs text-left border-collapse">
                            <thead>
                                <tr class="bg-zinc-50 dark:bg-zinc-950 text-zinc-500 font-bold border-b border-zinc-200 dark:border-zinc-800">
                                    <th class="p-3">Data Giorno</th>
                                    <th class="p-3">Cliente / Commessa</th>
                                    <th class="p-3 text-right">Ore Cartellino (Presenza)</th>
                                    <th class="p-3 text-right">Ore Dichiarate (Task)</th>
                                    <th class="p-3 text-center">Scostamento</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800 bg-white dark:bg-zinc-900 text-zinc-700 dark:text-zinc-300">
                                <tr v-for="(row, index) in reportData" :key="index" class="hover:bg-zinc-50/50">
                                    <td class="p-3 font-mono font-bold text-zinc-600 dark:text-zinc-400">
                                        {{ row.giorno ? row.giorno.split('-').reverse().join('/') : 'N/D' }}
                                    </td>
                                    <td class="p-3">
                                        <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ row.cliente }}</div>
                                        <div class="text-[10px] text-zinc-400">{{ row.progetto }}</div>
                                    </td>
                                    <td class="p-3 text-right font-mono font-semibold text-blue-600 dark:text-blue-400">
                                        {{ formatDecimalToHoursAndMinutes(row.oreCartellino) }}
                                    </td>
                                    <td class="p-3 text-right font-mono font-semibold text-emerald-600 dark:text-emerald-400">
                                        {{ formatDecimalToHoursAndMinutes(row.oreDichiarate) }}
                                    </td>
                                    <td class="p-3 text-center">
                                        <Tag 
                                            :value="Math.abs(row.oreCartellino - row.oreDichiarate) < 0.05 ? 'Quadrato' : formatDecimalToHoursAndMinutes(row.oreCartellino - row.oreDichiarate)"
                                            :severity="Math.abs(row.oreCartellino - row.oreDichiarate) < 0.05 ? 'success' : (row.oreCartellino > row.oreDichiarate ? 'warning' : 'danger')"
                                            class="text-[9px] px-1.5"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="bg-zinc-50 dark:bg-zinc-950 font-bold text-zinc-800 dark:text-zinc-200 border-t-2 border-zinc-200 dark:border-zinc-800">
                                    <td colspan="2" class="p-3 text-right text-xs uppercase tracking-wider">Totale Mensile Calcolato:</td>
                                    <td class="p-3 text-right font-mono text-xs font-bold text-blue-600">
                                        {{ formatDecimalToHoursAndMinutes(totalCartellinoHours) }}
                                    </td>
                                    <td class="p-3 text-right font-mono text-sm font-black text-emerald-600">
                                        {{ formatDecimalToHoursAndMinutes(totalReportHours) }}
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div v-else class="text-center text-zinc-400 italic text-xs py-14 bg-zinc-50/50 dark:bg-zinc-950/20 border border-dashed border-zinc-200 rounded-xl">
                    Nessuna attività lavorativa registrata da questo dipendente nel periodo di <strong>{{ currentMonthName }}</strong>.
                </div>
            </div>
            <template #footer>
                <Button label="Chiudi" class="p-button-text p-button-secondary p-button-sm rounded-lg" @click="isReportModalVisible = false" />
                <Button label="Stampa Foglio Ore (PDF)" icon="pi pi-print" class="p-button-success p-button-sm rounded-lg shadow-md" :disabled="reportData.length === 0" @click="printReport" />
            </template>
        </Dialog>

        <Dialog v-model:visible="isCommercialistaModalVisible" header="Plancia Rendicontazione Mensile HR per Studio Commercialista" modal class="w-11/12 md:w-10/12 lg:w-8/12 rounded-xl">
            <div class="space-y-4 pt-2">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-zinc-100 dark:bg-zinc-800 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 gap-4">
                    <div>
                        <h3 class="text-sm font-bold uppercase m-0 text-zinc-800 dark:text-zinc-100"><i class="pi pi-info-circle text-blue-500 mr-1"></i> Elaborazione Compensi & Stipendi</h3>
                        <p class="text-xs text-zinc-500 m-0 mt-0.5">Questo specchietto riassume i volumi orari mensili di tutti i dipendenti incrociando i dati del cartellino con i task.</p>
                    </div>
                    <div class="flex flex-col min-w-64">
                        <label class="text-[10px] uppercase font-bold text-zinc-400 mb-1 tracking-wider">Seleziona Mese Contabile</label>
                        <Dropdown v-model="selectedPeriod" :options="periodOptions" optionLabel="label" optionValue="value" placeholder="Scegli Periodo" class="w-full text-xs font-bold" />
                    </div>
                </div>

                <div v-if="loadingCommercialista" class="text-center py-12 text-xs italic text-zinc-400"><i class="pi pi-spin pi-spinner mr-2"></i> Elaborazione dati contabili in corso...</div>
                
                <div v-else-if="commercialistaReportData.length > 0" class="border border-zinc-200 dark:border-zinc-800 rounded-xl overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left border-collapse min-w-[700px]">
                            <thead>
                                <tr class="bg-zinc-50 dark:bg-zinc-950 font-bold border-b border-zinc-200 dark:border-zinc-800 text-zinc-600">
                                    <th class="p-3">Dipendente</th>
                                    <th class="p-3">Codice Fiscale</th>
                                    <th class="p-3">Contratto</th>
                                    <th class="p-3 text-right">Ore Cartellino (Presenza)</th>
                                    <th class="p-3 text-right">Ore Dichiarate (Task)</th>
                                    <th class="p-3">IBAN Accredito</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800 bg-white dark:bg-zinc-900 text-zinc-700 dark:text-zinc-300">
                                <tr v-for="row in commercialistaReportData" :key="row.id" class="hover:bg-zinc-50/60 transition">
                                    <td class="p-3 font-bold text-zinc-900 dark:text-zinc-100">{{ row.nominativo }}</td>
                                    <td class="p-3 font-mono text-[11px] uppercase">{{ row.codice_fiscale }}</td>
                                    <td class="p-3"><Tag :value="row.tipo_contratto" severity="secondary" class="text-[9px]" /></td>
                                    <td class="p-3 text-right font-mono font-bold text-blue-600">{{ formatDecimalToHoursAndMinutes(row.oreEffettiveCartellino) }}</td>
                                    <td class="p-3 text-right font-mono font-bold text-emerald-600">{{ formatDecimalToHoursAndMinutes(row.oreDichiarateTask) }}</td>
                                    <td class="p-3 font-mono text-[11px] text-zinc-500">{{ row.iban }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <template #footer>
                <Button label="Chiudi" class="p-button-text p-button-secondary p-button-sm rounded-lg" @click="isCommercialistaModalVisible = false" />
                <Button label="Esporta PDF per Commercialista" icon="pi pi-print" class="p-button-success p-button-sm rounded-lg shadow-md" :disabled="commercialistaReportData.length === 0" @click="printCommercialistaReport" />
            </template>
        </Dialog>
    </div>

    <div id="printable-report-dipendente" v-if="selectedEmployee" class="print-only" aria-hidden="true">
        <div class="report-header">
            <div>
                <p class="report-subtitle">Consuntivo Attività & Registro Ore Giornaliere Incrociate</p>
                <h1 class="report-title">Dipendente: <strong>{{ selectedEmployee?.nome && selectedEmployee?.cognome ? `${selectedEmployee.nome} ${selectedEmployee.cognome}` : selectedEmployee?.username }}</strong></h1>
                <p class="report-meta">Periodo analizzato: <strong>{{ currentMonthName }}</strong></p>
            </div>
            <div class="report-meta">
                <p><strong>STATUS: RENDICONTO HR CERTIFICATO</strong></p>
                <p>Generato il: {{ new Date().toLocaleDateString('it-IT') }}</p>
            </div>
        </div>
        <table class="report-table">
            <thead>
                <tr>
                    <th>Data Giorno</th>
                    <th>Cliente / Commessa</th>
                    <th class="text-right">Ore Presenza (Cartellino)</th>
                    <th class="text-right">Ore Lavorate (Task)</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(row, index) in reportData" :key="index">
                    <td style="font-family: monospace;">{{ row.giorno ? row.giorno.split('-').reverse().join('/') : 'N/D' }}</td>
                    <td><strong>{{ row.cliente }}</strong> ({{ row.progetto }})</td>
                    <td class="text-right" style="color: #1e3a8a;">{{ formatDecimalToHoursAndMinutes(row.oreCartellino) }}</td>
                    <td class="text-right" style="color: #064e3b;">{{ formatDecimalToHoursAndMinutes(row.oreDichiarate) }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="text-align: right; font-weight: bold;">Totale Volumi Orari del Mese:</td>
                    <td class="text-right" style="font-weight: bold;">{{ formatDecimalToHoursAndMinutes(totalCartellinoHours) }}</td>
                    <td class="text-right" style="font-weight: bold; color: #10b981;">{{ formatDecimalToHoursAndMinutes(totalReportHours) }}</td>
                </tr>
            </tfoot>
        </table>
        <div class="report-signatures">
            <div class="signature-box"><div class="signature-line"></div><span>Firma Dipendente</span></div>
            <div class="signature-box"><div class="signature-line"></div><span>Timbro Azienda e Direzione</span></div>
        </div>
    </div>

    <div id="printable-commercialista-report" class="print-only" aria-hidden="true">
        <div class="report-header">
            <div>
                <p class="report-subtitle">Rendiconto Mensile Ore Lavorate Organico (Studio Commercialista)</p>
                <h1 class="report-title">Prospetto Contabile Mensile Dipendenti</h1>
                <p class="report-meta">Mese Contabile di Riferimento: <strong>{{ currentMonthName }}</strong></p>
            </div>
            <div class="report-meta">
                <p><strong>DOCUMENTO DI TRASMISSIONE PAGHE E COMPENSI</strong></p>
                <p>Data export: {{ new Date().toLocaleDateString('it-IT') }}</p>
            </div>
        </div>
        <table class="report-table">
            <thead>
                <tr>
                    <th>Nominativo Dipendente</th>
                    <th>Codice Fiscale</th>
                    <th>Inquadramento</th>
                    <th class="text-right">Ore Totali Presenza (Cartellino)</th>
                    <th class="text-right">Ore Rendicontate (Task)</th>
                    <th>IBAN Accredito Stipendio</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in commercialistaReportData" :key="row.id">
                    <td style="font-weight: bold;">{{ row.nominativo }}</td>
                    <td style="font-family: monospace; font-size: 11px; text-transform: uppercase;">{{ row.codice_fiscale }}</td>
                    <td>{{ row.tipo_contratto }}</td>
                    <td class="text-right" style="font-weight: bold; color: #1e3a8a;">{{ formatDecimalToHoursAndMinutes(row.oreEffettiveCartellino) }}</td>
                    <td class="text-right" style="font-weight: bold; color: #064e3b;">{{ formatDecimalToHoursAndMinutes(row.oreDichiarateTask) }}</td>
                    <td style="font-family: monospace; font-size: 11px;">{{ row.iban }}</td>
                </tr>
            </tbody>
        </table>
        <div class="report-signatures" style="margin-top: 100px;">
            <div class="signature-box"><div class="signature-line"></div><span>Responsabile Risorse Umane</span></div>
            <div class="signature-box"><div class="signature-line"></div><span>Firma Legale Rappresentante</span></div>
        </div>
    </div>
</template>

<style scoped>
#printable-report-dipendente, #printable-commercialista-report { display: none !important; }
.print-only { display: none !important; }
@media print {
    .screen-only { display: none !important; }
    body, html { background: white !important; color: black !important; font-size: 11px !important; margin: 0 !important; padding: 0 !important; }
    #printable-report-dipendente.is-printing, #printable-commercialista-report.is-printing { display: block !important; position: absolute; top: 0; left: 0; width: 100%; font-family: Arial, sans-serif; }
    .report-header { display: flex; justify-content: space-between; align-items: flex-end; padding-bottom: 12px; margin-bottom: 25px; }
    .report-title { font-size: 20px; font-weight: bold; margin: 0; text-transform: uppercase; }
    .report-subtitle { margin: 4px 0 0 0; color: #334155; font-size: 12px; }
    .report-meta { text-align: right; font-size: 11px; }
    .report-table { width: 100%; border-collapse: collapse; margin-bottom: 40px; }
    .report-table th { background-color: #f1f5f9 !important; padding: 8px; font-weight: bold; text-align: left; font-size: 11px; }
    .report-table td { padding: 8px;  font-size: 11px; }
    .report-table tfoot td { padding: 10px 8px;  font-weight: bold; }
    .report-total-cell { font-size: 13px; font-weight: bold; }
    .report-signatures { display: flex; justify-content: space-between; margin-top: 60px; page-break-inside: avoid; }
    .signature-box { text-align: center; width: 220px; }
    .signature-line { height: 30px; margin-bottom: 6px; }
    .signature-box span { font-size: 10px; text-transform: uppercase; font-weight: bold; }
}
</style>