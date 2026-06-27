<script setup>
import { ref, onMounted, computed, reactive } from 'vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import InputText from 'primevue/inputtext';
import Textarea from 'primevue/textarea';
import Dialog from 'primevue/dialog';
import axios from 'axios';

const API_BASE_URL = 'http://localhost:8080/api/clienti';

// --- STATI REATTIVI ---
const clientiList = ref([]);
const searchClientQuery = ref('');
const loading = ref(false);

// Stati Visibilità Modali Unificati
const isFormDialogVisible = ref(false);
const isDetailDialogVisible = ref(false);
const isSingleProjectDialogVisible = ref(false);
const isFormProjectDialogVisible = ref(false);

const isEditing = ref(false);
const currentClientId = ref(null);
const selectedClientDetails = ref({ progetti: [] }); 

// Il tuo modello reattivo completo per la creazione/modifica cliente
const formFields = reactive({
    nome: '',
    partita_iva: '',
    sede_legale: '',
    referente_operativo_nome: '',
    referente_operativo_email: '',
    referente_operativo_telefono: '',
    referente_amministrativo_email: '',
    note_commerciali: '',
    attivo: 1,
    progetti: []
});

const resetForm = () => {
    formFields.nome = '';
    formFields.partita_iva = '';
    formFields.sede_legale = '';
    formFields.referente_operativo_nome = '';
    formFields.referente_operativo_email = '';
    formFields.referente_operativo_telefono = '';
    formFields.referente_amministrativo_email = '';
    formFields.note_commerciali = '';
    formFields.attivo = 1;
    formFields.progetti = [];
    currentClientId.value = null;
    isEditing.value = false;
};

// --- 1. LETTURA COMPLETA CLIENTI (GET ALL) ---
const fetchClienti = async () => {
    loading.value = true;
    try {
        const response = await axios.get(API_BASE_URL, { withCredentials: true });
        clientiList.value = Array.isArray(response.data) ? response.data : [];
    } catch (error) {
        console.error('Errore nel recupero della lista clienti:', error);
    } finally {
        loading.value = false;
    }
};

// Rinfresca i dettagli del singolo cliente se la modale è aperta
const refreshDetails = async () => {
    if (!currentClientId.value) return;
    try {
        const resp = await axios.get(`${API_BASE_URL}/${currentClientId.value}`, { withCredentials: true });
        selectedClientDetails.value = resp.data;
    } catch (err) {
        console.error(err);
    }
};

// --- 2. APERTURA MODALI DALLE ICONE DELLA TABELLA ---
const openNewClientDialog = () => {
    resetForm();
    isFormDialogVisible.value = true;
};

const openEditClientDialog = async (client) => {
    isEditing.value = true;
    currentClientId.value = client.id;

    formFields.nome = client.nome;
    formFields.partita_iva = client.partita_iva;
    formFields.sede_legale = client.sede_legale;
    formFields.referente_operativo_nome = client.referente_operativo_nome;
    formFields.referente_operativo_email = client.referente_operativo_email;
    formFields.referente_operativo_telefono = client.referente_operativo_telefono;
    formFields.referente_amministrativo_email = client.referente_amministrativo_email;
    formFields.note_commerciali = client.note_commerciali;
    formFields.attivo = client.attivo;

    try {
        const resp = await axios.get(`${API_BASE_URL}/${client.id}`, { withCredentials: true });
        formFields.progetti = Array.isArray(resp.data.progetti) ? resp.data.progetti.map(p => ({
            id: p.id,
            nome_progetto: p.nome_progetto ?? p.nome ?? '',
            descrizione: p.descrizione ?? '',
            attivo: p.attivo !== undefined ? p.attivo : 1
        })) : [];
    } catch (err) {
        formFields.progetti = Array.isArray(client.progetti) ? client.progetti.map(p => ({
            id: p.id,
            nome_progetto: p.nome_progetto ?? p.nome ?? '',
            descrizione: p.descrizione ?? '',
            attivo: p.attivo !== undefined ? p.attivo : 1
        })) : [];
    } finally {
        isFormDialogVisible.value = true;
    }
};

const viewClientDetails = async (client) => {
    currentClientId.value = client.id;
    try {
        const resp = await axios.get(`${API_BASE_URL}/${client.id}`, { withCredentials: true });
        selectedClientDetails.value = resp.data;
    } catch (err) {
        selectedClientDetails.value = client;
    } finally {
        isDetailDialogVisible.value = true;
    }
};

// --- 3. SALVATAGGIO CLIENTE (POST / PUT) ---
const handleSaveClient = async () => {
    if (!formFields.nome.trim()) {
        alert('Il nome del cliente è obbligatorio!');
        return;
    }
    try {
        if (isEditing.value) {
            await axios.put(`${API_BASE_URL}/${currentClientId.value}`, formFields, { withCredentials: true });
        } else {
            await axios.post(API_BASE_URL, formFields, { withCredentials: true });
        }
        isFormDialogVisible.value = false;
        resetForm();
        await fetchClienti();
    } catch (error) {
        console.error('Errore durante il salvataggio:', error);
        alert('Errore nel salvataggio dei dati.');
    }
};

// --- 4. ABILITA / DISABILITA CLIENTE GLOBALE (PATCH) ---
const toggleStatoCliente = async (cliente) => {
    try {
        const response = await axios.patch(`${API_BASE_URL}/${cliente.id}/toggle`, {}, { withCredentials: true });
        if (response.data.success) {
            cliente.attivo = cliente.attivo ? 0 : 1;
        }
    } catch (error) {
        console.error('Errore cambio stato cliente:', error);
    }
};

// --- 5. ELIMINAZIONE STRUTTURA CLIENTE (DELETE) ---
const eliminaCliente = async (clienteId) => {
    if (!confirm('Sei sicuro di voler eliminare questo cliente? L’operazione potrebbe riflettersi sui vecchi fogli ore.')) return;
    try {
        await axios.delete(`${API_BASE_URL}/${clienteId}`, { withCredentials: true });
        await fetchClienti();
    } catch (error) {
        console.error('Errore eliminazione:', error);
    }
};

// --- 6. OPERATIVITÀ COMMESSE: TOGGLE STATO DIRETTO SUL PAYLOAD CLIENTE ---
const handleToggleProgettoStatus = async (progetto) => {
    if (!progetto || typeof progetto.id === 'undefined') return;
    if (!selectedClientDetails.value || !selectedClientDetails.value.id) return;

    // 1) Salviamo lo stato precedente per sicurezza (in caso di errore di rete)
    const previousState = progetto.attivo;
    
    // 2) Calcoliamo il nuovo stato forzando l'uso dei numeri interi (1 o 0)
    const nuovoStato = progetto.attivo ? 0 : 1;

    // 3) Aggiorniamo istantaneamente la lista locale dei progetti convertendo i valori
    const progettiAggiornati = selectedClientDetails.value.progetti.map(p => ({
        id: p.id,
        nome_progetto: p.nome_progetto,
        descrizione: p.descrizione || '',
        attivo: p.id === progetto.id ? nuovoStato : (p.attivo ? 1 : 0)
    }));

    // 4) Costruiamo il payload speculare a quello accettato dal tuo Backend Slim
    const payload = {
        nome: selectedClientDetails.value.nome,
        partita_iva: selectedClientDetails.value.partita_iva || '',
        sede_legale: selectedClientDetails.value.sede_legale || '',
        referente_operativo_nome: selectedClientDetails.value.referente_operativo_nome || '',
        referente_operativo_email: selectedClientDetails.value.referente_operativo_email || '',
        referente_operativo_telefono: selectedClientDetails.value.referente_operativo_telefono || '',
        referente_amministrativo_email: selectedClientDetails.value.referente_amministrativo_email || '',
        note_commerciali: selectedClientDetails.value.note_commerciali || '',
        attivo: selectedClientDetails.value.attivo ? 1 : 0,
        progetti: progettiAggiornati
    };

    try {
        // 5) Applichiamo la modifica sul client side (Optimistic UI)
        progetto.attivo = nuovoStato;

        // 6) Inviamo direttamente la PUT all'endpoint funzionante del cliente
        await axios.put(`${API_BASE_URL}/${selectedClientDetails.value.id}`, payload, { withCredentials: true });
        
        // 7) Sincronizziamo i dati del database con la modale e la tabella sottostante
        selectedClientDetails.value.progetti = progettiAggiornati;
        await refreshDetails();
        await fetchClienti();

    } catch (error) {
        // In caso di errore reale di rete, ripristiniamo lo stato precedente
        progetto.attivo = previousState;
        console.error('Errore durante il salvataggio dello stato della commessa:', error);
        alert('Impossibile salvare la modifica sul server. Verifica i dati o la connessione.');
    }
};

const singleProjectForm = reactive({ id: null, nome_progetto: '', descrizione: '', attivo: 1 });

const openEditSingleProject = (progetto) => {
    singleProjectForm.id = progetto.id; 
    
    singleProjectForm.nome_progetto = progetto.nome_progetto;
    singleProjectForm.descrizione = progetto.descrizione || '';
    singleProjectForm.attivo = progetto.attivo;
    isSingleProjectDialogVisible.value = true;
};

const handleUpdateSingleProject = async () => {
    if (!singleProjectForm.nome_progetto.trim()) return;
    try {
        const index = selectedClientDetails.value.progetti.findIndex(p => p.id === singleProjectForm.id);
        if (index !== -1) {
            selectedClientDetails.value.progetti[index].nome_progetto = singleProjectForm.nome_progetto;
            selectedClientDetails.value.progetti[index].descrizione = singleProjectForm.descrizione;
        }

        const payload = {
            nome: selectedClientDetails.value.nome,
            partita_iva: selectedClientDetails.value.partita_iva,
            sede_legale: selectedClientDetails.value.sede_legale,
            referente_operativo_nome: selectedClientDetails.value.referente_operativo_nome,
            referente_operativo_email: selectedClientDetails.value.referente_operativo_email,
            referente_operativo_telefono: selectedClientDetails.value.referente_operativo_telefono,
            referente_amministrativo_email: selectedClientDetails.value.referente_amministrativo_email,
            note_commerciali: selectedClientDetails.value.note_commerciali,
            attivo: selectedClientDetails.value.attivo,
            progetti: selectedClientDetails.value.progetti
        };

        await axios.put(`${API_BASE_URL}/${selectedClientDetails.value.id}`, payload, { withCredentials: true });
        isSingleProjectDialogVisible.value = false;
        await refreshDetails();
        await fetchClienti();
    } catch (error) {
        console.error(error);
    }
};

const handleDeleteSingleProject = async (progetto) => {
    if (!confirm(`Rimuovere la commessa "${progetto.nome_progetto}"?`)) return;
    try {
        selectedClientDetails.value.progetti = selectedClientDetails.value.progetti.filter(p => p.id !== progetto.id);
        const payload = {
            nome: selectedClientDetails.value.nome,
            partita_iva: selectedClientDetails.value.partita_iva,
            sede_legale: selectedClientDetails.value.sede_legale,
            referente_operativo_nome: selectedClientDetails.value.referente_operativo_nome,
            referente_operativo_email: selectedClientDetails.value.referente_operativo_email,
            referente_operativo_telefono: selectedClientDetails.value.referente_operativo_telefono,
            referente_amministrativo_email: selectedClientDetails.value.referente_amministrativo_email,
            note_commerciali: selectedClientDetails.value.note_commerciali,
            attivo: selectedClientDetails.value.attivo,
            progetti: selectedClientDetails.value.progetti
        };
        await axios.put(`${API_BASE_URL}/${selectedClientDetails.value.id}`, payload, { withCredentials: true });
        await refreshDetails();
        await fetchClienti();
    } catch (error) {
        console.error(error);
    }
};

// Sotto-progetti all'interno della modale Crea/Modifica Cliente principale
const isEditingFormProject = ref(false);
const currentFormProjectIdx = ref(null);
const formProjectFields = reactive({ id: null, nome_progetto: '', descrizione: '', attivo: 1 });

const openAddProjectFormDialog = () => {
    isEditingFormProject.value = false;
    currentFormProjectIdx.value = null;
    formProjectFields.id = null;
    formProjectFields.nome_progetto = '';
    formProjectFields.descrizione = '';
    formProjectFields.attivo = 1;
    isFormProjectDialogVisible.value = true;
};

const openEditProjectFormDialog = (index) => {
    isEditingFormProject.value = true;
    currentFormProjectIdx.value = index;
    const targetProject = formFields.progetti[index];
    formProjectFields.id = targetProject.id || null;
    formProjectFields.nome_progetto = targetProject.nome_progetto;
    formProjectFields.descrizione = targetProject.descrizione || '';
    formProjectFields.attivo = targetProject.attivo;
    isFormProjectDialogVisible.value = true;
};

const handleConfirmFormProject = () => {
    if (!formProjectFields.nome_progetto.trim()) return;
    if (isEditingFormProject.value) {
        formFields.progetti[currentFormProjectIdx.value] = { ...formProjectFields };
    } else {
        if (!Array.isArray(formFields.progetti)) formFields.progetti = [];
        formFields.progetti.push({ ...formProjectFields });
    }
    isFormProjectDialogVisible.value = false;
};

const removeProject = (index) => {
    formFields.progetti.splice(index, 1);
};

// --- FILTRO IN REAL-TIME ---
const filteredClientiRows = computed(() => {
    const q = searchClientQuery.value.toLowerCase().trim();
    if (!q) return clientiList.value;
    return clientiList.value.filter(c => c.nome.toLowerCase().includes(q));
});

onMounted(async () => {
    await fetchClienti();
});
</script>

<template>
    <Card class="border border-zinc-200 dark:border-zinc-800 shadow-sm rounded-2xl overflow-hidden">
        <template #title>
            <div class="text-zinc-800 dark:text-zinc-200 text-base md:text-lg font-bold flex items-center justify-between border-b border-zinc-100 dark:border-zinc-800 pb-3">
                <div class="flex items-center gap-2">
                    <i class="pi pi-building text-blue-500"></i>
                    Anagrafica Aziende & Clienti
                </div>
                <Button label="Nuovo Cliente" icon="pi pi-plus" class="p-button-success p-button-sm text-xs font-semibold rounded-lg" @click="openNewClientDialog" />
            </div>
        </template>
        
        <template #content>
            <div class="space-y-4">
                
                <div class="flex items-center bg-white border border-zinc-200 rounded-xl px-3 py-2 shadow-sm dark:bg-zinc-950 dark:border-zinc-800 focus-within:border-blue-500/60 transition duration-150 w-full md:w-1/3">
                    <i class="pi pi-search text-zinc-400 mr-2 text-sm"></i>
                    <input v-model="searchClientQuery" type="text" placeholder="Cerca cliente per nome aziendale..." class="outline-none text-xs md:text-sm text-zinc-700 dark:text-zinc-100 bg-transparent w-full" />
                </div>

                <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-800 shadow-sm">
                    <table class="w-full border-collapse bg-white dark:bg-zinc-950 text-xs md:text-sm text-left">
                        <thead>
                            <tr class="border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/60">
                                <th class="px-4 py-3 font-bold text-zinc-700 dark:text-zinc-200 w-[70px]">ID</th>
                                <th class="px-4 py-3 font-bold text-zinc-700 dark:text-zinc-200">Ragione Sociale / Cliente</th>
                                <th class="px-4 py-3 text-center font-bold text-zinc-700 dark:text-zinc-200 w-[110px]">Stato</th>
                                <th class="px-4 py-3 text-center font-bold text-zinc-700 dark:text-zinc-200 w-[240px]">Azioni Operative</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-900">
                            <tr v-for="cliente in filteredClientiRows" :key="cliente.id" class="hover:bg-zinc-50/40 dark:hover:bg-zinc-900/20 transition duration-150">
                                <td class="px-4 py-3 font-mono text-zinc-400 dark:text-zinc-600">#{{ cliente.id }}</td>
                                <td class="px-4 py-3 font-bold text-zinc-900 dark:text-zinc-100">{{ cliente.nome }}</td>
                                <td class="px-4 py-3 text-center">
                                    <Tag :value="cliente.attivo ? 'Attivo' : 'Disattivato'" :severity="cliente.attivo ? 'success' : 'danger'" class="text-[10px] uppercase font-bold px-2 rounded-md" />
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        <Button icon="pi pi-eye" class="p-button-rounded p-button-text p-button-sm p-button-secondary" title="Vedi Scheda e Commesse" @click="viewClientDetails(cliente)" />
                                        <Button icon="pi pi-pencil" class="p-button-rounded p-button-text p-button-sm p-button-info" title="Modifica Anagrafica" @click="openEditClientDialog(cliente)" />
                                        <Button :icon="cliente.attivo ? 'pi pi-ban' : 'pi pi-check-circle'" :class="['p-button-rounded p-button-text p-button-sm', cliente.attivo ? 'p-button-warning' : 'p-button-success']" :title="cliente.attivo ? 'Disattiva' : 'Attiva'" @click="toggleStatoCliente(cliente)" />
                                        <Button icon="pi pi-trash" class="p-button-rounded p-button-text p-button-sm p-button-danger" title="Elimina Permanentemente" @click="eliminaCliente(cliente.id)" />
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="loading">
                                <td colspan="4" class="p-8 text-center text-xs italic text-zinc-400 bg-zinc-50/30"><i class="pi pi-spin pi-spinner mr-2"></i> Lettura dati aziendali...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
    </Card>

    <Dialog v-model:visible="isFormDialogVisible" :header="isEditing ? '✏️ Modifica Scheda Cliente' : '➕ Aggiungi Nuovo Cliente'" modal class="w-11/12 md:w-8/12 lg:w-6/12" :appendTo="'body'">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2 text-xs">
            <div class="col-span-2">
                <label class="block text-zinc-500 font-semibold mb-1">Nome Azienda/Cliente *</label>
                <InputText v-model="formFields.nome" class="w-full text-xs" placeholder="Es: Acme Corp S.r.l." />
            </div>
            <div>
                <label class="block text-zinc-500 font-semibold mb-1">Partita IVA</label>
                <InputText v-model="formFields.partita_iva" class="w-full text-xs" placeholder="11 cifre" />
            </div>
            <div>
                <label class="block text-zinc-500 font-semibold mb-1">Sede Legale</label>
                <InputText v-model="formFields.sede_legale" class="w-full text-xs" placeholder="Indirizzo, Città" />
            </div>
            
            <div class="col-span-2 border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-2">
                <h4 class="font-bold text-blue-500 flex items-center gap-1 uppercase tracking-wider text-[10px]"><i class="pi pi-user"></i> Contatto Tecnico (Referente Operativo)</h4>
            </div>
            <div>
                <label class="block text-zinc-500 font-semibold mb-1">Nome Referente</label>
                <InputText v-model="formFields.referente_operativo_nome" class="w-full text-xs" />
            </div>
            <div>
                <label class="block text-zinc-500 font-semibold mb-1">Telefono</label>
                <InputText v-model="formFields.referente_operativo_telefono" class="w-full text-xs" />
            </div>
            <div class="col-span-2">
                <label class="block text-zinc-500 font-semibold mb-1">Email Diretta</label>
                <InputText v-model="formFields.referente_operativo_email" class="w-full text-xs" />
            </div>

            <div class="col-span-2 border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-2">
                <h4 class="font-bold text-purple-500 flex items-center gap-1 uppercase tracking-wider text-[10px]"><i class="pi pi-envelope"></i> Reparto Amministrazione</h4>
            </div>
            <div class="col-span-2">
                <label class="block text-zinc-500 font-semibold mb-1">Email per Invio Rapportini e Consuntivi</label>
                <InputText v-model="formFields.referente_amministrativo_email" class="w-full text-xs" />
            </div>

            <div class="col-span-2 border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-2">
                <label class="block text-zinc-500 font-semibold mb-1">Note, Listini & Accordi Commerciali</label>
                <Textarea v-model="formFields.note_commerciali" rows="3" autoResize class="w-full text-xs" placeholder="Tariffe orarie concordate, scadenze contratti..." />
            </div>

            <div class="col-span-2 border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-2">
                <h4 class="font-bold text-sky-600 flex items-center gap-2 uppercase tracking-wider text-[10px]"><i class="pi pi-briefcase"></i> Inizializzazione Progetti / Commesse</h4>
                <div class="mt-2">
                    <Button label="Aggiungi Riga Commessa" icon="pi pi-plus" class="p-button-outlined p-button-info p-button-sm text-xs rounded-lg" @click="openAddProjectFormDialog" />
                </div>

                <div class="mt-3 space-y-2 max-h-40 overflow-y-auto">
                    <div v-if="!formFields.progetti || formFields.progetti.length === 0" class="text-xs text-zinc-400 italic p-3 bg-zinc-50 dark:bg-zinc-900 rounded-lg text-center border border-dashed border-zinc-200 dark:border-zinc-800">
                        Nessun progetto o commessa core inserito per ora.
                    </div>
                    <div v-for="(proj, idx) in formFields.progetti" :key="idx" class="flex items-center justify-between p-2.5 bg-zinc-50 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-lg">
                        <div class="max-w-[70%]">
                            <span class="font-bold text-xs text-zinc-800 dark:text-zinc-200 block truncate">{{ proj.nome_progetto }}</span>
                            <small class="text-zinc-400 text-[10px] block truncate" v-if="proj.descrizione">{{ proj.descrizione }}</small>
                        </div>
                        <div class="flex items-center gap-1">
                            <Button icon="pi pi-pencil" class="p-button-rounded p-button-warning p-button-text p-button-sm" @click="openEditProjectFormDialog(idx)" />
                            <Button icon="pi pi-trash" class="p-button-rounded p-button-danger p-button-text p-button-sm" @click="removeProject(idx)" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <template #footer>
            <Button label="Annulla" icon="pi pi-times" class="p-button-text p-button-secondary p-button-sm rounded-lg" @click="isFormDialogVisible = false" />
            <Button label="Salva Scheda Cliente" icon="pi pi-check" class="p-button-success p-button-sm rounded-lg shadow-sm" @click="handleSaveClient" />
        </template>
    </Dialog>

    <Dialog v-model:visible="isDetailDialogVisible" header="👁️ Scheda Anagrafica Cliente & Commesse" modal class="w-11/12 md:w-7/12 lg:w-6/12 rounded-2xl" :appendTo="'body'">
        <div v-if="selectedClientDetails" class="space-y-4 text-xs mt-1">
            <div>
                <h3 class="text-base font-black text-zinc-900 dark:text-zinc-100 m-0">{{ selectedClientDetails.nome }}</h3>
                <p class="text-[11px] text-zinc-400 m-0 mt-0.5">
                    Stato: <span class="font-bold" :class="selectedClientDetails.attivo ? 'text-emerald-500' : 'text-rose-500'">{{ selectedClientDetails.attivo ? 'Attivo' : 'Sospeso' }}</span>
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-zinc-50 dark:bg-zinc-900 p-3 rounded-xl border border-zinc-200 dark:border-zinc-800">
                <div class="flex justify-between items-center border-b sm:border-b-0 sm:border-r border-zinc-200 dark:border-zinc-800 pb-2 sm:pb-0 sm:pr-3">
                    <span class="text-zinc-400 font-medium">Partita IVA:</span>
                    <span class="font-mono font-bold text-zinc-800 dark:text-zinc-200">{{ selectedClientDetails.partita_iva || 'N/D' }}</span>
                </div>
                <div class="flex justify-between items-center sm:pl-3">
                    <span class="text-zinc-400 font-medium">Sede Legale:</span>
                    <span class="font-bold text-zinc-800 dark:text-zinc-200 text-right truncate max-w-[60%]">{{ selectedClientDetails.sede_legale || 'N/D' }}</span>
                </div>
            </div>

            <div class="space-y-1.5">
                <h5 class="text-[10px] font-bold text-blue-500 uppercase tracking-wider m-0 border-l-4 border-blue-500 pl-2">Contatto Operativo (Tecnico)</h5>
                <div class="bg-zinc-50 dark:bg-zinc-900 p-3 rounded-xl border border-zinc-200 dark:border-zinc-800 space-y-2">
                    <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-800 pb-2">
                        <span class="text-zinc-400 font-medium">Nome Referente:</span>
                        <span class="font-bold text-zinc-800 dark:text-zinc-200">{{ selectedClientDetails.referente_operativo_nome || 'N/D' }}</span>
                    </div>
                    <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-800 pb-2">
                        <span class="text-zinc-400 font-medium">Telefono Referente:</span>
                        <span class="font-mono font-bold text-zinc-800 dark:text-zinc-200">{{ selectedClientDetails.referente_operativo_telefono || 'N/D' }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-zinc-400 font-medium">Email Diretta:</span>
                        <span class="font-semibold text-blue-500 break-all">{{ selectedClientDetails.referente_operativo_email || 'N/D' }}</span>
                    </div>
                </div>
            </div>

            <div class="space-y-1.5">
                <h5 class="text-[10px] font-bold text-purple-500 uppercase tracking-wider m-0 border-l-4 border-purple-500 pl-2">Contatto Amministrativo</h5>
                <div class="bg-zinc-50 dark:bg-zinc-900 p-3 rounded-xl border border-zinc-200 dark:border-zinc-800 flex justify-between items-center">
                    <span class="text-zinc-400 font-medium">Email Invio Rapportini:</span>
                    <span class="font-semibold text-purple-500 break-all">{{ selectedClientDetails.referente_amministrativo_email || 'N/D' }}</span>
                </div>
            </div>

            <div class="bg-amber-50/60 dark:bg-amber-950/10 border border-amber-200 dark:border-amber-900/50 p-3 rounded-xl">
                <h5 class="text-[10px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider mt-0 mb-1 flex items-center gap-1"><i class="pi pi-info-circle"></i> Note e Accordi Commerciali</h5>
                <p class="whitespace-pre-line text-zinc-700 dark:text-zinc-300 leading-relaxed font-medium m-0">{{ selectedClientDetails.note_commerciali || 'Nessuna nota o accordo inserito a sistema.' }}</p>
            </div>

            <div class="border-t border-zinc-200 dark:border-zinc-800 pt-3">
                <h5 class="font-bold text-zinc-900 dark:text-zinc-100 text-xs mb-2.5 flex items-center gap-2"><i class="pi pi-briefcase text-sky-500"></i> Commesse e Progetti Associati</h5>
                
                <div v-if="selectedClientDetails.progetti && selectedClientDetails.progetti.length > 0" class="space-y-2 max-h-48 overflow-y-auto pr-1">
                    <div v-for="progetto in selectedClientDetails.progetti" :key="progetto.id" class="flex items-center justify-between p-3 rounded-xl bg-zinc-50 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 hover:border-zinc-300 dark:hover:border-zinc-700 transition">
                        <div class="max-w-[65%] space-y-0.5">
                            <span :class="['font-bold text-xs block truncate', !progetto.attivo ? 'line-through text-zinc-400 font-normal' : 'text-zinc-800 dark:text-zinc-200']">{{ progetto.nome_progetto }}</span>
                            <small class="text-zinc-400 text-[11px] block break-words" v-if="progetto.descrizione">{{ progetto.descrizione }}</small>
                            <Tag :value="progetto.attivo ? 'Attiva' : 'Chiusa'" :severity="progetto.attivo ? 'info' : 'warning'" class="text-[8px] uppercase px-1.5 mt-1 block w-fit" />
                        </div>
                        
                        <div class="flex items-center gap-1">
                            <Button :icon="progetto.attivo ? 'pi pi-ban' : 'pi pi-check-circle'" :class="['p-button-rounded p-button-text p-button-sm', progetto.attivo ? 'p-button-warning' : 'p-button-success']" @click="handleToggleProgettoStatus(progetto)" />
                            <Button icon="pi pi-pencil" class="p-button-rounded p-button-text p-button-warning p-button-sm" @click="openEditSingleProject(progetto)" />
                            <Button icon="pi pi-trash" class="p-button-rounded p-button-text p-button-sm p-button-danger" @click="handleDeleteSingleProject(progetto)" />
                        </div>
                    </div>
                </div>
                <div v-else class="text-center py-6 text-xs text-zinc-400 italic bg-zinc-50 dark:bg-zinc-900 rounded-xl border border-dashed border-zinc-200 dark:border-zinc-800">Nessuna commessa core registrata per questo cliente.</div>
            </div>
        </div>
        <template #footer>
            <Button label="Chiudi Scheda" @click="isDetailDialogVisible = false" class="p-button-secondary p-button-sm rounded-lg px-4" />
        </template>
    </Dialog>

    <Dialog v-model:visible="isSingleProjectDialogVisible" header="✏️ Rettifica Dettagli Commessa" modal class="w-11/12 md:w-4/12 rounded-2xl" :appendTo="'body'">
        <div class="space-y-4 text-xs mt-2">
            <div>
                <label class="block font-bold mb-1 text-zinc-500 uppercase tracking-wider text-[10px]">Nome Progetto / Commessa</label>
                <InputText v-model="singleProjectForm.nome_progetto" class="w-full text-xs p-2 rounded-lg" />
            </div>
            <div>
                <label class="block font-bold mb-1 text-zinc-500 uppercase tracking-wider text-[10px]">Descrizione / Perimetro Attività</label>
                <Textarea v-model="singleProjectForm.descrizione" rows="3" autoResize class="w-full text-xs p-2 rounded-lg" />
            </div>
        </div>
        <template #footer>
            <Button label="Annulla" icon="pi pi-times" class="p-button-text p-button-secondary p-button-sm rounded-lg" @click="isSingleProjectDialogVisible = false" />
            <Button label="Aggiorna Commessa" icon="pi pi-check" class="p-button-success p-button-sm rounded-lg shadow-sm" @click="handleUpdateSingleProject" />
        </template>
    </Dialog>

    <Dialog v-model:visible="isFormProjectDialogVisible" :header="isEditingFormProject ? '✏️ Modifica Riga Progetto' : '➕ Configura Riga Progetto'" modal class="w-11/12 md:w-4/12 rounded-2xl" :appendTo="'body'">
        <div class="space-y-4 text-xs mt-2">
            <div>
                <label class="block font-bold mb-1 text-zinc-500 uppercase tracking-wider text-[10px]">Nome Progetto / Commessa</label>
                <InputText v-model="formProjectFields.nome_progetto" class="w-full text-xs p-2 rounded-lg" placeholder="Es: Sviluppo App iOS" />
            </div>
            <div>
                <label class="block font-bold mb-1 text-zinc-500 uppercase tracking-wider text-[10px]">Descrizione</label>
                <Textarea v-model="formProjectFields.descrizione" rows="3" autoResize class="w-full text-xs p-2 rounded-lg" placeholder="Descrivi le specifiche della commessa..." />
            </div>
        </div>
        <template #footer>
            <Button label="Annulla" icon="pi pi-times" class="p-button-text p-button-secondary p-button-sm rounded-lg" @click="isFormProjectDialogVisible = false" />
            <Button :label="isEditingFormProject ? 'Aggiorna' : 'Aggiungi'" icon="pi pi-check" class="p-button-success p-button-sm rounded-lg shadow-sm" @click="handleConfirmFormProject" />
        </template>
    </Dialog>
</template>