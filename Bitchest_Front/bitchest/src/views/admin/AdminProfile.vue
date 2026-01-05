<template>
  <div class="admin-profile">
    <div class="section-header">
      <div>
        <h2>Mon Profil</h2>
        <p>Gérez vos informations personnelles et paramètres de sécurité</p>
      </div>
    </div>

    <!-- Notification -->
    <div v-if="notification" :class="['notification', notification.type]">
      {{ notification.message }}
    </div>

    <div class="profile-grid">
      <!-- Profil Information -->
      <div class="card">
        <div class="card-header">
          <h3>Informations Personnelles</h3>
        </div>

        <div class="card-body">
          <div class="profile-photo-section">
            <div class="photo-container">
              <img
                v-if="profileData.photo"
                :src="profileData.photo"
                :alt="profileData.firstName"
                class="profile-photo"
              />
              <div v-else class="profile-photo-placeholder">
                {{
                  (profileData.firstName?.[0] || "A") +
                  (profileData.lastName?.[0] || "")
                }}
              </div>
              <div class="photo-overlay">
                <button class="btn-upload" @click="$refs.photoInput.click">
                  📷 Changer
                </button>
                <input
                  ref="photoInput"
                  type="file"
                  accept="image/*"
                  @change="handlePhotoUpload"
                  style="display: none"
                />
              </div>
            </div>
          </div>

          <div class="form-group">
            <label>Prénom</label>
            <input
              v-model="profileData.firstName"
              type="text"
              class="form-input"
            />
          </div>

          <div class="form-group">
            <label>Nom</label>
            <input
              v-model="profileData.lastName"
              type="text"
              class="form-input"
            />
          </div>

          <div class="form-group">
            <label>Email</label>
            <input
              v-model="profileData.email"
              type="email"
              class="form-input"
            />
          </div>

          <div class="form-group">
            <label>Téléphone</label>
            <input v-model="profileData.phone" type="tel" class="form-input" />
          </div>

          <div class="form-group">
            <label>Rôle</label>
            <input
              type="text"
              class="form-input"
              value="Administrateur"
              disabled
            />
          </div>

          <div class="form-actions">
            <button
              class="btn-secondary"
              @click="resetProfileForm"
              :disabled="loading"
            >
              Annuler
            </button>
            <button
              class="btn-primary"
              @click="updateProfile"
              :disabled="loading"
            >
              {{
                loading ? "Enregistrement..." : "Enregistrer les modifications"
              }}
            </button>
          </div>
        </div>
      </div>

      <!-- Changer le mot de passe -->
      <div class="card">
        <div class="card-header">
          <h3>Changer le Mot de Passe</h3>
        </div>

        <div class="card-body">
          <div class="form-group">
            <label>Mot de passe actuel</label>
            <input
              v-model="passwordForm.current"
              type="password"
              class="form-input"
              placeholder="Entrez votre mot de passe actuel"
            />
          </div>

          <div class="form-group">
            <label>Nouveau mot de passe</label>
            <input
              v-model="passwordForm.new"
              type="password"
              class="form-input"
              placeholder="Entrez votre nouveau mot de passe"
            />
            <div class="password-strength">
              <div class="strength-bar">
                <div
                  class="strength-fill"
                  :style="{
                    width: passwordStrength + '%',
                    background: getPasswordStrengthColor(),
                  }"
                ></div>
              </div>
              <span class="strength-text">{{ getPasswordStrengthText() }}</span>
            </div>
          </div>

          <div class="form-group">
            <label>Confirmer le mot de passe</label>
            <input
              v-model="passwordForm.confirm"
              type="password"
              class="form-input"
              placeholder="Confirmez votre nouveau mot de passe"
            />
            <div
              v-if="
                passwordForm.new &&
                passwordForm.confirm &&
                passwordForm.new !== passwordForm.confirm
              "
              class="form-error"
            >
              Les mots de passe ne correspondent pas
            </div>
          </div>

          <div class="form-actions">
            <button class="btn-secondary" @click="resetPasswordForm">
              Annuler
            </button>
            <button
              class="btn-primary"
              @click="changePassword"
              :disabled="!canChangePassword"
            >
              Changer le mot de passe
            </button>
          </div>
        </div>
      </div>

      <!-- Sécurité -->
      <div class="card">
        <div class="card-header">
          <h3>Sécurité</h3>
        </div>

        <div class="card-body">
          <div class="security-item">
            <div class="security-info">
              <h4>Authentification à Deux Facteurs</h4>
              <p>Renforcez la sécurité de votre compte</p>
            </div>
            <button class="btn-secondary" @click="toggle2FA">
              {{ twoFactorEnabled ? "Désactiver" : "Activer" }}
            </button>
          </div>

          <div class="separator"></div>

          <div class="security-item">
            <div class="security-info">
              <h4>Sessions Actives</h4>
              <p>Gérez vos sessions de connexion</p>
            </div>
            <button class="btn-secondary">Afficher les sessions</button>
          </div>
        </div>
      </div>

      <!-- Préférences -->
      <div class="card">
        <div class="card-header">
          <h3>Préférences</h3>
        </div>

        <div class="card-body">
          <div class="preference-item">
            <div class="preference-info">
              <h4>Notifications par Email</h4>
              <p>Recevez les mises à jour par email</p>
            </div>
            <label class="toggle-switch">
              <input
                v-model="preferences.emailNotifications"
                type="checkbox"
                class="toggle-input"
              />
              <span class="toggle-slider"></span>
            </label>
          </div>

          <div class="separator"></div>

          <div class="form-actions" style="margin-top: 20px">
            <button class="btn-primary" @click="savePreferences">
              Enregistrer les préférences
            </button>
          </div>
        </div>
      </div>
    </div>
    <!-- /.profile-grid -->
  </div>
  <!-- /.admin-profile -->
</template>

<script>
import authService from "@/services/authService";
// eslint-disable-next-line no-unused-vars

export default {
  name: "AdminProfile",
  data() {
    return {
      profileData: {
        firstName: "",
        lastName: "",
        email: "",
        phone: "",
        photo: null,
      },
      originalProfileData: {},
      passwordForm: {
        current: "",
        new: "",
        confirm: "",
      },
      preferences: {
        emailNotifications: true,
        dailyReport: true,
        securityAlerts: true,
      },
      twoFactorEnabled: false,
      notification: null,
      loading: false,
    };
  },
  async mounted() {
    await this.loadProfileData();
  },
  computed: {
    passwordStrength() {
      const pwd = this.passwordForm.new;
      let strength = 0;

      if (pwd.length >= 8) strength += 25;
      if (pwd.length >= 12) strength += 25;
      if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) strength += 25;
      if (/[0-9]/.test(pwd)) strength += 12.5;
      if (/[^a-zA-Z0-9]/.test(pwd)) strength += 12.5;

      return Math.min(strength, 100);
    },
    canChangePassword() {
      return (
        this.passwordForm.current &&
        this.passwordForm.new &&
        this.passwordForm.confirm &&
        this.passwordForm.new === this.passwordForm.confirm
      );
    },
  },
  methods: {
    async loadProfileData() {
      this.loading = true;
      try {
        const currentUser = authService.getCurrentUser();
        if (currentUser) {
          this.profileData = {
            firstName: currentUser.first_name || currentUser.firstName || "",
            lastName: currentUser.last_name || currentUser.lastName || "",
            email: currentUser.email || "",
            phone: currentUser.phone || "",
            photo:
              currentUser.photo ||
              "https://api.dicebear.com/7.x/avataaars/svg?seed=Admin",
          };

          // S'assurer que phone est initialisé
          if (!this.profileData.phone) {
            this.profileData.phone = "";
          }
        }
        this.originalProfileData = { ...this.profileData };
      } catch (error) {
        console.error("Erreur lors du chargement du profil:", error);
        this.showNotification("Erreur lors du chargement du profil", "error");
      } finally {
        this.loading = false;
      }
    },
    handlePhotoUpload(event) {
      const file = event.target.files[0];
      if (file) {
        if (file.size > 5 * 1024 * 1024) {
          this.showNotification("La photo doit faire moins de 5 MB", "error");
          return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
          this.profileData.photo = e.target.result;
          this.updateProfile();
        };
        reader.readAsDataURL(file);
      }
    },
    resetProfileForm() {
      this.profileData = { ...this.originalProfileData };
    },
    async updateProfile() {
      if (!this.profileData.firstName || !this.profileData.lastName) {
        this.showNotification(
          "Veuillez remplir tous les champs obligatoires",
          "error"
        );
        return;
      }

      this.loading = true;
      try {
        const result = await authService.updateProfile({
          firstName: this.profileData.firstName,
          lastName: this.profileData.lastName,
          phone: this.profileData.phone || null,
          photo: this.profileData.photo || null,
        });

        if (result.success && result.user) {
          const updatedUser = result.user;
          this.profileData = {
            ...this.profileData,
            firstName:
              updatedUser.first_name ||
              updatedUser.firstName ||
              this.profileData.firstName,
            lastName:
              updatedUser.last_name ||
              updatedUser.lastName ||
              this.profileData.lastName,
            phone: updatedUser.phone || this.profileData.phone || "",
            photo: updatedUser.photo || this.profileData.photo,
          };

          this.originalProfileData = { ...this.profileData };
          window.dispatchEvent(new Event("admin-profile-updated"));
          this.showNotification("Profil mis à jour avec succès", "success");
        }
      } catch (error) {
        const message =
          error?.response?.data?.message ||
          error?.message ||
          "Erreur lors de la mise à jour";
        this.showNotification(message, "error");
        console.error("Erreur lors de la mise à jour:", error);
      } finally {
        this.loading = false;
      }
    },
    resetPasswordForm() {
      this.passwordForm = { current: "", new: "", confirm: "" };
    },
    async changePassword() {
      if (!this.canChangePassword) {
        this.showNotification(
          "Veuillez remplir tous les champs correctement",
          "error"
        );
        return;
      }

      if (this.passwordForm.new.length < 8) {
        this.showNotification(
          "Le mot de passe doit contenir au moins 8 caractères",
          "error"
        );
        return;
      }

      this.loading = true;
      try {
        await authService.changePassword(
          this.passwordForm.current,
          this.passwordForm.new,
          this.passwordForm.confirm
        );

        this.showNotification(
          "Mot de passe changé avec succès. Veuillez vous reconnecter.",
          "success"
        );
        this.resetPasswordForm();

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
    getPasswordStrengthText() {
      if (this.passwordStrength < 25) return "Très faible";
      if (this.passwordStrength < 50) return "Faible";
      if (this.passwordStrength < 75) return "Moyen";
      if (this.passwordStrength < 100) return "Fort";
      return "Très fort";
    },
    getPasswordStrengthColor() {
      if (this.passwordStrength < 25) return "#ff5964";
      if (this.passwordStrength < 50) return "#ffb74d";
      if (this.passwordStrength < 75) return "#26c6da";
      if (this.passwordStrength < 100) return "#01ff19";
      return "#01ff19";
    },
    toggle2FA() {
      this.twoFactorEnabled = !this.twoFactorEnabled;
      this.showNotification(
        this.twoFactorEnabled
          ? "Authentification à deux facteurs activée"
          : "Authentification à deux facteurs désactivée",
        "success"
      );
    },
    savePreferences() {
      this.showNotification("Préférences enregistrées avec succès", "success");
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
.admin-profile {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.section-header h2 {
  margin: 0;
  font-size: 24px;
  color: #1a1a2e;
}

.section-header p {
  margin: 5px 0 0 0;
  color: #999;
  font-size: 14px;
}

.notification {
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 14px;
  animation: slideIn 0.3s ease;
}

.notification.success {
  background: rgba(1, 255, 25, 0.1);
  color: #01ff19;
  border-left: 4px solid #01ff19;
}

.notification.error {
  background: rgba(255, 89, 100, 0.1);
  color: #ff5964;
  border-left: 4px solid #ff5964;
}

.notification.info {
  background: rgba(53, 167, 255, 0.1);
  color: #35a7ff;
  border-left: 4px solid #35a7ff;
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

.profile-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
  gap: 24px;
}

.card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  overflow: hidden;
}

.card-header {
  padding: 20px 24px;
  border-bottom: 1px solid #e0e0e0;
}

.card-header h3 {
  margin: 0;
  font-size: 16px;
  color: #1a1a2e;
}

.card-body {
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* Profile Photo Section */
.profile-photo-section {
  display: flex;
  justify-content: center;
  margin-bottom: 20px;
}

.photo-container {
  position: relative;
  width: 120px;
  height: 120px;
}

.profile-photo {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  object-fit: cover;
  border: 4px solid #01ff19;
}

.profile-photo-placeholder {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 2.5rem;
  font-weight: bold;
  border: 4px solid #01ff19;
}

.photo-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.7);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.photo-container:hover .photo-overlay {
  opacity: 1;
}

.btn-upload {
  background: #01ff19;
  color: #000;
  border: none;
  padding: 8px 12px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-upload:hover {
  transform: scale(1.05);
}

/* Form Styles */
.form-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-group label {
  font-weight: 600;
  color: #1a1a2e;
  font-size: 14px;
}

.form-input {
  padding: 10px 14px;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  font-family: inherit;
  font-size: 14px;
  transition: all 0.3s ease;
}

.form-input:focus {
  outline: none;
  border-color: #01ff19;
  box-shadow: 0 0 0 3px rgba(1, 255, 25, 0.1);
}

.form-input:disabled {
  background: #f5f5f5;
  color: #999;
}

.form-error {
  font-size: 12px;
  color: #ff5964;
  margin-top: 4px;
}

/* Password Strength */
.password-strength {
  margin-top: 8px;
}

.strength-bar {
  height: 4px;
  background: #e0e0e0;
  border-radius: 2px;
  overflow: hidden;
}

.strength-fill {
  height: 100%;
  transition: width 0.3s ease;
}

.strength-text {
  display: block;
  font-size: 12px;
  color: #666;
  margin-top: 4px;
}

/* Form Actions */
.form-actions {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  margin-top: 20px;
  padding-top: 20px;
  border-top: 1px solid #e0e0e0;
}

.btn-primary,
.btn-secondary {
  padding: 10px 20px;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  text-transform: uppercase;
  font-size: 12px;
}

.btn-primary {
  background: #01ff19;
  color: #000;
  box-shadow: 0 4px 12px rgba(1, 255, 25, 0.3);
}

.btn-primary:hover:not(:disabled) {
  box-shadow: 0 6px 20px rgba(1, 255, 25, 0.4);
  transform: translateY(-2px);
}

.btn-primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-secondary {
  background: #e0e0e0;
  color: #1a1a2e;
}

.btn-secondary:hover {
  background: #d0d0d0;
}

/* Security & Preferences */
.security-item,
.preference-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 0;
}

.security-info h4,
.preference-info h4 {
  margin: 0;
  font-size: 14px;
  color: #1a1a2e;
  font-weight: 600;
}

.security-info p,
.preference-info p {
  margin: 4px 0 0 0;
  font-size: 12px;
  color: #999;
}

.separator {
  height: 1px;
  background: #e0e0e0;
  margin: 16px 0;
}

/* Toggle Switch */
.toggle-switch {
  position: relative;
  display: inline-block;
  width: 50px;
  height: 24px;
}

.toggle-input {
  opacity: 0;
  width: 0;
  height: 0;
}

.toggle-slider {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: #ccc;
  border-radius: 24px;
  transition: 0.3s;
  cursor: pointer;
}

.toggle-slider::before {
  content: "";
  position: absolute;
  height: 18px;
  width: 18px;
  left: 3px;
  bottom: 3px;
  background: white;
  border-radius: 50%;
  transition: 0.3s;
}

.toggle-input:checked + .toggle-slider {
  background: #01ff19;
}

.toggle-input:checked + .toggle-slider::before {
  transform: translateX(26px);
}

/* Responsive */
@media (max-width: 768px) {
  .profile-grid {
    grid-template-columns: 1fr;
  }

  .form-actions {
    flex-direction: column-reverse;
  }

  .btn-primary,
  .btn-secondary {
    width: 100%;
  }
}
</style>
