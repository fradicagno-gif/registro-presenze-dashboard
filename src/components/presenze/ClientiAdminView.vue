<script setup>
import { ref, reactive, defineExpose } from 'vue';
import axios from 'axios';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import Textarea from 'primevue/textarea';
import Tag from 'primevue/tag';

const API_BASE_URL = 'http://localhost:8080/api/clienti';

const emit = defineEmits(['refresh']);

// Modal visibility and local form state
const isFormDialogVisible = ref(false);
const isDetailDialogVisible = ref(false);
const isSingleProjectDialogVisible = ref(false);
const isFormProjectDialogVisible = ref(false);

const isEditing = ref(false);
const currentClientId = ref(null);

// VERIFICA: Questa riga deve essere presente per far funzionare la scheda anagrafica dei dettagli!
const selectedClientDetails = ref({ progetti: [] }); 

const formFields = reactive({  //reactive serve per mantenere la reattività anche all'interno dell'array di progetti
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

const removeProject = (index) => {
    if (!Array.isArray(formFields.progetti)) return;
    formFields.progetti.splice(index, 1);
};

// Exposed methods for the parent to open dialogs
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

const handleSaveClient = async () => {
    if (!formFields.nome.trim()) {
        alert('Il nome del cliente è obbligatorio!');
        return;
    }

    try {
        if (isEditing.value) {
            await axios.put(`${API_BASE_URL}/${currentClientId.value}`, formFields, { withCredentials: true });
            alert('Cliente aggiornato con successo!');
        } else {
            await axios.post(API_BASE_URL, formFields, { withCredentials: true });
            alert('Cliente creato con successo!');
        }
        isFormDialogVisible.value = false;
        resetForm();
        emit('refresh');
    } catch (error) {
        console.error('Errore durante il salvataggio:', error);
        alert(error.response?.data?.message || 'Errore nel salvataggio dei dati.');
    }
};

const viewClientDetails = async (client) => {
    try {
        const resp = await axios.get(`${API_BASE_URL}/${client.id}`, { withCredentials: true });
        selectedClientDetails.value = resp.data;
    } catch (err) {
        selectedClientDetails.value = client;
    } finally {
        isDetailDialogVisible.value = true;
    }
};

const handleToggleProgettoStatus = async (progetto) => {
    try {
        progetto.attivo = progetto.attivo ? 0 : 1;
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
        emit('refresh');
    } catch (error) {
        console.error('Errore nel cambio di stato della commessa:', error);
        alert('Impossibile aggiornare lo stato della commessa.');
        progetto.attivo = progetto.attivo ? 0 : 1;
    }
};

// Project quick edit / toggle / delete inside the client detail
const singleProjectForm = reactive({ id: null, nome_progetto: '', descrizione: '', attivo: 1 });

const openEditSingleProject = (progetto) => {
    singleProjectForm.id = progetto.id;
    singleProjectForm.nome_progetto = progetto.nome_progetto;
    singleProjectForm.descrizione = progetto.descrizione || '';
    singleProjectForm.attivo = progetto.attivo;
    isSingleProjectDialogVisible.value = true;
};

const handleUpdateSingleProject = async () => {
    if (!singleProjectForm.nome_progetto.trim()) {
        alert('Il nome della commessa è obbligatorio!');
        return;
    }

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
        alert('Commessa aggiornata con successo!');
        emit('refresh');
    } catch (error) {
        console.error("Errore nell'aggiornamento rapido della commessa:", error);
        alert('Impossibile aggiornare la commessa.');
    }
};

const handleDeleteSingleProject = async (progetto) => {
    if (!confirm(`Sei sicuro di voler eliminare la commessa "${progetto.nome_progetto}"? Lo storico delle ore collegate potrebbe risentirne.`)) return;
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
        alert('Commessa eliminata con successo!');
        emit('refresh');
    } catch (error) {
        console.error("Errore nell'eliminazione della commessa:", error);
        alert('Impossibile eliminare la commessa.');
    }
};

// Form-project (inside new/edit client form)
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
    if (!formProjectFields.nome_progetto.trim()) {
        alert('Il nome della commessa è obbligatorio!');
        return;
    }
    if (isEditingFormProject.value) {
        formFields.progetti[currentFormProjectIdx.value] = { ...formProjectFields };
    } else {
        if (!Array.isArray(formFields.progetti)) formFields.progetti = [];
        formFields.progetti.push({ ...formProjectFields });
    }
    isFormProjectDialogVisible.value = false;
};

defineExpose({ openNewClientDialog, openEditClientDialog, viewClientDetails });
</script>

<template>
  <div>
    <Dialog
      v-model:visible="isFormDialogVisible"
      :header="isEditing ? '✏️ Modifica Cliente' : '➕ Aggiungi Nuovo Cliente'"
      modal
      class="w-11/12 md:w-8/12 lg:w-6/12"
    >
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Nome Azienda/Cliente *</label>
                    <InputText v-model="formFields.nome" class="w-full" placeholder="Es: Acme Corp S.r.l." />
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Partita IVA</label>
                    <InputText v-model="formFields.partita_iva" class="w-full" placeholder="11 cifre" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Sede Legale</label>
                    <InputText v-model="formFields.sede_legale" class="w-full" placeholder="Indirizzo, Città" />
                </div>
                
                <div class="col-span-2 border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-2">
                    <h4 class="font-semibold text-sm text-blue-500 flex items-center gap-1">
                        <i class="pi pi-user"></i> Referente Operativo (Contatto Tecnico)
                    </h4>
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Nome Referente</label>
                    <InputText v-model="formFields.referente_operativo_nome" class="w-full" placeholder="Nome Cognome" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Telefono Referente</label>
                    <InputText v-model="formFields.referente_operativo_telefono" class="w-full" placeholder="333xxxxxxx" />
                </div>
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Email Referente</label>
                    <InputText v-model="formFields.referente_operativo_email" class="w-full" placeholder="operativo@client.com" />
                </div>

                <div class="col-span-2 border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-2">
                    <h4 class="font-semibold text-sm text-purple-500 flex items-center gap-1">
                        <i class="pi pi-envelope"></i> Amministrazione
                    </h4>
                </div>
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Email Amministrativa (Invio Rapportini)</label>
                    <InputText v-model="formFields.referente_amministrativo_email" class="w-full" placeholder="amministrazione@client.com" />
                </div>

                <div class="col-span-2 border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-2">
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Note / Accordi Commerciali (Tariffe, Scadenze)</label>
                    <Textarea v-model="formFields.note_commerciali" rows="3" autoResize class="w-full" placeholder="Scrivi qui gli accordi presi..." />
                </div>

                <div class="col-span-2 border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-2">
                    <h4 class="font-semibold text-sm text-sky-600 flex items-center gap-2">
                        <i class="pi pi-briefcase"></i> Commesse / Progetti Associati
                    </h4>
                    <div class="mt-2">
                        <Button label="Aggiungi Progetto/Commessa" icon="pi pi-plus" class="p-button-info p-button-sm" @click="openAddProjectFormDialog" />
                    </div>

                    <div class="mt-3 space-y-2">
                        <div v-if="!formFields.progetti || formFields.progetti.length === 0" class="text-sm text-zinc-400 italic p-2 bg-zinc-100/50 dark:bg-zinc-900/50 rounded-lg text-center">
                            Nessun progetto aggiunto. Clicca sul pulsante sopra per configurare una commessa.
                        </div>

                        <div 
                            v-for="(proj, idx) in formFields.progetti" 
                            :key="idx" 
                            class="flex items-center justify-between p-2.5 bg-zinc-50 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-lg animate-fade-in"
                        >
                            <div class="flex flex-col gap-0.5 max-w-[70%]">
                                <span class="font-medium text-sm text-zinc-900 dark:text-zinc-100 truncate block">
                                    {{ proj.nome_progetto }}
                                </span>
                                <small class="text-zinc-400 text-xs truncate block" v-if="proj.descrizione">
                                    {{ proj.descrizione }}
                                </small>
                            </div>
                            <div class="flex items-center gap-1">
                                <Button icon="pi pi-pencil" class="p-button-rounded p-button-warning p-button-text p-button-sm" title="Modifica questa commessa" @click="openEditProjectFormDialog(idx)" />
                                <Button icon="pi pi-trash" class="p-button-rounded p-button-danger p-button-text p-button-sm" title="Rimuovi" @click="removeProject(idx)" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <template #footer>
                <Button label="Annulla" icon="pi pi-times" class="p-button-text p-button-secondary" @click="isFormDialogVisible = false" />
                <Button label="Salva Cliente" icon="pi pi-check" class="p-button-success" @click="handleSaveClient" />
            </template>
    </Dialog>


    <Dialog v-model:visible="isDetailDialogVisible" header="👁️ Scheda Anagrafica Cliente" modal class="w-11/12 md:w-6/12">
            <div class="space-y-4 text-zinc-800 dark:text-zinc-200 mt-2">
                
                <div>
                    <h3 class="text-xl font-bold text-zinc-900 dark:text-zinc-100 m-0">{{ selectedClientDetails.nome }}</h3>
                    <p class="text-xs text-zinc-400 mt-0.5">
                        Stato: <span class="font-semibold" :class="selectedClientDetails.attivo ? 'text-emerald-500' : 'text-rose-500'">{{ selectedClientDetails.attivo ? 'Attivo a sistema' : 'Disattivato' }}</span>
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 bg-zinc-50 dark:bg-zinc-900 p-3 rounded-xl border border-zinc-200 dark:border-zinc-800 text-sm">
                    <div class="flex justify-between items-center border-b md:border-b-0 md:border-r border-zinc-200 dark:border-zinc-800 pb-2 md:pb-0 md:pr-3">
                        <span class="text-zinc-500 dark:text-zinc-400">Partita IVA:</span>
                        <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ selectedClientDetails.partita_iva || 'N/D' }}</span>
                    </div>
                    <div class="flex justify-between items-center md:pl-3">
                        <span class="text-zinc-500 dark:text-zinc-400">Sede Legale:</span>
                        <span class="font-semibold text-zinc-900 dark:text-zinc-100 text-right truncate max-w-[60%]" :title="selectedClientDetails.sede_legale">
                            {{ selectedClientDetails.sede_legale || 'N/D' }}
                        </span>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <h5 class="text-xs font-bold text-blue-500 uppercase tracking-wider m-0 border-l-4 border-blue-500 pl-2">
                        Contatto Operativo (Tecnico)
                    </h5>
                    <div class="bg-zinc-50 dark:bg-zinc-900 p-3 rounded-xl border border-zinc-200 dark:border-zinc-800 text-sm space-y-2">
                        <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-800 pb-2">
                            <span class="text-zinc-500 dark:text-zinc-400">Nome Referente:</span>
                            <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ selectedClientDetails.referente_operativo_nome || 'N/D' }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-zinc-100 dark:border-zinc-800 pb-2">
                            <span class="text-zinc-500 dark:text-zinc-400">Telefono:</span>
                            <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ selectedClientDetails.referente_operativo_telefono || 'N/D' }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-zinc-500 dark:text-zinc-400">Email:</span>
                            <span class="font-semibold text-blue-500 dark:text-blue-400 break-all">{{ selectedClientDetails.referente_operativo_email || 'N/D' }}</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <h5 class="text-xs font-bold text-purple-500 uppercase tracking-wider m-0 border-l-4 border-purple-500 pl-2">
                        Contatto Amministrativo
                    </h5>
                    <div class="bg-zinc-50 dark:bg-zinc-900 p-3 rounded-xl border border-zinc-200 dark:border-zinc-800 text-sm flex justify-between items-center">
                        <span class="text-zinc-500 dark:text-zinc-400">Email Invio Rapportini:</span>
                        <span class="font-semibold text-purple-500 dark:text-purple-400 break-all">{{ selectedClientDetails.referente_amministrativo_email || 'N/D' }}</span>
                    </div>
                </div>

                <div class="bg-amber-50/60 dark:bg-amber-950/10 border border-amber-200 dark:border-amber-900/50 p-3 rounded-xl">
                    <h5 class="text-xs font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider mt-0 mb-1.5 flex items-center gap-1">
                        <i class="pi pi-info-circle text-sm"></i> Note e Accordi Commerciali
                    </h5>
                    <p class="text-sm whitespace-pre-line text-zinc-700 dark:text-zinc-300 m-0 font-medium leading-relaxed">
                        {{ selectedClientDetails.note_commerciali || 'Nessuna nota o accordo inserito a sistema.' }}
                    </p>
                </div>

                <div class="border-t border-zinc-200 dark:border-zinc-800 pt-3 mt-2">
                    <h5 class="font-bold text-zinc-900 dark:text-zinc-100 text-sm mb-3 flex items-center gap-2">
                        <i class="pi pi-briefcase text-sky-500"></i> Commesse / Progetti in Corso
                    </h5>
                    
                    <div v-if="selectedClientDetails.progetti && selectedClientDetails.progetti.length > 0" class="space-y-2">
                        <div 
                            v-for="progetto in selectedClientDetails.progetti" 
                            :key="progetto.id"
                            class="flex items-center justify-between p-3 rounded-xl bg-zinc-50 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 animate-fade-in"
                        >
                            <div class="flex flex-col gap-0.5 max-w-[65%]">
                                <span :class="['font-semibold text-sm block truncate', !progetto.attivo ? 'line-through text-zinc-400 dark:text-zinc-600 font-normal' : 'text-zinc-900 dark:text-zinc-100']">
                                    {{ progetto.nome_progetto }}
                                </span>
                                <small class="text-zinc-400 text-xs block break-words" v-if="progetto.descrizione">
                                    {{ progetto.descrizione }}
                                </small>
                            </div>
                            
                            <div class="flex items-center gap-1">
                                <Button 
                                    :icon="progetto.attivo ? 'pi pi-eye' : 'pi pi-eye-slash'" 
                                    :class="['p-button-rounded p-button-text p-button-sm', progetto.attivo ? 'p-button-success' : 'p-button-danger']"
                                    :title="progetto.attivo ? 'Disattiva Commessa' : 'Attiva Commessa'"
                                    @click="handleToggleProgettoStatus(progetto)"
                                />
                                <Button 
                                    icon="pi pi-pencil" 
                                    class="p-button-rounded p-button-text p-button-warning p-button-sm"
                                    title="Modifica Commessa"
                                    @click="openEditSingleProject(progetto)"
                                />
                                <Button 
                                    icon="pi pi-trash" 
                                    class="p-button-rounded p-button-text p-button-danger p-button-sm"
                                    title="Elimina Definitivamente"
                                    @click="handleDeleteSingleProject(progetto)"
                                />
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-sm text-zinc-400 italic p-3 bg-zinc-50 dark:bg-zinc-900 rounded-xl border border-dashed border-zinc-200 dark:border-zinc-800 text-center">
                        Nessuna commessa registrata per questo cliente.
                    </div>
                </div>

            </div>
            <template #footer>
                <Button label="Chiudi" @click="isDetailDialogVisible = false" class="p-button-secondary p-button-sm rounded-lg" />
            </template>
    </Dialog>


    <Dialog v-model:visible="isSingleProjectDialogVisible" header="✏️ Modifica Rapida Commessa" modal class="w-11/12 md:w-4/12">
            <div class="space-y-4 mt-2">
                <div>
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Nome Progetto/Commessa</label>
                    <InputText v-model="singleProjectForm.nome_progetto" class="w-full" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Descrizione</label>
                    <Textarea v-model="singleProjectForm.descrizione" rows="3" autoResize class="w-full" />
                </div>
            </div>
            <template #footer>
                <Button label="Annulla" icon="pi pi-times" class="p-button-text p-button-secondary" @click="isSingleProjectDialogVisible = false" />
                <Button label="Aggiorna" icon="pi pi-check" class="p-button-success" @click="handleUpdateSingleProject" />
            </template>
        </Dialog>

        <Dialog
            v-model:visible="isFormProjectDialogVisible"
            :header="isEditingFormProject ? '✏️ Modifica Commessa' : '➕ Aggiungi Nuova Commessa'"
            modal
            class="w-11/12 md:w-4/12"
        >
            <div class="space-y-4 mt-2">
                <div>
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Nome Progetto/Commessa</label>
                    <InputText v-model="formProjectFields.nome_progetto" class="w-full" placeholder="Es: Sviluppo App iOS" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-500 mb-1">Descrizione</label>
                    <Textarea v-model="formProjectFields.descrizione" rows="3" autoResize class="w-full" placeholder="Descrivi il perimetro delle attività..." />
                </div>
            </div>
            <template #footer>
                <Button label="Annulla" icon="pi pi-times" class="p-button-text p-button-secondary" @click="isFormProjectDialogVisible = false" />
                <Button :label="isEditingFormProject ? 'Aggiorna' : 'Aggiungi'" icon="pi pi-check" class="p-button-success" @click="handleConfirmFormProject" />
            </template>
        </Dialog>
    </div>
</template>