<script setup>
import { ref, reactive, inject } from 'vue'; // Aggiungi inject qui
import { useRouter } from 'vue-router';
import axios from 'axios';
// Importa i componenti PrimeVue se non sono globali!
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Button from 'primevue/button';

// --- 🕵️‍♂️ IL SEGRETO: Prendiamo la variabile da App.vue ---
const isLoggedIn = inject('isLoggedIn'); 
const router = useRouter();

const loading = ref(false);
const form = reactive({
  username: '',
  password: ''
});

const handleLogin = async () => {
  if (!form.username || !form.password) {
    alert("Controlla di aver inserito username e password correttamente!");
    return;
  }

  loading.value = true;
  
  try {
    const response = await axios.post('http://localhost:8080/login', form, {
        withCredentials: true // FONDAMENTALE per le sessioni PHP!
    });
    
    if (response.data.success) {
      localStorage.setItem('user_id', response.data.user.id);
      localStorage.setItem('username', response.data.user.username);
      
      // --- 🚀 LA MAGIA: Cambiamo lo stato globale! ---
      isLoggedIn.value = true; 
      router.push('/');
      
      // Non serve l'alert se entriamo subito, è più professionale!
    } else {
      alert("Credenziali errate!");
    }
  } catch (error) {
    console.error("Errore nel login:", error);
    alert("Errore di connessione!");
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-zinc-50 text-zinc-900 p-4" style="color-scheme: light;">
    
    <div class="w-full max-w-md relative">
      <div class="absolute top-0 left-1/2 -translate-x-1/2 w-40 h-40 bg-emerald-100/30 rounded-full blur-3xl opacity-40"></div>
      
      <Card 
        class="w-full border border-zinc-200 shadow-2xl bg-white relative z-10"
        style="background-color: #ffffff !important; color: #18181b !important;"
      >
        
        <template #title> 
          <div class="text-center">
            <h1 class="text-3xl font-bold text-zinc-900 mb-2" style="color: #18181b !important;">Accedi</h1>
            <p class="text-sm text-zinc-500">Entra nella tua area di lavoro</p>
          </div>
        </template>

        <template #content>
          <div class="flex flex-col space-y-5" @keyup.enter="handleLogin">
            
            <div class="flex flex-col gap-2.5">
              <label for="username" class="font-semibold text-zinc-700 text-sm">Nome Utente</label>
              <InputText 
                id="username" 
                v-model="form.username" 
                placeholder="Inserisci il tuo username" 
                class="w-full py-2.5 px-4 rounded-lg placeholder-zinc-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/10 transition-all outline-none"
                style="background-color: #ffffff !important; color: #18181b !important; border: 1px solid #d4d4d8 !important;"
              />
            </div>

            <div class="flex flex-col gap-2.5">
              <label for="password" class="font-semibold text-zinc-700 text-sm">Password</label>
              <Password 
                id="password" 
                v-model="form.password" 
                :feedback="false" 
                toggleMask 
                placeholder="Inserisci la tua password" 
                class="w-full rounded-lg outline-none"
                
                inputClass="w-full py-2.5 px-4 bg-white! text-zinc-900! border border-zinc-300! rounded-lg outline-none"
                
                :pt="{
                  root: { style: 'width: 100%' },
                  input: { 
                    style: 'background-color: #ffffff !important; color: #18181b !important; border: 1px solid #d4d4d8 !important; width: 100%;' 
                  },
                  pcInput: {
                    root: {
                      style: 'background-color: #ffffff !important; color: #18181b !important; border: 1px solid #d4d4d8 !important; width: 100%;'
                    }
                  }
                }"
              />
            </div>

            <Button 
              label="Entra in Centrale" 
              icon="pi pi-sign-in" 
              @click="handleLogin" 
              :loading="loading" 
              class="w-full py-3 mt-2 font-semibold text-base rounded-lg transition-all shadow-md hover:shadow-lg border-none" 
              style="background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important; color: #ffffff !important;" 
            />

            <div class="relative flex items-center gap-4 my-2">
              <div class="flex-1 border-t border-zinc-200"></div>
              <span class="text-xs text-zinc-400 font-medium">NUOVO ACCOUNT</span>
              <div class="flex-1 border-t border-zinc-200"></div>
            </div>

            <p class="text-center text-sm text-zinc-600">
              Non hai ancora un account? 
              <router-link to="/register" class="text-blue-600 hover:text-blue-700 font-semibold transition-colors">
                Registrati qui!
              </router-link>
            </p>
          </div>
        </template>
      </Card>

      <div class="text-center mt-8 text-xs text-zinc-400">
        <p>© 2026 Sistema Gestionale Presenze. All rights reserved.</p>
      </div>
    </div>
  </div>
</template>