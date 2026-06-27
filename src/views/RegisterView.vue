<script>
import axios from 'axios';
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog'; // 🚀 IMPORTATO IL DIALOG PER LA LEGGIBILITÀ

export default {
  name: 'RegisterView',
  components: {
    Card,
    InputText,
    Password,
    Button,
    Dialog
  },
  data() {
    return {
      // Stato visibilità modale guidata
      isModalVisible: false,

      // 1. Tutti i campi anagrafici speculari a Impostazioni.vue
      username: '',
      password: '',
      nome: '',
      cognome: '',
      codice_fiscale: '',
      email: '',
      telefono: '',
      iban: '',
      
      // Valori di default iniziali (l'amministrazione gestirà poi i contratti)
      tipo_contratto: 'Da assegnare',
      ore_contratto_giorno: 0,
      ruolo: 'dipendente',

      loading: false 
    }
  },
  methods: {
    // Apre la modale per inserire i dati anagrafici completi
    openAnagraficaModal() {
      if (!this.username || !this.password) {
        alert("Ehilà! Scegli prima uno username e una password per il tuo account.");
        return;
      }
      this.isModalVisible = true;
    },

    async handleRegister() {
      // Controllo validazione campi obbligatori della modale
      if (!this.nome.trim() || !this.cognome.trim() || !this.codice_fiscale.trim()) {
        alert("Nome, Cognome e Codice Fiscale sono obbligatori per completare l'iscrizione aziendale!");
        return;
      }

      this.loading = true;

      // Prepariamo il payload completo da inviare al backend PHP
      const payload = {
        username: this.username,
        password: this.password,
        nome: this.nome,
        cognome: this.cognome,
        codice_fiscale: this.codice_fiscale.toUpperCase(),
        email: this.email,
        telefono: this.telefono,
        iban: this.iban.toUpperCase(),
        tipo_contratto: this.tipo_contratto,
        ore_contratto_giorno: this.ore_contratto_giorno,
        ruolo: this.ruolo
      };

      try {
        // 3. Spediamo la POST al tuo endpoint di registrazione
        const response = await axios.post('http://localhost:8080/register', payload);

        if (response.data.success) {
          alert("Registrazione completata con successo! Benvenuto nel team. Ora verrai portato al login.");
          this.isModalVisible = false;
          this.$router.push('/'); 
        } else {
          alert("Errore: " + response.data.message);
        }

      } catch (error) {
        console.error("Errore registrazione:", error);
        alert("Ops! Qualcosa è andato storto durante il salvataggio dei dati sul server.");
      } finally {
        this.loading = false;
      }
    }
  }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-zinc-50 text-zinc-900 p-4" style="color-scheme: light;">
    
    <div class="w-full max-w-md relative">
      <div class="absolute top-0 left-1/2 -translate-x-1/2 w-40 h-40 bg-blue-100/30 rounded-full blur-3xl opacity-40"></div>
      
      <!-- CARD STEP 1: CREDENZIALI DI ACCESSO -->
      <Card 
        class="w-full border border-zinc-200 shadow-2xl bg-white relative z-10 rounded-2xl overflow-hidden"
        style="background-color: #ffffff !important; color: #18181b !important;"
      >
        <template #title> 
          <div class="text-center pt-2">
            <h1 class="text-2xl font-black text-zinc-900 mb-1" style="color: #18181b !important;">Crea Account Team</h1>
            <p class="text-xs text-zinc-400">Inserisci le credenziali iniziali per il tuo account aziendale</p>
          </div>
        </template>
        
        <template #content>
          <div class="flex flex-col space-y-4">
            
            <div class="flex flex-col gap-1.5">
              <label for="username" class="font-bold text-zinc-600 text-xs uppercase tracking-wider">Scegli Username</label>
              <InputText 
                id="username" 
                v-model="username" 
                placeholder="Es: francesco_sys" 
                class="w-full py-2 px-3 text-sm rounded-lg outline-none"
                style="background-color: #ffffff !important; color: #18181b !important; border: 1px solid #d4d4d8 !important;"
              />
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="password" class="font-bold text-zinc-600 text-xs uppercase tracking-wider">Scegli Password</label>
              <Password 
                id="password" 
                v-model="password" 
                toggleMask 
                :feedback="true" 
                placeholder="Crea una chiave di sicurezza" 
                class="w-full rounded-lg outline-none"
                inputClass="w-full py-2 px-3 text-sm bg-white border border-zinc-300 rounded-lg outline-none"
                :pt="{
                  root: { style: 'width: 100%' },
                  input: { style: 'background-color: #ffffff !important; color: #18181b !important; border: 1px solid #d4d4d8 !important; width: 100%; font-size: 0.875rem;' },
                  panel: { style: 'background-color: #ffffff !important; color: #18181b !important; border: 1px solid #e4e4e7 !important; padding: 1rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); font-size: 0.75rem;' }
                }"
              />
            </div>

            <!-- Avvia la compilazione anagrafica dentro il Dialog -->
            <Button 
              label="Continua con l'Anagrafica" 
              icon="pi pi-arrow-right" 
              iconPos="right"
              @click="openAnagraficaModal" 
              class="w-full py-2.5 mt-2 font-bold text-sm rounded-lg transition-all border-none shadow" 
              style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%) !important; color: #ffffff !important;" 
            />

            <div class="relative flex items-center gap-4 my-1">
              <div class="flex-1 border-t border-zinc-200"></div>
              <span class="text-[10px] text-zinc-400 font-bold tracking-widest">OPPURE</span>
              <div class="flex-1 border-t border-zinc-200"></div>
            </div>

            <p class="text-center text-xs text-zinc-500">
              Hai già un account registrato? 
              <router-link to="/" class="text-blue-600 hover:text-blue-700 font-bold transition-colors">
                Accedi qui
              </router-link>
            </p>
          </div>
        </template>
      </Card>

      <div class="text-center mt-6 text-[10px] text-zinc-400">
        <p>© 2026 Sistema Gestionale Presenze. All rights reserved.</p>
      </div>
    </div>

    <!-- 🚀 DIALOG PER ELEVATA LEGGIBILITÀ: COMPILAZIONE COMPLETA SCHEDA DIPENDENTE -->
    <Dialog 
      v-model:visible="isModalVisible" 
      header="📋 Completamento Profilo Anagrafico Dipendente" 
      modal 
      class="w-11/12 md:w-6/12 lg:w-5/12 rounded-2xl shadow-2xl"
      :closable="true"
    >
      <div class="space-y-4 pt-2 text-xs">
        
        <div class="p-3 bg-zinc-50 rounded-xl border border-zinc-200 flex items-start gap-2">
          <i class="pi pi-info-circle text-blue-500 mt-0.5 text-sm"></i>
          <span class="text-zinc-500 leading-normal">Fornisci le tue generalità reali. Questi dati verranno caricati automaticamente nel tuo pannello personale al primo accesso.</span>
        </div>

        <!-- Sezione 1: Generalità -->
        <div class="space-y-2">
          <h4 class="font-bold text-zinc-400 uppercase tracking-wider text-[10px] m-0 border-b pb-1">1. Generalità Personali</h4>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-zinc-600 mb-1">Nome *</label>
              <InputText v-model="nome" type="text" class="w-full text-xs p-2 rounded-lg border border-zinc-300" placeholder="Inserisci il tuo nome" />
            </div>
            <div>
              <label class="block font-bold text-zinc-600 mb-1">Cognome *</label>
              <InputText v-model="cognome" type="text" class="w-full text-xs p-2 rounded-lg border border-zinc-300" placeholder="Inserisci il tuo cognome" />
            </div>
          </div>
          <div>
            <label class="block font-bold text-zinc-600 mb-1">Codice Fiscale *</label>
            <InputText v-model="codice_fiscale" type="text" class="w-full text-xs p-2 rounded-lg border border-zinc-300 uppercase font-mono" placeholder="16 caratteri" max-length="16" />
          </div>
        </div>

        <!-- Sezione 2: Contatti -->
        <div class="space-y-2 pt-1">
          <h4 class="font-bold text-zinc-400 uppercase tracking-wider text-[10px] m-0 border-b pb-1">2. Contatti e Recapiti</h4>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-zinc-600 mb-1">Email Personale</label>
              <InputText v-model="email" type="email" class="w-full text-xs p-2 rounded-lg border border-zinc-300" placeholder="nome@esempio.it" />
            </div>
            <div>
              <label class="block font-bold text-zinc-600 mb-1">Telefono</label>
              <InputText v-model="telefono" type="text" class="w-full text-xs p-2 rounded-lg border border-zinc-300" placeholder="+39 333..." />
            </div>
          </div>
        </div>

        <!-- Sezione 3: Amministrazione -->
        <div class="space-y-2 pt-1">
          <h4 class="font-bold text-zinc-400 uppercase tracking-wider text-[10px] m-0 border-b pb-1">3. Coordinate di Accredito</h4>
          <div>
            <label class="block font-bold text-zinc-600 mb-1">Codice IBAN per accrediti</label>
            <InputText v-model="iban" type="text" class="w-full text-xs p-2 rounded-lg border border-zinc-300 font-mono uppercase" placeholder="IT60X..." />
          </div>
        </div>

      </div>

      <template #footer>
        <Button label="Annulla" class="p-button-text p-button-secondary p-button-sm rounded-lg" @click="isModalVisible = false" />
        <!-- Il bottone finale lancia la handleRegister con il mega-payload -->
        <Button 
          label="Invia e Completa Registrazione" 
          icon="pi pi-check" 
          class="p-button-success p-button-sm rounded-lg font-bold shadow-md" 
          :loading="loading"
          @click="handleRegister" 
        />
      </template>
    </Dialog>
  </div>
</template>