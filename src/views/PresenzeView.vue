<script setup>
import { ref, computed, onMounted } from 'vue';
import Card from 'primevue/card';
import DatePicker from 'primevue/datepicker';
import Breadcrumb from 'primevue/breadcrumb';
import Button from 'primevue/button';
import PresenzeForm from '../components/presenze/PresenzeForm.vue';
import WeeklyTeamView from '../components/presenze/WeeklyTeamView.vue';
import ClientiTableView from './ClientiTableView.vue';
import ClientiAdminView from '../components/presenze/ClientiAdminView.vue';
import Dialog from 'primevue/dialog'; 

import DipendentiView from '../components/presenze/DipendentiView.vue'; 
import axios from 'axios';

const userRuolo = ref(localStorage.getItem('user_ruolo') || 'dipendente');
const renderKey = ref(0); 

// 🚀 MODIFICATO: Ora memorizza gli oggetti completi { giorno, tipo } invece di sole stringhe
const storicoAttivitaList = ref([]);

const isAdmin = computed(() => {
    return userRuolo.value && userRuolo.value.toLowerCase() === 'admin';
});

const selectedDate = ref(null);
const showForm = ref(false);
const viewMode = ref('individual'); 

const isTableVisible = ref(false); 
const adminRef = ref(null);
const tableRef = ref(null);

// 🚀 MODIFICATO: Recupera lo storico completo con gestione delle priorità per ogni data
const fetchStoricoCartellini = async () => {
    // Mappa delle priorità: numeri più alti = priorità più alta
    const PRIORITA_TIPI = {
        'F': 6, // Ferie (massima priorità)
        'M': 5, // Malattia
        'P': 4, // Permesso Retribuito
        'C': 3, // Corso
        '/': 2, // Festività
        'A': 1  // Attività Standard (minima priorità)
    };

    try {
        // Chiamiamo l'endpoint che restituisce le attività/presenze caricate sul calendario
        const response = await axios.get('http://localhost:8080/api/attivita-progetti', { withCredentials: true });
        
        // Raggruppiamo per giorno e manteniamo solo l'evento con priorità massima
        const mapGiorniPrioritari = {};
        response.data.forEach(p => {
            const giorno = p.giorno.trim(); // Rimuoviamo spazi bianchi
            const tipoPrioritaria = PRIORITA_TIPI[p.tipo] || 0;
            
            // Se non esiste ancora il giorno o il nuovo tipo ha priorità maggiore, lo aggiungiamo
            if (!mapGiorniPrioritari[giorno] || PRIORITA_TIPI[mapGiorniPrioritari[giorno].tipo] < tipoPrioritaria) {
                mapGiorniPrioritari[giorno] = { giorno, tipo: p.tipo };
            }
        });
        
        // Convertiamo la mappa in array
        storicoAttivitaList.value = Object.values(mapGiorniPrioritari);
    } catch (error) {
        console.error("Errore nel recupero storico per il calendario:", error);
        
        // Paracadute: se l'endpoint sopra non è quello principale delle attività registrate, 
        // ripieghiamo su attendance/list mappando il tipo come 'A' (Attività Standard)
        try {
            const resFallback = await axios.get('http://localhost:8080/attendance/list', { withCredentials: true });
            storicoAttivitaList.value = resFallback.data.map(p => ({ 
                giorno: (p.giorno || '').trim(), 
                tipo: 'A' 
            }));
        } catch (err) {
            console.error("Fallback fallito:", err);
        }
    }
};

onMounted(async () => {
    try {
        const response = await axios.get('http://localhost:8080/me', { withCredentials: true });
        if (response.data && response.data.success) {
            userRuolo.value = response.data.user.ruolo;
            localStorage.setItem('user_ruolo', response.data.user.ruolo);
            renderKey.value++;
        }
        await fetchStoricoCartellini();
    } catch (error) {
        console.error("Errore di sincronizzazione ruolo utente:", error);
    }
});

// Funzione helper per formattare la data nel formato del DB (YYYY-MM-DD)
const getFormatoDB = (dateObj) => {
    if (!dateObj) return '';
    let yyyy, mm, dd;
    if (dateObj instanceof Date) {
        yyyy = dateObj.getFullYear();
        mm = String(dateObj.getMonth() + 1).padStart(2, '0');
        dd = String(dateObj.getDate()).padStart(2, '0');
    } else {
        yyyy = dateObj.year;
        mm = String(dateObj.month + 1).padStart(2, '0');
        dd = String(dateObj.day).padStart(2, '0');
    }
    return `${yyyy}-${mm}-${dd}`;
};

// 🚀 NUOVA FUNZIONE: Restituisce le classi CSS di bordo, testo e pallino in base alla tipologia inserita
const getStileGiornoRegolamentato = (dateObj) => {
    const dataFormatoDB = getFormatoDB(dateObj).trim();
    const registroGiorno = storicoAttivitaList.value.find(p => 
        (p.giorno || '').trim() === dataFormatoDB
    );
    
    if (!registroGiorno) return { boxClass: '', dotClass: '' };

    // Qui mappiamo i codici uguali a quelli definiti nel PresenzeForm
    switch (registroGiorno.tipo) {
        case 'A': // Attività Standard
            return { 
                boxClass: 'border-2 border-emerald-500 font-extrabold text-emerald-600 dark:text-emerald-400', 
                dotClass: 'bg-emerald-500' 
            };
        case 'F': // Ferie
            return { 
                boxClass: 'border-2 border-blue-600 font-extrabold text-blue-600 dark:text-blue-400 bg-blue-500/5', 
                dotClass: 'bg-blue-600' 
            };
        case 'P': // Permesso Retribuito
            return { 
                boxClass: 'border-2 border-sky-400 font-extrabold text-sky-500 dark:text-sky-400 bg-sky-400/5', 
                dotClass: 'bg-sky-400' 
            };
        case 'M': // Malattia
            return { 
                boxClass: 'border-2 border-amber-400 font-extrabold text-amber-500 dark:text-amber-400 bg-amber-400/5', 
                dotClass: 'bg-amber-400' 
            };
        case 'C': // Corso
            return { 
                boxClass: 'border-2 border-orange-400 font-extrabold text-orange-500 dark:text-orange-400 bg-orange-400/5', 
                dotClass: 'bg-orange-400' 
            };
        case '/': // Festività
            return { 
                boxClass: 'border-2 border-red-600 font-extrabold text-red-600 dark:text-red-400 bg-red-600/5', 
                dotClass: 'bg-red-600' 
            };
        default: // Qualsiasi altro permesso (ALTRO, Legge 104, Lutto ecc.)
            return { 
                boxClass: 'border-2 border-zinc-400 font-extrabold text-zinc-500 dark:text-zinc-400 bg-zinc-500/5', 
                dotClass: 'bg-zinc-400' 
            };
    }
};

// Funzione legacy mantenuta per compatibilità con il Form (vede se c'è almeno un record 'A' o presenza generica)
const haTimbratoInQuestoGiorno = (dateObj) => {
    const dataFormatoDB = getFormatoDB(dateObj).trim();
    return storicoAttivitaList.value.some(p => (p.giorno || '').trim() === dataFormatoDB);
};

const onDateSelect = (date) => {
    if (isRedDay(date)) {
        alert("⚠️ Giornata Festiva/Weekend: Registro attività bloccato di Sabato e Domenica.");
        selectedDate.value = null;
        return;
    }
    selectedDate.value = date;
    isTableVisible.value = false; 
    showForm.value = true;        
};

const isRedDay = (date) => {
    if (!date) return false;
    const day = date instanceof Date ? date.getDay() : new Date(date.year, date.month, date.day).getDay();
    return day === 0 || day === 6;
};

const breadcrumbItems = computed(() => {
    const items = [
        { label: 'Registro presenza', icon: 'pi pi-user', mode: 'individual', command: () => { viewMode.value = 'individual'; } }
    ];
    if (isAdmin.value) {
        items.push({ label: 'Mostra tutti i dipendenti', icon: 'pi pi-users', mode: 'team', command: () => { viewMode.value = 'team'; showForm.value = false; } });
        items.push({ label: 'Anagrafica & Ruoli Team', icon: 'pi pi-id-card', mode: 'hr', command: () => { viewMode.value = 'hr'; showForm.value = false; isTableVisible.value = false; } });
    }
    return items;
});

const openNewClientDialog = () => { adminRef.value?.openNewClientDialog(); };
const toggleTable = () => { isTableVisible.value = !isTableVisible.value; };
const onChildRefresh = () => { tableRef.value?.fetchClients(); };

// Rinfresca il calendario quando chiudi la modale (dopo aver salvato un'attività)
const handleFormClosed = async () => {
    showForm.value = false;
    await fetchStoricoCartellini();
};
</script>

<template>
    <div :key="renderKey" class="min-h-screen bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100 p-4">
        <Card class="bg-white border border-zinc-200 dark:bg-zinc-900 dark:border-zinc-800 shadow-sm">
            <template #title>
                <div class="flex items-center justify-start gap-1">
                    <Breadcrumb :model="breadcrumbItems" class="bg-transparent border-none p-0 custom-breadcrumb">
                        <template #separator><span class="text-zinc-400 dark:text-zinc-600 mx-3">|</span></template>
                        <template #item="{ item }">
                            <button type="button" @click="item.command" :class="['px-3 py-1.5 rounded-lg transition-all duration-200 flex items-center gap-2 font-medium', viewMode === item.mode ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 shadow-sm' : 'text-zinc-600 hover:text-zinc-900 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:text-zinc-200 dark:hover:bg-zinc-800']">
                                <i :class="[item.icon, 'text-sm']"></i><span>{{ item.label }}</span>
                            </button>
                        </template>
                    </Breadcrumb>
                </div>
            </template>

            <template #subtitle>
                <div class="text-sm text-zinc-500 dark:text-zinc-400">
                    <span v-if="viewMode === 'individual'">Seleziona una data, e compila i tuoi dati di presenza</span>
                    <span v-else-if="viewMode === 'team' && isAdmin">Visualizza le presenze settimanali di tutto il team</span>
                    <span v-else-if="viewMode === 'hr' && isAdmin">Pannello di controllo del personale: modifica i permessi e scarica i consuntivi ore</span>
                </div>
            </template>
            
            <template #content>
                <div class="space-y-6" v-if="viewMode === 'individual'">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 p-2 items-start">
                        
                        <div class="md:col-span-2 flex justify-center md:justify-end border-l-0 md:border-l border-zinc-200 dark:border-zinc-800 pl-0 md:pl-6">                        
                            <DatePicker 
                                v-model="selectedDate" 
                                @date-select="onDateSelect" 
                                inline 
                                showOtherMonths 
                                class="border-none bg-transparent w-full"
                            >
                                <template #date="slotProps">
                                    <div :class="[
                                        'w-9 h-9 flex flex-col items-center justify-center rounded-full transition-all relative text-xs',
                                        isRedDay(slotProps.date) ? 'text-red-500 font-bold bg-red-500/5' : '',
                                        getStileGiornoRegolamentato(slotProps.date).boxClass
                                    ]">
                                        <span>{{ slotProps.date.day }}</span>
                                        <span 
                                            v-if="getStileGiornoRegolamentato(slotProps.date).dotClass" 
                                            :class="['w-1 h-1 rounded-full absolute bottom-0.5', getStileGiornoRegolamentato(slotProps.date).dotClass]"
                                        ></span>
                                    </div>
                                </template>
                            </DatePicker>
                        </div>

                        <div class="space-y-4 md:col-span-1" v-if="isAdmin">
                            <div class="text-xs font-bold uppercase tracking-wider text-zinc-400 mb-2">Pannello Amministratore</div>
                            <div class="flex flex-col gap-3 w-full">
                                <Button label="Aggiungi Cliente" icon="pi pi-plus" class="p-button-success w-full py-3 font-semibold shadow-sm" @click="openNewClientDialog" />
                                <Button :label="isTableVisible ? 'Nascondi tutti i clienti' : 'Mostra tutti i clienti'" :icon="isTableVisible ? 'pi pi-eye-slash' : 'pi pi-list'" class="p-button-info w-full py-3 font-semibold shadow-sm" @click="toggleTable" />
                            </div>
                        </div>

                        <div class="space-y-4 md:col-span-1 p-4 bg-zinc-50 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-xl" v-else>
                            <div class="text-xs font-bold uppercase tracking-wider text-zinc-400 flex items-center gap-1.5 mb-1">
                                <i class="pi pi-info-circle text-blue-500"></i> Legenda Colorazione Registro
                            </div>
                            <div class="text-xs space-y-2 text-zinc-600 dark:text-zinc-400">
                                <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-emerald-500 block"></span> <span>Attività Lavorativa (A)</span></div>
                                <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-blue-600 block"></span> <span>Ferie Pianificate/Godute (F)</span></div>
                                <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-sky-400 block"></span> <span>Permessi Retribuiti (P)</span></div>
                                <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-amber-400 block"></span> <span>Malattia Notificata (M)</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="viewMode === 'team' && isAdmin" class="animate-fade-in"><WeeklyTeamView /></div>
                <div v-if="viewMode === 'hr' && isAdmin" class="animate-fade-in mt-2"><DipendentiView /></div>
            </template>
        </Card>

        <ClientiAdminView v-if="isAdmin" ref="adminRef" @refresh="onChildRefresh" />

        <Dialog 
            v-model:visible="showForm" 
            modal 
            :header="'Inserimento Presenza del ' + (selectedDate ? selectedDate.toLocaleDateString('it-IT') : '')" 
            :style="{ width: '50rem' }" 
            :breakpoints="{ '1199px': '75vw', '575px': '90vw' }"
            class="dark:bg-zinc-900 dark:text-zinc-100"
        >
            <div v-if="selectedDate" class="pt-2">
                <PresenzeForm 
                    :date="selectedDate" 
                    :ha-cartellino="haTimbratoInQuestoGiorno(selectedDate)"
                    @close-form="handleFormClosed" 
                />
            </div>
        </Dialog>

        <Dialog v-if="isAdmin" v-model:visible="isTableVisible" modal header="Anagrafica Clienti & Progetti" :style="{ width: '80vw' }" :breakpoints="{ '1199px': '90vw', '575px': '95vw' }" class="dark:bg-zinc-900 dark:text-zinc-100">
            <div class="pt-4"><ClientiTableView ref="tableRef" /></div>
        </Dialog>
    </div>
</template>
