<script setup>

import { ref, onMounted, provide } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios'; // Assicurati di averlo importato
import AppLayout from './Layout/AppLayout.vue'; // Importa il layout e la login principale
import LoginView from './views/LoginView.vue';
import { useLayout } from './composables/useLayout';

const isLoggedIn = ref(false); // Stato globale per tracciare se l'utente è autenticato
const authChecked = ref(false); // Stato per sapere quando la validazione della sessione è completata
const router = useRouter();  // Per navigare programmaticamente tra le pagine
const { initializeTheme } = useLayout();
provide('isLoggedIn', isLoggedIn); // dobbiamo rendere isLoggedIn disponibile a tutti i componenti figli tramite inject

onMounted(async () => {
  // 1. Controlliamo se abbiamo almeno un'idea di chi siamo
  const savedUserId = localStorage.getItem('user_id');

  if (savedUserId) {
    try {
      // 2. CHIEDIAMO AL SERVER: "Questa sessione è ancora valida?"
      const response = await axios.get('http://localhost:8080/me', { 
        withCredentials: true 
      });

      if (response.data.success) {
        // Il server dice SI: carichiamo la dashboard
        isLoggedIn.value = true;
      } else {
        // Il server dice NO: puliamo tutto e restiamo al login
        isLoggedIn.value = false;
        localStorage.clear();
        router.push('/login');
      }
    } catch (error) {
      // Stampiamo anche l'errore del server per capire se si tratta di un 500
      console.error("Errore validazione sessione:", error.response?.data || error.message);
      
      isLoggedIn.value = false;
      localStorage.clear();
      router.push('/login');
    }
  } else {
    isLoggedIn.value = false;
    router.push('/login');
  }

  authChecked.value = true;
});

onMounted(() => {
  initializeTheme();
});

const onLoginSuccess = () => {
  isLoggedIn.value = true;
};
</script>

<template>
  <div class="min-h-screen bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
    <AppLayout v-if="authChecked && isLoggedIn" />
    <router-view v-else-if="authChecked" />
    <div v-else class="h-screen flex items-center justify-center text-zinc-500 dark:text-zinc-400">
      Caricamento in corso...
    </div>
  </div>
</template>