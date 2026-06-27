<script setup>
import { ref, onMounted } from 'vue';
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Button from 'primevue/button';
import Message from 'primevue/message';
import Tag from 'primevue/tag';
import axios from 'axios';

// Stato dei dati del profilo dell'utente loggato
const profilo = ref({
    username: '',
    nome: '',
    cognome: '',
    codice_fiscale: '',
    email: '',
    telefono: '',
    iban: '',
    tipo_contratto: '',
    ore_contratto_giorno: 0,
    ruolo: ''
});

const caricamento = ref(true);
const messaggioSuccesso = ref(false);

// 🚀 RECUPERA IL PROFILO UTENTE LOGGATO (Riconosciuto dal backend tramite sessione/cookie)
const fetchProfilo = async () => {
    caricamento.value = true;
    try {
        const response = await axios.get('http://localhost:8080/api/profilo', { withCredentials: true });
        profilo.value = response.data;
    } catch (error) {
        console.error("Errore nel recupero del profilo:", error);
    } finally {
        caricamento.value = false;
    }
};

// 🚀 SALVA LE MODIFICHE ANAGRAFICHE PERSONALI
const salvaProfilo = async () => {
    try {
        // Inviamo al backend i dati modificabili. Il backend ignorerà o bloccherà variazioni a ruolo o contratto.
        const response = await axios.put('http://localhost:8080/api/profilo/aggiorna', profilo.value, { withCredentials: true });
        if (response.data.success) {
            messaggioSuccesso.value = true;
            // Nasconde il messaggio dopo 3 secondi
            setTimeout(() => { messaggioSuccesso.value = false; }, 3000);
            fetchProfilo(); // Rinfresca i dati
        }
    } catch (error) {
        console.error("Errore durante il salvataggio del profilo:", error);
        alert("Impossibile aggiornare i dati del profilo. Riprova più tardi.");
    }
};

onMounted(() => {
    fetchProfilo();
});
</script>

<template>
    <div class="min-h-screen bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100 max-w-4xl mx-auto w-full p-6">
        
        <div class="mb-6 border-b border-zinc-200 dark:border-zinc-800 pb-4 flex flex-col sm:flex-row sm:justify-between sm:items-center">
            <div>
                <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100 m-0 flex items-center gap-2">
                    <i class="pi pi-user text-blue-600"></i> Il Mio Profilo
                </h1>
                <p class="text-zinc-500 dark:text-zinc-400 text-sm mt-1">Gestisci le tue generalità personali e controlla la tua situazione contrattuale.</p>
            </div>
            <div class="mt-2 sm:mt-0 flex gap-2">
                <Tag :value="profilo.ruolo === 'admin' ? 'Amministratore' : 'Dipendente'" :severity="profilo.ruolo === 'admin' ? 'success' : 'info'" class="uppercase font-bold text-[10px]" />
                <Tag :value="`Account: ${profilo.username}`" severity="secondary" class="font-mono text-[10px]" />
            </div>
        </div>

        <Message v-if="messaggioSuccesso" severity="success" class="mb-4 animate-fade-in" :closable="false">
            Profilo aggiornato con successo nel database aziendale!
        </Message>

        <div v-if="caricamento" class="text-center py-12 text-zinc-400 italic">
            Caricamento dati profilo in corso...
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <Card class="md:col-span-2 bg-white border border-zinc-200 dark:bg-zinc-900 dark:border-zinc-800 shadow-sm rounded-xl">
                <template #title>
                    <div class="text-base font-bold uppercase tracking-wider text-zinc-700 dark:text-zinc-300">
                        Generalità Personali
                    </div>
                </template>
                <template #content>
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Nome</label>
                                <InputText v-model="profilo.nome" class="w-full" placeholder="Inserisci il tuo nome" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Cognome</label>
                                <InputText v-model="profilo.cognome" class="w-full" placeholder="Inserisci il tuo cognome" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Codice Fiscale</label>
                            <InputText v-model="profilo.codice_fiscale" class="w-full uppercase font-mono" placeholder="16 caratteri" maxLength="16" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Email Personale / Contatto</label>
                                <InputText v-model="profilo.email" class="w-full" placeholder="nome@esempio.it" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Telefono</label>
                                <InputText v-model="profilo.telefono" class="w-full" placeholder="+39 333..." />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">IBAN per accredito stipendio</label>
                            <InputText v-model="profilo.iban" class="w-full font-mono" placeholder="IT60..." />
                        </div>
                        
                        <div class="pt-4 border-t border-zinc-100 dark:border-zinc-800 text-right">
                            <Button label="Salva Modifiche Profilo" icon="pi pi-check" class="p-button-success p-button-sm rounded-lg font-bold shadow-sm" @click="salvaProfilo" />
                        </div>
                    </div>
                </template>
            </Card>

            <Card class="bg-white border border-zinc-200 dark:bg-zinc-900 dark:border-zinc-800 shadow-sm rounded-xl h-fit">
                <template #title>
                    <div class="text-base font-bold uppercase tracking-wider text-blue-500">
                        Inquadramento HR
                    </div>
                </template>
                <template #content>
                    <div class="space-y-4">
                        <div class="p-3 bg-blue-500/5 border border-blue-500/10 rounded-xl text-xs text-zinc-500 dark:text-zinc-400 flex items-start gap-2">
                            <i class="pi pi-info-circle text-blue-500 mt-0.5"></i>
                            <span>Questi dati sono bloccati in sola lettura. Per qualsiasi variazione contrattuale, contatta l'ufficio Risorse Umane.</span>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Tipo Contratto</label>
                            <InputText v-model="profilo.tipo_contratto" class="w-full bg-zinc-50 dark:bg-zinc-950 opacity-75 font-semibold cursor-not-allowed" :disabled="true" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-zinc-400 mb-1">Ore Lavorative Giornaliere</label>
                            <InputNumber v-model="profilo.ore_contratto_giorno" class="w-full bg-zinc-50 dark:bg-zinc-950 opacity-75 font-semibold cursor-not-allowed" :disabled="true" suffix=" ore" />
                        </div>
                        
                        <div class="pt-2 text-[11px] text-zinc-400 dark:text-zinc-500 leading-relaxed">
                            * Questo monte ore viene utilizzato dal sistema per convalidare la regolarità delle tue timbrature giornaliere sul cartellino.
                        </div>
                    </div>
                </template>
            </Card>

        </div>
    </div>
</template>