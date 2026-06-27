import { createRouter, createWebHistory } from 'vue-router';
// Importa i componenti delle viste
import DashboardView from '../views/DashboardView.vue'; 
import LoginView from '../views/LoginView.vue';
import RegisterView from '../views/RegisterView.vue'; 
import PresenzeView from '../views/PresenzeView.vue';
import IsoView from '../views/IsoView.vue';
import OfferteView from '../views/OfferteView.vue';
import MagazzinoView from '../views/MagazzinoView.vue';
import FatturazioneView from '../views/FatturazioneView.vue';
import DipendentiView from '../components/presenze/DipendentiView.vue'; 

const routes = [
  { path: '/', component: DashboardView, name: 'Dashboard' },
  { path: '/dashboard', component: DashboardView, name: 'DashboardAlias' },
  { path: '/login', component: LoginView, name: 'Login' },
  { path: '/register', component: RegisterView, name: 'Register' },
  { path: '/presenze', name: 'Presenze', component: PresenzeView },
  { path: '/iso', name: 'ISO', component: IsoView },
  { path: '/offerte', name: 'Offerte', component: OfferteView },
  { path: '/magazzino', name: 'Magazzino', component: MagazzinoView },
  { path: '/fatturazione', name: 'Fatturazione', component: FatturazioneView },
  { path: '/dipendenti', name: 'Dipendenti', component: DipendentiView }
];

const router = createRouter({  
  history: createWebHistory(), 
  routes,                      
});

router.beforeEach((to, from, next) => {  
  const publicPages = ['/login', '/register'];  
  const authRequired = !publicPages.includes(to.path);  
  const loggedIn = localStorage.getItem('user_id');  
  
  // Recuperiamo il ruolo per blindare la rotta dei dipendenti a livello di navigazione
  const userRuolo = localStorage.getItem('user_ruolo') || 'dipendente';

  // Protezione 1: Se la pagina richiede autenticazione e l'utente non è loggato -> va al login
  if (authRequired && !loggedIn) {  
    return next('/login');  
  }

  // Protezione 2: 🔒 BLOCCO SMANETTONI
  // Se un dipendente normale prova a forzare l'URL scrivendo /dipendenti, lo respingiamo sulla Dashboard
  if (to.path === '/dipendenti' && userRuolo.toLowerCase() !== 'admin') {
    return next('/dashboard');
  }

  next();  
});

export default router;