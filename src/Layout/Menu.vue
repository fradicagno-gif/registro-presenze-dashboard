<script setup>
import { ref } from 'vue';
import axios from 'axios';
import router from '../router';
import Button from 'primevue/button';

const props = defineProps(['username']);
const emit = defineEmits(['logout', 'close-sidebar']);
const isLoggingOut = ref(false);

async function logout() {
    isLoggingOut.value = true;
    try {
        await axios.delete('http://localhost:8080/logout', { withCredentials: true });
        localStorage.clear();
        emit('logout');
        router.push('/login');
    } catch (error) {
        console.error('Errore durante il logout:', error);
        localStorage.clear();
        router.push('/login');
    } finally {
        isLoggingOut.value = false;
    }
}
</script>

<template>
    <div class="flex flex-col h-full justify-between gap-2">
        <div class="flex flex-col gap-1 w-full">
            <div class="text-center p-3.5 bg-zinc-50 dark:bg-zinc-950 rounded-xl border border-zinc-200/60 dark:border-zinc-800/60 mb-3 shadow-sm">
                <span class="text-[10px] uppercase text-zinc-400 font-bold block tracking-wider mb-0.5">Operatore Loggato</span>
                <span class="text-base font-black text-blue-600 dark:text-blue-400 truncate block">{{ username || 'OSPITE' }}</span>
            </div>

            <nav class="flex flex-col gap-1.5 w-full">
                
                <router-link to="/" class="no-underline block w-full" @click="emit('close-sidebar')">
                    <Button label="Dashboard" icon="pi pi-home" class="w-full justify-start p-button-text text-sm !py-2.5 rounded-lg font-semibold text-zinc-700 dark:text-zinc-300" />
                </router-link>

                <router-link to="/presenze" class="no-underline block w-full" @click="emit('close-sidebar')">
                    <Button label="Presenze" icon="pi pi-calendar" class="w-full justify-start p-button-text text-sm !py-2.5 rounded-lg font-semibold text-zinc-700 dark:text-zinc-300" />
                </router-link>

                <router-link to="/iso" class="no-underline block w-full" @click="emit('close-sidebar')">
                    <Button label="ISO" icon="pi pi-check-circle" class="w-full justify-start p-button-text text-sm !py-2.5 rounded-lg font-semibold text-zinc-700 dark:text-zinc-300" />
                </router-link>

                <router-link to="/offerte" class="no-underline block w-full" @click="emit('close-sidebar')">
                    <Button label="Gestione Offerte" icon="pi pi-briefcase" class="w-full justify-start p-button-text text-sm !py-2.5 rounded-lg font-semibold text-zinc-700 dark:text-zinc-300" />
                </router-link>

                <router-link to="/magazzino" class="no-underline block w-full" @click="emit('close-sidebar')">
                    <Button label="Magazzino" icon="pi pi-box" class="w-full justify-start p-button-text text-sm !py-2.5 rounded-lg font-semibold text-zinc-700 dark:text-zinc-300" />
                </router-link>

                <router-link to="/fatturazione" class="no-underline block w-full" @click="emit('close-sidebar')">
                    <Button label="Fatturazione" icon="pi pi-dollar" class="w-full justify-start p-button-text text-sm !py-2.5 rounded-lg font-semibold text-zinc-700 dark:text-zinc-300" />
                </router-link>

            </nav>
        </div>

        <div class="w-full pt-2 mt-auto border-t border-zinc-100 dark:border-zinc-800">
            <Button 
                label="Disconnetti" 
                icon="pi pi-power-off" 
                severity="danger" 
                @click="logout" 
                :loading="isLoggingOut" 
                class="w-full shadow-sm font-bold text-xs p-button-sm rounded-lg"
            />
        </div>
    </div>
</template>