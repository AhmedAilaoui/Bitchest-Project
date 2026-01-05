<template>
  <div class="user-profile">
    <h1>Mon Profil</h1>

    <div class="profile-container">
      <!-- Profile Header -->
      <div class="profile-header">
        <div class="avatar-section">
          <div class="avatar" :style="avatarStyle">
            <img
              v-if="userPhoto"
              :src="userPhoto"
              class="avatar-image"
              :alt="user.first_name"
            />
            <span v-else class="avatar-initials">{{
              getUserInitials() || "U"
            }}</span>
          </div>
          <button @click="triggerPhotoUpload" class="change-photo-btn">
            Changer la photo
          </button>
          <input
            ref="photoInput"
            type="file"
            accept="image/*"
            style="display: none"
            @change="handlePhotoUpload"
          />
        </div>

        <div class="profile-info">
          <div class="info-row">
            <label>Nom Complet</label>
            <p>{{ user.first_name }} {{ user.last_name }}</p>
          </div>
          <div class="info-row">
            <label>Email</label>
            <p>{{ user.email }}</p>
          </div>
          <div class="info-row">
            <label>Téléphone</label>
            <p>{{ user.phone || "Non renseigné" }}</p>
          </div>
          <div class="info-row">
            <label>Date d'Inscription</label>
            <p>{{ formatDate(user.created_at) }}</p>
          </div>
        </div>
      </div>

      <!-- Profile Forms -->
      <div class="profile-forms">
        <!-- Edit Information Form -->
        <form class="form-section" @submit.prevent="updateInfo">
          <h2>Modifier les Informations</h2>

          <div class="form-group">
            <label for="firstName">Prénom</label>
            <input
              id="firstName"
              v-model="form.first_name"
              type="text"
              class="form-control"
              required
            />
          </div>

          <div class="form-group">
            <label for="lastName">Nom</label>
            <input
              id="lastName"
              v-model="form.last_name"
              type="text"
              class="form-control"
              required
            />
          </div>

          <div class="form-group">
            <label for="phone">Téléphone</label>
            <input
              id="phone"
              v-model="form.phone"
              type="tel"
              class="form-control"
            />
          </div>

          <button type="submit" class="btn btn-primary" :disabled="loading">
            {{ loading ? "Enregistrement..." : "Enregistrer" }}
          </button>
        </form>

        <!-- Change Password Form -->
        <form class="form-section" @submit.prevent="changePassword">
          <h2>Changer le Mot de Passe</h2>

          <div class="form-group">
            <label for="currentPassword">Mot de Passe Actuel</label>
            <input
              id="currentPassword"
              v-model="passwordForm.current_password"
              type="password"
              class="form-control"
              required
            />
          </div>

          <div class="form-group">
            <label for="newPassword">Nouveau Mot de Passe</label>
            <input
              id="newPassword"
              v-model="passwordForm.new_password"
              type="password"
              class="form-control"
              required
            />
          </div>

          <div class="form-group">
            <label for="confirmPassword">Confirmer le Mot de Passe</label>
            <input
              id="confirmPassword"
              v-model="passwordForm.confirm_password"
              type="password"
              class="form-control"
              required
            />
          </div>

          <button type="submit" class="btn btn-primary" :disabled="loading">
            {{ loading ? "Changement..." : "Changer le Mot de Passe" }}
          </button>
        </form>
      </div>

      <!-- Account Settings -->
      <div class="settings-section">
        <h2>Paramètres du Compte</h2>

        <div class="setting-item">
          <div class="setting-info">
            <h3>Authentification Deux Facteurs</h3>
            <p>
              Sécurisez votre compte avec une authentification supplémentaire
            </p>
          </div>
          <button class="btn btn-secondary">Activer</button>
        </div>

        <div class="setting-item">
          <div class="setting-info">
            <h3>Notifications par Email</h3>
            <p>Recevez des alertes pour les transactions importantes</p>
          </div>
          <label class="toggle-switch">
            <input v-model="settings.email_notifications" type="checkbox" />
            <span class="slider"></span>
          </label>
        </div>

        <div class="setting-item">
          <div class="setting-info">
            <h3>Notifications SMS</h3>
            <p>Recevez des alertes par SMS</p>
          </div>
          <label class="toggle-switch">
            <input v-model="settings.sms_notifications" type="checkbox" />
            <span class="slider"></span>
          </label>
        </div>
      </div>

      <!-- Danger Zone -->
      <div class="danger-zone">
        <h2>Zone Critique</h2>
        <button @click="deleteAccount" class="btn btn-danger">
          Supprimer le Compte
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import authService from "@/services/authService";

export default {
  name: "UserProfile",
  data() {
    return {
      user: {
        first_name: "",
        last_name: "",
        email: "",
        phone: "",
        created_at: null,
      },
      form: {
        first_name: "",
        last_name: "",
        phone: "",
      },
      passwordForm: {
        current_password: "",
        new_password: "",
        confirm_password: "",
      },
      settings: {
        email_notifications: true,
        sms_notifications: false,
      },
      userPhoto: null,
      loading: false,
      notification: null,
    };
  },
  async mounted() {
    await this.loadUserData();
    this.loadUserPhoto();
    this.loadUserSettings();
  },
  computed: {
    avatarStyle() {
      if (this.userPhoto) {
        return {
          background: "none",
        };
      }
      return {};
    },
  },
  watch: {
    settings: {
      handler() {
        this.saveUserSettings();
      },
      deep: true,
    },
  },
  methods: {
    loadUserPhoto() {
      const currentUser = authService.getCurrentUser();
      if (currentUser?.photo) {
        this.userPhoto = currentUser.photo;
      } else {
        const savedPhoto = localStorage.getItem("userPhoto");
        if (savedPhoto) {
          this.userPhoto = savedPhoto;
        }
      }
    },
    loadUserSettings() {
      const savedSettings = localStorage.getItem("userSettings");
      if (savedSettings) {
        try {
          this.settings = JSON.parse(savedSettings);
        } catch (e) {
          console.error("Erreur lors de la lecture des paramètres:", e);
        }
      }
    },
    saveUserSettings() {
      localStorage.setItem("userSettings", JSON.stringify(this.settings));
    },
    triggerPhotoUpload() {
      this.$refs.photoInput.click();
    },
    handlePhotoUpload(event) {
      const file = event.target.files[0];
      if (!file) return;

      // Validate file size (max 5MB)
      if (file.size > 5 * 1024 * 1024) {
        this.showNotification("La photo doit faire moins de 5 MB", "error");
        return;
      }

      // Validate file type
      if (!file.type.startsWith("image/")) {
        this.showNotification(
          "Veuillez sélectionner une image valide",
          "error"
        );
        return;
      }

      const reader = new FileReader();
      reader.onload = (e) => {
        const base64String = e.target.result;
        this.userPhoto = base64String;
        this.user.photo = base64String;

        // Save to localStorage temporairement
        localStorage.setItem("userPhoto", base64String);

        // Mettre à jour immédiatement via l'API
        this.updateInfo();

        // Reset input
        this.$refs.photoInput.value = "";
      };
      reader.readAsDataURL(file);
    },
    async loadUserData() {
      this.loading = true;
      try {
        // Charger depuis authService (données du login)
        const currentUser = authService.getCurrentUser();
        if (currentUser) {
          this.user = {
            first_name: currentUser.first_name || currentUser.firstName || "",
            last_name: currentUser.last_name || currentUser.lastName || "",
            email: currentUser.email || "",
            phone: currentUser.phone || "",
            created_at: currentUser.created_at || new Date(),
            photo: currentUser.photo || null,
          };
        }

        this.form = {
          first_name: this.user.first_name || "",
          last_name: this.user.last_name || "",
          phone: this.user.phone || "",
        };

        // S'assurer que user.phone est initialisé
        if (!this.user.phone) {
          this.user.phone = "";
        }
      } catch (error) {
        console.error("Erreur lors du chargement des données:", error);
        this.showNotification("Erreur lors du chargement du profil", "error");
      } finally {
        this.loading = false;
      }
    },
    getUserInitials() {
      const firstName = this.user?.first_name || this.user?.firstName || "";
      const lastName = this.user?.last_name || this.user?.lastName || "";
      const firstInitial = firstName ? firstName.charAt(0) : "U";
      const lastInitial = lastName ? lastName.charAt(0) : "";
      return (firstInitial + lastInitial).toUpperCase() || "U";
    },
    formatDate(date) {
      return new Intl.DateTimeFormat("fr-FR", {
        year: "numeric",
        month: "long",
        day: "numeric",
      }).format(new Date(date));
    },
    async updateInfo() {
      if (!this.form.first_name || !this.form.last_name) {
        this.showNotification(
          "Veuillez remplir tous les champs obligatoires",
          "error"
        );
        return;
      }

      this.loading = true;

      // Préparer les données à envoyer
      const updateData = {
        first_name: this.form.first_name,
        last_name: this.form.last_name,
        photo: this.userPhoto || null,
      };

      // Inclure le téléphone même s'il est vide (sera null côté backend)
      if (this.form.phone && this.form.phone.trim()) {
        updateData.phone = this.form.phone.trim();
      } else {
        updateData.phone = null;
      }

      try {
        const result = await authService.updateProfile({
          firstName: updateData.first_name,
          lastName: updateData.last_name,
          phone: updateData.phone || null,
          photo: updateData.photo || null,
        });

        if (result.success && result.user) {
          const updatedUser = result.user;
          // Utiliser les valeurs du serveur en priorité
          const phoneValue =
            updatedUser.phone !== undefined && updatedUser.phone !== null
              ? updatedUser.phone
              : this.form.phone || "";

          this.user = {
            ...this.user,
            first_name:
              updatedUser.first_name ||
              updatedUser.firstName ||
              this.form.first_name,
            last_name:
              updatedUser.last_name ||
              updatedUser.lastName ||
              this.form.last_name,
            phone: phoneValue,
            photo: updatedUser.photo || this.userPhoto,
          };

          // Mettre à jour le formulaire avec les nouvelles valeurs
          this.form.phone = phoneValue;
        }

        this.showNotification(
          "Informations mises à jour avec succès !",
          "success"
        );
      } catch (error) {
        console.error("Erreur lors de la mise à jour:", error);
        console.error("Réponse complète:", error?.response);
        console.error("Données de la réponse:", error?.response?.data);
        console.error("Données envoyées:", updateData);

        let message =
          error?.response?.data?.message ||
          error?.message ||
          "Erreur lors de la mise à jour";
        if (error?.response?.data?.errors) {
          const errorMessages = Object.values(
            error.response.data.errors
          ).flat();
          message = errorMessages.join(", ");
        }

        this.showNotification(message, "error");
      } finally {
        this.loading = false;
      }
    },
    async changePassword() {
      if (
        this.passwordForm.new_password !== this.passwordForm.confirm_password
      ) {
        this.showNotification(
          "Les mots de passe ne correspondent pas !",
          "error"
        );
        return;
      }

      if (this.passwordForm.new_password.length < 8) {
        this.showNotification(
          "Le mot de passe doit contenir au moins 8 caractères",
          "error"
        );
        return;
      }

      this.loading = true;
      try {
        await authService.changePassword(
          this.passwordForm.current_password,
          this.passwordForm.new_password,
          this.passwordForm.confirm_password
        );

        this.showNotification(
          "Mot de passe changé avec succès ! Veuillez vous reconnecter.",
          "success"
        );
        this.passwordForm = {
          current_password: "",
          new_password: "",
          confirm_password: "",
        };

        // Déconnexion après changement de mot de passe
        setTimeout(() => {
          authService.logout();
          this.$router.push("/");
        }, 2000);
      } catch (error) {
        const message =
          error?.response?.data?.message ||
          error?.message ||
          "Erreur lors du changement de mot de passe";
        this.showNotification(message, "error");
        console.error("Erreur lors du changement de mot de passe:", error);
      } finally {
        this.loading = false;
      }
    },
    deleteAccount() {
      if (confirm("Êtes-vous sûr ? Cette action est irréversible.")) {
        this.showNotification(
          "Cette fonctionnalité n'est pas encore disponible",
          "error"
        );
        // TODO: Implémenter la suppression de compte via API
      }
    },
    showNotification(message, type = "info") {
      this.notification = { message, type };
      setTimeout(() => {
        this.notification = null;
      }, 3000);
    },
  },
};
</script>

<style scoped>
.user-profile {
  animation: fadeIn 0.3s ease-in;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

h1 {
  margin-bottom: 2rem;
  color: #1f2937;
  font-size: 32px;
  font-weight: 700;
}

.profile-container {
  max-width: 900px;
  margin: 0 auto;
}

/* Profile Header */
.profile-header {
  background: white;
  border-radius: 16px;
  padding: 2rem;
  margin-bottom: 2rem;
  display: flex;
  gap: 2rem;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.avatar-section {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
}

.avatar {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 2.5rem;
  font-weight: bold;
  box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
  overflow: hidden;
  position: relative;
}

.avatar-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar-initials {
  font-size: 2.5rem;
  font-weight: bold;
}

.change-photo-btn {
  padding: 0.5rem 1rem;
  background-color: #f0f0f0;
  border: 1px solid #ddd;
  border-radius: 4px;
  cursor: pointer;
  font-size: 0.9rem;
  transition: all 0.3s ease;
}

.change-photo-btn:hover {
  background-color: #e0e0e0;
}

.profile-info {
  flex: 1;
}

.info-row {
  margin-bottom: 1.5rem;
}

.info-row label {
  display: block;
  font-size: 0.85rem;
  color: #999;
  text-transform: uppercase;
  font-weight: 600;
  margin-bottom: 0.3rem;
}

.info-row p {
  margin: 0;
  font-size: 1.1rem;
  color: #333;
}

/* Forms */
.profile-forms {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 2rem;
  margin-bottom: 2rem;
}

.form-section {
  background: white;
  border-radius: 16px;
  padding: 2rem;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.form-section h2 {
  margin-top: 0;
  margin-bottom: 1.5rem;
  color: #333;
  font-size: 1.3rem;
}

.form-group {
  margin-bottom: 1.5rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  color: #333;
  font-weight: 500;
}

.form-control {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 1rem;
  transition: all 0.3s ease;
  box-sizing: border-box;
}

.form-control:focus {
  outline: none;
  border-color: #667eea;
  box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Buttons */
.btn {
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 1rem;
  font-weight: 500;
  transition: all 0.3s ease;
  text-transform: uppercase;
}

.btn-primary {
  background-color: #667eea;
  color: white;
  width: 100%;
}

.btn-primary:hover {
  background-color: #764ba2;
}

.btn-secondary {
  background-color: #f0f0f0;
  color: #333;
  border: 1px solid #ddd;
}

.btn-secondary:hover {
  background-color: #e0e0e0;
}

.btn-danger {
  background-color: #ef4444;
  color: white;
  width: 100%;
}

.btn-danger:hover {
  background-color: #dc2626;
}

/* Settings */
.settings-section {
  background: white;
  border-radius: 16px;
  padding: 2rem;
  margin-bottom: 2rem;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.settings-section h2 {
  margin-top: 0;
  margin-bottom: 1.5rem;
  color: #333;
}

.setting-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid #eee;
}

.setting-item:last-child {
  border-bottom: none;
}

.setting-info h3 {
  margin: 0 0 0.3rem 0;
  color: #333;
}

.setting-info p {
  margin: 0;
  color: #999;
  font-size: 0.9rem;
}

/* Toggle Switch */
.toggle-switch {
  display: inline-flex;
  align-items: center;
  cursor: pointer;
  position: relative;
}

.toggle-switch input {
  display: none;
}

.slider {
  display: inline-block;
  width: 50px;
  height: 24px;
  background-color: #ccc;
  border-radius: 12px;
  transition: all 0.3s ease;
}

.toggle-switch input:checked + .slider {
  background-color: #667eea;
}

.slider::after {
  content: "";
  position: absolute;
  width: 20px;
  height: 20px;
  background-color: white;
  border-radius: 50%;
  top: 2px;
  left: 2px;
  transition: all 0.3s ease;
}

.toggle-switch input:checked + .slider::after {
  left: 28px;
}

/* Danger Zone */
.danger-zone {
  background: #fff5f5;
  border: 2px solid #ef4444;
  border-radius: 16px;
  padding: 2rem;
}

.danger-zone h2 {
  margin-top: 0;
  color: #ef4444;
}

.notification {
  padding: 12px 16px;
  border-radius: 8px;
  margin-bottom: 1rem;
  font-size: 14px;
  animation: slideIn 0.3s ease;
}

.notification.success {
  background: rgba(34, 197, 94, 0.1);
  color: #22c55e;
  border-left: 4px solid #22c55e;
}

.notification.error {
  background: rgba(239, 68, 68, 0.1);
  color: #ef4444;
  border-left: 4px solid #ef4444;
}

.notification.info {
  background: rgba(59, 130, 246, 0.1);
  color: #3b82f6;
  border-left: 4px solid #3b82f6;
}

@keyframes slideIn {
  from {
    transform: translateX(-20px);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

.loading-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(255, 255, 255, 0.9);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.loading-overlay p {
  font-size: 18px;
  color: #667eea;
  font-weight: 600;
}

@media (max-width: 768px) {
  .profile-header {
    flex-direction: column;
    align-items: center;
  }

  .profile-forms {
    grid-template-columns: 1fr;
  }

  .setting-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
}
</style>
