<script setup>
import { ref, onMounted } from 'vue';
import AppTopbar from './AppTopbar.vue';
import Menu from './Menu.vue'; 
import Button from 'primevue/button';
import Drawer from 'primevue/drawer';
import { useLayout } from '../composables/useLayout';

const { initializeTheme } = useLayout();

const sidebarVisible = ref(false);  // Stato per controllare la visibilità della sidebar mobile
const username = ref('');  // Stato per memorizzare il nome utente da visualizzare nel menu

/**
 * Recupera i dati dell'utente autenticato
 */
const fetchUserData = async () => {
  try {
    const response = await fetch('http://localhost:8080/me', {
      credentials: 'include',
    });
    const data = await response.json();
    if (data.success) {
      username.value = data.user.username;
    }
  } catch (error) {
    console.error('Errore nel recupero dei dati utente:', error);
  }
};

/**
 * Gestisce il logout
 */
const handleLogout = () => {
  username.value = '';
  localStorage.clear();
  window.location.href = '/login';
};

/**
 * Salva i dati (placeholder per future implementazioni)
 */
const handleSaveDati = () => {
  console.log('Salvataggio dati...');
};

/**
 * Chiude la sidebar mobile
 */
const closeSidebar = () => {
  sidebarVisible.value = false;
};

onMounted(() => {
  fetchUserData();
  initializeTheme();
});
</script>

<template>
  <div class="flex h-screen bg-zinc-50 dark:bg-zinc-950 overflow-hidden">
    
    <!-- SIDEBAR MOBILE (Drawer) -->
    <Drawer 
      v-model:visible="sidebarVisible" 
      position="left"
      class="!w-72 md:hidden"
    >
      <template #container="{ closeCallback }">
        <div class="p-6 bg-surface-0 dark:bg-surface-900 h-full flex flex-col">
          <Menu 
            :testo="'Registro Presenze'"
            :username="username"
            @logout="handleLogout"
            @salva-dati="handleSaveDati"
            @close-sidebar="closeSidebar"
          />
          <Button 
            icon="pi pi-times" 
            @click="closeCallback" 
            class="mt-auto self-end"
            text
            rounded
          />
        </div>
      </template>
    </Drawer>

    <!-- SIDEBAR DESKTOP (Fissa a sinistra) -->
    <aside 
      class="hidden md:flex flex-col w-80 shrink-0 bg-surface-0 dark:bg-surface-900 border-r border-surface-200 dark:border-surface-700 overflow-y-auto h-full z-40"
    >
      <div class="p-6 flex-1 overflow-y-auto">
        <Menu 
          :testo="'Registro Presenze'"
          :username="username"
          @logout="handleLogout"
          @salva-dati="handleSaveDati"
          @close-sidebar="closeSidebar"
        />
      </div>
    </aside>

    <!-- MAIN LAYOUT (Header + Content) -->
    <div class="flex-1 flex flex-col min-w-0 h-full">
      
      <!-- TOPBAR FISSA -->
      <header class="sticky top-0 z-30 bg-surface-0 dark:bg-surface-900 shadow-sm border-b border-surface-200 dark:border-surface-700 md:border-none">
        <div class="relative flex items-center justify-between p-4 md:p-6 w-full">
          
          <!-- WRAPPER PER HAMBURGER: Sparisce su desktop (md:hidden) -->
          <div class="md:hidden"> 
            <Button 
              icon="pi pi-bars" 
              @click="sidebarVisible = true"
              text
              rounded
            />
          </div>
          
          <!-- Topbar per Desktop: Appare solo su desktop -->
          <div class="hidden md:flex flex-1"> 
            <AppTopbar />
          </div>

          <!-- Logo Mobile: Appare solo su mobile -->
          <div class="md:hidden absolute left-1/2 -translate-x-1/2">
            <span class="text-xl font-bold text-primary">Presenze</span>
          </div>
        </div>
      </header>

      <!-- CONTENT AREA -->
      <main class="flex-1 overflow-y-auto p-4 md:p-6 w-full">
        <div class="mx-auto w-full max-w-7xl">
          <router-view />
        </div>
      </main>

    </div>
  </div>
</template>
