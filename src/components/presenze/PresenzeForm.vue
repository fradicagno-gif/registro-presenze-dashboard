<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Button from 'primevue/button';
import Textarea from 'primevue/textarea';
import axios from 'axios';

const props = defineProps(['date']); 
const emit = defineEmits(['close-form']);

// Stato del form
const selectedType = ref(null); 
const clienteSelezionato = ref(null); 
const commessaSelezionata = ref(null); 
const sede = ref('');
const ore = ref(''); 
const note = ref('');
const specifica = ref('');

// Traccia se l'utente ha timbrato il cartellino oggi
const haTimbratoCartellino = ref(false);
const caricamentoVerifica = ref(true);

// Liste Dati Dinamiche dal Database
const clientiList = ref([]); 
const commesseFiltrate = ref([]); 

// La lista originaria completa di tutte le tipologie
const attendanceTypes = ref([
  { label: 'Attività', code: 'A', bgColor: 'bg-green-500', textColor: 'text-white' },
  { label: 'Permesso Retribuito', code: 'P', bgColor: 'bg-sky-400', textColor: 'text-black' },
  { label: 'Corso', code: 'C', bgColor: 'bg-orange-400', textColor: 'text-black' },
  { label: 'Ferie', code: 'F', bgColor: 'bg-blue-600', textColor: 'text-white' },
  { label: 'Malattia', code: 'M', bgColor: 'bg-yellow-400', textColor: 'text-white' },
  { label: 'Festività', code: '/', bgColor: 'bg-red-600', textColor: 'text-black' },
  { label: 'Donazione/Elezione', code: 'D', bgColor: 'bg-purple-400', textColor: 'text-white' },
  { label: 'Maternità', code: 'M', bgColor: 'bg-pink-400', textColor: 'text-white' },
  { label: 'Congedo Parentale', code: 'CP', bgColor: 'bg-gray-400', textColor: 'text-white' },
  { label: 'Sciopero', code: 'S', bgColor: 'bg-gray-600', textColor: 'text-white' },
  { label: 'Legge 104', code: 'L104', bgColor: 'bg-teal-400', textColor: 'text-white' },
  { label: 'Lutto', code: 'LT', bgColor: 'bg-gray-800', textColor: 'text-white' },
  { label: 'Licenza Matrimoniale', code: 'LM', bgColor: 'bg-indigo-400', textColor: 'text-white' },
  { label: 'Permesso Sindacale Retribuito', code: 'PSR', bgColor: 'bg-cyan-400', textColor: 'text-white' },
  { label: 'altro', code: 'ALTRO', bgColor: 'bg-gray-500', textColor: 'text-white' }
]);

// 🚀 COMPUTED MAGICA: Se l'utente non ha timbrato il cartellino, filtriamo e nascondiamo del tutto la voce "Attività" (A)
const filteredAttendanceTypes = computed(() => {
    if (!haTimbratoCartellino.value) {
        return attendanceTypes.value.filter(opt => opt.code !== 'A');
    }
    return attendanceTypes.value;
});

const sediOptions = ref([
  { label: 'Roma (RM)', value: 'Roma (RM)' }, 
  { label: 'Bari (BA)', value: 'Bari (BA)' }, 
  { label: 'Mesagne (BR)', value: 'Mesagne (BR)' }, 
  { label: 'Smart Working', value: 'Smart Working' }
]);

const isAttivita = computed(() => selectedType.value?.code === 'A');
const isAltro = computed(() => selectedType.value?.code === 'ALTRO');

// FUNZIONE DI VERIFICA CARTELLINO: Controlla se esiste una timbratura in quella data
const verificaPresenzaCartellino = async () => {
    if (!props.date) return;
    caricamentoVerifica.value = true;
    try {
        const d = new Date(props.date);
        const dataFormattata = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        
        const response = await axios.get('http://localhost:8080/attendance/list', { withCredentials: true });
        const trovato = response.data.some(p => p.giorno === dataFormattata);
        haTimbratoCartellino.value = trovato;

        if (trovato) {
            const tipoAttivita = attendanceTypes.value.find(opt => opt.code === 'A');
            if (tipoAttivita) {
                selectedType.value = tipoAttivita;
            }
        } else {
            selectedType.value = null;
        }

    } catch (error) {
        console.error("Errore verifica cartellino:", error);
        haTimbratoCartellino.value = false;
        selectedType.value = null;
    } finally {
        caricamentoVerifica.value = false;
    }
};

watch(selectedType, (newType) => {
    if (!newType || newType.code !== 'A') {
        ore.value = '0';
    } else {
        ore.value = '';
    }
});

const loadFormData = async () => {
    try {
        const response = await axios.get('http://localhost:8080/api/form-data', { withCredentials: true });
        clientiList.value = response.data.clienti || [];
    } catch (error) {
        console.error("Errore nel caricamento dei dati anagrafici:", error);
    }
};

watch(() => props.date, () => {
    verificaPresenzaCartellino();
}, { immediate: true });

onMounted(() => {
    loadFormData();
    verificaPresenzaCartellino();
});

watch(clienteSelezionato, async (newClienteId) => {
    commessaSelezionata.value = null; 
    commesseFiltrate.value = [];
    if (!newClienteId) return;
    try {
        const response = await axios.get(`http://localhost:8080/api/clienti/${newClienteId}`, { withCredentials: true });
        if (response.data && Array.isArray(response.data.progetti)) {
            commesseFiltrate.value = response.data.progetti.filter(p => p.attivo === 1 || p.attivo === true);
        }
    } catch (error) {
        console.error("Errore nel recupero delle commesse del cliente:", error);
    }
});

const handleSubmit = async () => {
    if (!selectedType.value) {
        alert("Seleziona una tipologia di presenza!");
        return;
    }
    
    if (selectedType.value.code === 'A' && !haTimbratoCartellino.value) {
        alert("Blocco Sicurezza: Impossibile caricare ore di attività lavorativa. Non risulta nessuna timbratura di presenza sul cartellino per questo giorno.");
        return;
    }

    try {
        const d = new Date(props.date);
        const dataFormattata = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

        const payload = {
            tipo: selectedType.value.code,
            giorno: dataFormattata,
            ore_lavorate: isAttivita.value ? ore.value : 0,
            cliente_id: isAttivita.value ? clienteSelezionato.value : null,
            progetto_id: isAttivita.value ? commessaSelezionata.value : null,
            sede: isAttivita.value ? sede.value : null,
            note: isAltro.value ? `${specifica.value} - ${note.value}` : note.value || null
        };

        const response = await axios.post('http://localhost:8080/api/attivita-progetti', payload, { withCredentials: true });
        
        if (response.data.success) {
            alert("Attività registrata correttamente nel database!");
            emit('close-form');
            selectedType.value = null;
            clienteSelezionato.value = null;
            commessaSelezionata.value = null;
            sede.value = '';
            ore.value = '0';
            note.value = '';
            specifica.value = '';
        }
    } catch (error) {
        console.error("Errore durante il salvataggio:", error);
        alert("Errore di validazione: " + (error.response?.data?.message || "Verifica i dati inseriti."));
    }
};
</script>

<template>
    <Card class="shadow-sm border border-zinc-200 dark:border-zinc-800">
        <template #title>
            <div class="flex items-center gap-2 text-zinc-800 dark:text-zinc-200 text-base md:text-lg font-semibold">
                <i class="pi pi-calendar-plus text-blue-500"></i>
                Compilazione Giornaliera Attività
            </div>
        </template>
        <template #content>
            <div class="grid grid-cols-1 gap-3 md:gap-4">
                
                <div v-if="!caricamentoVerifica" :class="[
                    'p-2 md:p-3 rounded-lg border text-xs font-semibold flex items-center gap-2 animate-fade-in',
                    haTimbratoCartellino 
                        ? 'bg-green-500/10 text-green-600 border-green-500/20' 
                        : 'bg-amber-500/10 text-amber-600 border-amber-500/20'
                ]">
                    <i :class="haTimbratoCartellino ? 'pi pi-check-circle' : 'pi pi-exclamation-triangle'"></i>
                    <span v-if="haTimbratoCartellino">Timbratura cartellino rilevata. Puoi inserire sia ore di attività che giustificativi.</span>
                    <span v-else>Nessuna presenza rilevata sul cartellino oggi. Puoi registrare solo giustificativi (Ferie, Malattia, Permessi...).</span>
                </div>

                <div>
                    <label class="block text-xs md:text-sm font-medium mb-1 text-zinc-500 dark:text-zinc-400">Tipologia Registro</label>
                    
                    <Dropdown 
                        v-model="selectedType" 
                        :options="filteredAttendanceTypes" 
                        optionLabel="label" 
                        placeholder="Seleziona Tipologia" 
                        class="w-full"
                    >
                        <template #value="slotProps">  
                            <div v-if="slotProps.value" class="flex items-center gap-2">
                                <span :class="[slotProps.value.bgColor, slotProps.value.textColor, 'w-8 h-6 flex items-center justify-center rounded text-[10px] font-bold uppercase']">
                                    {{ slotProps.value.code }}
                                </span>
                                <span>{{ slotProps.value.label }}</span>
                            </div>
                            <span v-else>{{ slotProps.placeholder }}</span>
                        </template>
                        <template #option="slotProps">
                            <div class="flex items-center gap-2">
                                <span :class="[slotProps.option.bgColor, slotProps.option.textColor, 'w-8 h-6 flex items-center justify-center rounded text-[10px] font-bold uppercase']">
                                    {{ slotProps.option.code }}
                                </span>
                                <span>{{ slotProps.option.label }}</span>
                            </div>
                        </template>
                    </Dropdown>
                </div>

                <div v-if="isAttivita" class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-4 animate-fade-in">
                    <div class="col-span-2 md:col-span-1">
                        <label class="block text-xs md:text-sm font-medium mb-1 text-zinc-500 dark:text-zinc-400">Cliente Azienda</label>
                        <Dropdown 
                            v-model="clienteSelezionato" 
                            :options="clientiList" 
                            optionLabel="nome" 
                            optionValue="id" 
                            placeholder="Seleziona Cliente" 
                            class="w-full" 
                        />
                    </div>
                    <div class="col-span-2 md:col-span-1">
                        <label class="block text-xs md:text-sm font-medium mb-1 text-zinc-500 dark:text-zinc-400">Commessa / Progetto</label>
                        <Dropdown 
                            v-model="commessaSelezionata" 
                            :options="commesseFiltrate" 
                            optionLabel="nome_progetto" 
                            optionValue="id" 
                            placeholder="Seleziona Progetto" 
                            class="w-full"
                            :disabled="!clienteSelezionato" 
                        />
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs md:text-sm font-medium mb-1 text-zinc-500 dark:text-zinc-400">Sede di Lavoro</label>
                        <Dropdown v-model="sede" :options="sediOptions" optionLabel="label" optionValue="value" placeholder="Seleziona Luogo" class="w-full" />
                    </div>
                </div>

                <div v-if="isAltro" class="col-span-2 animate-fade-in">
                    <label for="specifica" class="block text-xs md:text-sm font-medium mb-1 text-orange-500">
                        Specifica il tipo di attività / permesso
                    </label>
                    <InputText 
                        id="specifica" 
                        v-model="specifica" 
                        placeholder="Es: Donazione sangue, Concorso..." 
                        class="w-full border-orange-400 dark:border-orange-500" 
                    />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 md:gap-4">
                    <div class="md:col-span-1">
                        <label class="block text-xs md:text-sm font-medium mb-1 text-zinc-500 dark:text-zinc-400">Ore Lavorate</label>
                        <InputText
                            v-model="ore"
                            type="number"
                            class="w-full"
                            :disabled="!isAttivita"
                        />
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs md:text-sm font-medium mb-1 text-zinc-500 dark:text-zinc-400">Note aggiuntive / Dettaglio attività</label>
                        <Textarea v-model="note" rows="1" autoResize class="w-full" placeholder="Dettagli sulle attività svolte..." />
                    </div>
                </div>

                <div class="mt-2 md:mt-4">
                    <Button label="Salva Attività Giornaliera" icon="pi pi-check" @click="handleSubmit" class="w-full p-button-success py-2 md:py-2.5 font-semibold shadow-sm" />
                </div>
            </div>
        </template>
    </Card>
</template>