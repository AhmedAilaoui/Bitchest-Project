<template>
  <div class="page page-404">
    <h1>404</h1>
    <p>Page non trouvée</p>
    <router-link to="/" class="back-link">Retour à l'accueil</router-link>
  </div>
</template>

<script>
export default {
  name: "NotFound",
};
</script>

<style scoped>
.page {
  min-height: 70vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  color: #1f2937;
  text-align: center;
}

h1 {
  font-size: 64px;
  margin: 0;
  color: #ef4444;
}

p {
  margin: 0;
  font-size: 18px;
}

.back-link {
  margin-top: 8px;
  color: #2563eb;
  text-decoration: none;
  font-weight: 600;
}

.back-link:hover {
  text-decoration: underline;
}
</style>

