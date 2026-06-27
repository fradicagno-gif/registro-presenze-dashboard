import "./assets/styles/main.css";
import Aura from "@primeuix/themes/aura"; 
import PrimeVue from "primevue/config"; 
import { createApp } from "vue";
import App from "./App.vue";
import router from "./router"; 
import axios from "axios";

// Configurazione globale axios
axios.defaults.withCredentials = true;

const app = createApp(App); 

app.use(PrimeVue, {
    theme: {
        preset: Aura,
        options: {
            darkModeSelector: ".dark, .p-dark",
        },
    },
    // Qui abbiamo unito la lingua e il primo giorno della settimana
    locale: {
        firstDayOfWeek: 1,
        dayNames: ["Domenica", "Lunedì", "Martedì", "Mercoledì", "Giovedì", "Venerdì", "Sabato"],
        dayNamesShort: ["Dom", "Lun", "Mar", "Mer", "Gio", "Ven", "Sab"],
        dayNamesMin: ["Do", "Lu", "Ma", "Me", "Gi", "Ve", "Sa"],
        monthNames: ["Gennaio", "Febbraio", "Marzo", "Aprile", "Maggio", "Giugno", "Luglio", "Agosto", "Settembre", "Ottobre", "Novembre", "Dicembre"],
        monthNamesShort: ["Gen", "Feb", "Mar", "Apr", "Mag", "Giu", "Lug", "Ago", "Set", "Ott", "Nov", "Dic"],
    }
});

app.use(router);
app.mount("#app");