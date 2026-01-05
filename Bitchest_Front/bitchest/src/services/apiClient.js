import axios from "axios";

const api = axios.create({
  baseURL: process.env.VUE_APP_API_URL || "http://localhost:8000/api",
  headers: {
    "Content-Type": "application/json",
    "Accept": "application/json",
  },
  timeout: 10000,
});

// Interceptor pour ajouter le token d'authentification
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem("bitchest_token");
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Interceptor pour gérer les erreurs
api.interceptors.response.use(
  (res) => res,
  (err) => {
    // Erreur réseau (backend non accessible)
    if (err.code === 'ERR_NETWORK' || err.message === 'Network Error') {
      const errorDetails = {
        message: '❌ Erreur réseau : Le backend n\'est pas accessible.',
        url: api.defaults.baseURL,
        suggestions: [
          '1. Vérifiez que le serveur Laravel est démarré :',
          '   cd Bitchest_Back/bitchest_backend',
          '   php artisan serve',
          '',
          '2. Testez si le backend répond :',
          `   Ouvrez ${api.defaults.baseURL.replace('/api', '')}/api/cryptos/current dans votre navigateur`,
          '',
          '3. Vérifiez que le port 8000 n\'est pas utilisé par un autre processus',
          '',
          '4. Consultez TROUBLESHOOTING.md pour plus d\'aide'
        ]
      };
      
      console.error('❌ Erreur réseau : Le backend n\'est pas accessible.');
      console.error('URL attendue :', errorDetails.url);
      console.error('\n📋 Suggestions :');
      errorDetails.suggestions.forEach(s => console.error(s));
      
      // Afficher une alerte à l'utilisateur (seulement si pas déjà affichée)
      if (!err.config?.silent && !window.__networkErrorShown) {
        window.__networkErrorShown = true;
        setTimeout(() => { window.__networkErrorShown = false; }, 5000);
        alert(
          '❌ Impossible de se connecter au serveur.\n\n' +
          'Vérifiez que le backend Laravel est démarré :\n' +
          '1. Ouvrez un terminal\n' +
          '2. cd Bitchest_Back/bitchest_backend\n' +
          '3. php artisan serve\n\n' +
          'URL attendue : ' + errorDetails.url
        );
      }
      return Promise.reject(err);
    }

    // Erreur 401 (non autorisé)
    if (err?.response?.status === 401) {
      // Nettoyer le localStorage et rediriger vers la page de connexion
      localStorage.removeItem("bitchest_token");
      localStorage.removeItem("bitchest_user");
      // Éviter la redirection infinie si on est déjà sur la page de login
      if (window.location.pathname !== "/" && window.location.pathname !== "/login") {
        window.location.href = "/";
      }
    }

    // Erreur 403 (interdit)
    if (err?.response?.status === 403) {
      console.error("Accès interdit :", err.response.data);
      // Rediriger vers la page 403 si on n'y est pas déjà
      if (window.location.pathname !== "/403") {
        window.location.href = "/403";
      }
    }

    // Erreur 422 (validation)
    if (err?.response?.status === 422) {
      const errors = err.response.data?.errors || {};
      console.error("Erreur de validation :", errors);
    }

    return Promise.reject(err);
  }
);

export default api;

