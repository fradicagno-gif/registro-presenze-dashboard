<script setup>
import { ref, computed } from 'vue';
import { useLayout } from "../composables/useLayout";
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Message from 'primevue/message';
import Tag from 'primevue/tag';
import Dropdown from 'primevue/dropdown';
import axios from 'axios';

const { isDarkMode, toggleDarkMode } = useLayout();

// Stato visibilità della modale unica delle Impostazioni
const isImpostazioniVisible = ref(false);
const messaggioSuccesso = ref(false);
const caricamento = ref(true);

// Stato dei dati dell'utente loggato
const profilo = ref({
    username: '',
    nome: '',
    cognome: '',
    codice_fiscale: '',
    email: '',
    telefono: '',
    iban: '',
    tipo_contratto: 'Full-Time',
    ore_contratto_giorno: 8,
    ruolo: ''
});

const tipiContrattoOptions = ['Full-Time', 'Part-Time', 'Apprendistato', 'Determinato', 'Co.Co.Co', 'Partita IVA'];

// LA MAGIA DEL CONTROLLO AMMINISTRATORE
const isAdmin = computed(() => {
    return profilo.value.ruolo && profilo.value.ruolo.toLowerCase() === 'admin';
});

// Recupera i dati del profilo
const fetchProfilo = async () => {
    caricamento.value = true;
    try {
        const response = await axios.get('http://localhost:8080/api/profilo', { withCredentials: true });
        const payload = response.data;

        profilo.value = {
            ...payload,
            tipo_contratto: payload.tipo_contratto || 'Full-Time',
            ore_contratto_giorno: parseInt(payload.ore_contratto_giorno) || 8
        };
    } catch (error) {
        console.error("Errore nel recupero del profilo:", error);
    } finally {
        caricamento.value = false;
    }
};

// Salva le modifiche
const salvaProfilo = async () => {
    try {
        const response = await axios.put('http://localhost:8080/api/profilo/aggiorna', profilo.value, { withCredentials: true });
        if (response.data.success) {
            messaggioSuccesso.value = true;
            setTimeout(() => { messaggioSuccesso.value = false; }, 3000);
            fetchProfilo(); 
        }
    } catch (error) {
        console.error("Errore salvataggio profilo:", error);
        alert("Impossibile aggiornare i dati.");
    }
};

const apriImpostazioni = async () => {
    axios.get('http://localhost:8080/api/manutenzione/chiusura-automatica', { withCredentials: true }).catch(e => {});
    fetchProfilo();
    isImpostazioniVisible.value = true;
};
</script>

<template>
    <div class="bg-surface-0 dark:bg-surface-900 p-6 rounded-2xl max-w-7xl mx-auto border border-surface-200 dark:border-surface-700 w-full screen-only">
        <div class="flex justify-between items-center">
            
            <div class="flex gap-4 items-center flex-1 ">
                <div class="flex flex-col">
                    <span class="text-sm text-surface-600 dark:text-surface-400 font-semibold">Benvenuto,</span>
                    <span class="text-lg font-bold text-surface-900 dark:text-surface-100">{{ profilo.nome }} {{ profilo.cognome }}</span>
                </div>
            </div>
            
            <div class="flex items-center gap-2">
                <Button
                    icon="pi pi-cog"
                    text
                    rounded
                    aria-label="Impostazioni di Sistema"
                    title="Centro di Controllo & Profilo"
                    @click="apriImpostazioni"
                />
            </div>
        </div>
    </div>

    <Dialog 
        v-model:visible="isImpostazioniVisible" 
        modal 
        header="⚙️ Centro Controllo & Impostazioni Personali" 
        :style="{ width: '65rem' }" 
        :breakpoints="{ '1199px': '85vw', '575px': '95vw' }"
        class="dark:bg-zinc-900 dark:text-zinc-100"
    >
        <Message v-if="messaggioSuccesso" severity="success" class="mb-4 animate-fade-in" :closable="false">
            Dati personali aggiornati con successo!
        </Message>

        <div v-if="caricamento" class="text-center py-12 text-zinc-400 italic">
            Inizializzazione del pannello di controllo...
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-2">
            
            <div class="md:col-span-2 space-y-4 bg-zinc-50/50 dark:bg-zinc-900/30 p-4 rounded-xl border border-zinc-200/60 dark:border-zinc-800">
                <div class="flex items-center justify-between border-b border-zinc-200 dark:border-zinc-800 pb-2 mb-2">
                    <span class="text-sm font-bold uppercase tracking-wider text-zinc-700 dark:text-zinc-300">Anagrafica Dipendente</span>
                    <Tag :value="profilo.ruolo" :severity="isAdmin ? 'success' : 'info'" class="uppercase text-[9px] font-mono" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Nome</label>
                        <InputText v-model="profilo.nome" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Cognome</label>
                        <InputText v-model="profilo.cognome" class="w-full" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Codice Fiscale</label>
                    <InputText v-model="profilo.codice_fiscale" class="w-full uppercase font-mono" maxLength="16" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Email</label>
                        <InputText v-model="profilo.email" class="w-full" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Telefono</label>
                        <InputText v-model="profilo.telefono" class="w-full" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">IBAN Accredito</label>
                    <InputText v-model="profilo.iban" class="w-full font-mono" />
                </div>

                <div class="border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-4">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold text-blue-500 uppercase tracking-wider m-0">Inquadramento Aziendale</h3>
                        <span v-if="isAdmin" class="text-[11px] text-emerald-500 font-semibold flex items-center gap-1">
                            <i class="pi pi-unlock text-[10px]"></i> Sbloccato (Sei Admin)
                        </span>
                        <span v-else class="text-[11px] text-zinc-400 flex items-center gap-1">
                            <i class="pi pi-lock text-[10px]"></i> Sola Lettura (HR)
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 bg-white dark:bg-zinc-900 p-3 rounded-xl border border-zinc-200 dark:border-zinc-800">
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 mb-1">Tipo Contratto</label>
                            <Dropdown v-model="profilo.tipo_contratto" :options="tipiContrattoOptions" :disabled="!isAdmin" class="w-full" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-zinc-500 mb-1">Ore Giornaliere Contrattuali</label>
                            <InputNumber v-model="profilo.ore_contratto_giorno" :disabled="!isAdmin" class="w-full" :min="1" :max="12" showButtons suffix=" ore" />
                        </div>
                    </div>
                </div>

                <div class="pt-2 text-right">
                    <Button label="Salva Profilo" icon="pi pi-check" class="p-button-success p-button-sm rounded-lg" @click="salvaProfilo" />
                </div>
            </div>

            <div class="space-y-4 bg-zinc-50/50 dark:bg-zinc-900/30 p-4 rounded-xl border border-zinc-200/60 dark:border-zinc-800 h-fit">
                <div class="border-b border-zinc-200 dark:border-zinc-800 pb-2 mb-2">
                    <span class="text-sm font-bold uppercase tracking-wider text-zinc-700 dark:text-zinc-300">Stile & Tema</span>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-zinc-400 mb-1.5">Modalità Interfaccia</label>
                    <button
                        type="button"
                        class="w-full h-11 flex items-center justify-center gap-2 rounded-xl border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-all font-medium text-sm text-zinc-800 dark:text-zinc-200"
                        @click="toggleDarkMode"
                    >
                        <i :class="['pi text-sm', { 'pi-moon text-indigo-500': isDarkMode, 'pi-sun text-amber-500': !isDarkMode }]" />
                        <span>Attiva Tema {{ isDarkMode ? 'Chiaro' : 'Scuro' }}</span>
                    </button>
                </div>

            </div>

        </div>
    </Dialog>
</template>