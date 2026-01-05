<template>
  <div class="page page-403">
    <h1>403</h1>
    <p>Accès interdit</p>
    <p class="description">
      Vous n'avez pas les permissions nécessaires pour accéder à cette ressource.
    </p>
    <router-link to="/" class="back-link">Retour à l'accueil</router-link>
  </div>
</template>

<script>
export default {
  // eslint-disable-next-line vue/multi-word-component-names
  name: "Forbidden",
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
  color: #f59e0b;
}

p {
  margin: 0;
  font-size: 18px;
}

.description {
  color: #6b7280;
  font-size: 16px;
  margin-top: 8px;
}

.back-link {
  margin-top: 16px;
  color: #2563eb;
  text-decoration: none;
  font-weight: 600;
}

.back-link:hover {
  text-decoration: underline;
}
</style>

