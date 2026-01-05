<template>
  <div class="client-management">
    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card pending">
        <div class="stat-content">
          <span class="stat-label">Demandes en Attente</span>
          <p class="stat-value">{{ stats.pending }}</p>
        </div>
        <span class="stat-icon">📋</span>
      </div>

      <div class="stat-card approved">
        <div class="stat-content">
          <span class="stat-label">Clients Approuvés</span>
          <p class="stat-value">{{ stats.approved }}</p>
        </div>
        <span class="stat-icon">✅</span>
      </div>

      <div class="stat-card rejected">
        <div class="stat-content">
          <span class="stat-label">Demandes Rejetées</span>
          <p class="stat-value">{{ stats.rejected }}</p>
        </div>
        <span class="stat-icon">❌</span>
      </div>

      <div class="stat-card total">
        <div class="stat-content">
          <span class="stat-label">Total des Demandes</span>
          <p class="stat-value">{{ stats.total }}</p>
        </div>
        <span class="stat-icon">📊</span>
      </div>
    </div>

    <!-- Tab Navigation -->
    <div class="tabs">
      <button
        v-for="tab in tabs"
        :key="tab"
        :class="['tab', { active: activeTab === tab }]"
        @click="activeTab = tab"
      >
        {{ tab === "pending" ? "📋 En Attente" : "" }}
        {{ tab === "approved" ? "✅ Approuvées" : "" }}
        {{ tab === "rejected" ? "❌ Rejetées" : "" }}
      </button>
    </div>

    <!-- Pending Requests Table -->
    <div v-if="activeTab === 'pending'" class="card">
      <div class="card-header">
        <h3>Demandes en Attente d'Approbation</h3>
        <span class="badge">{{ stats.pending }}</span>
      </div>

      <div v-if="displayedRequests.length === 0" class="empty-state">
        <p>Aucune demande en attente</p>
      </div>

      <div v-else class="requests-list">
        <div
          v-for="request in displayedRequests"
          :key="request.id"
          class="request-card"
        >
          <div class="request-header">
            <div class="request-info">
              <p class="request-name">
                {{
                  request.user
                    ? `${request.user.first_name} ${request.user.last_name}`
                    : request.email
                }}
              </p>
              <p class="request-email">{{ request.email }}</p>
            </div>
            <p class="request-date">
              {{ formatDate(request.created_at || request.submittedAt) }}
            </p>
          </div>

          <div class="request-actions">
            <button
              class="btn btn-approve"
              @click="openCreateAccountModal(request.id)"
            >
              ✅ Approuver & Créer Compte
            </button>
            <button class="btn btn-reject" @click="showRejectModal(request.id)">
              ❌ Rejeter
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Approved Clients Table -->
    <div v-if="activeTab === 'approved'" class="card">
      <div class="card-header">
        <h3>Clients Approuvés</h3>
        <span class="badge green">{{ stats.approved }}</span>
      </div>

      <div v-if="displayedRequests.length === 0" class="empty-state">
        <p>Aucun client approuvé</p>
      </div>

      <div v-else class="requests-list">
        <div
          v-for="request in displayedRequests"
          :key="request.id"
          class="request-card approved"
        >
          <div class="request-header">
            <div class="request-info">
              <p class="request-name">
                {{
                  request.user
                    ? `${request.user.first_name} ${request.user.last_name}`
                    : request.email
                }}
              </p>
              <p class="request-email">{{ request.email }}</p>
            </div>
            <div class="request-dates">
              <p class="request-date">
                Approuvé:
                {{ formatDate(request.updated_at || request.approvedAt) }}
              </p>
            </div>
          </div>

          <div class="request-actions">
            <button class="btn btn-reject" @click="showRejectModal(request.id)">
              ❌ Révoquer
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Rejected Requests Table -->
    <div v-if="activeTab === 'rejected'" class="card">
      <div class="card-header">
        <h3>Demandes Rejetées</h3>
        <span class="badge red">{{ stats.rejected }}</span>
      </div>

      <div v-if="displayedRequests.length === 0" class="empty-state">
        <p>Aucune demande rejetée</p>
      </div>

      <div v-else class="requests-list">
        <div
          v-for="request in displayedRequests"
          :key="request.id"
          class="request-card rejected"
        >
          <div class="request-header">
            <div class="request-info">
              <p class="request-name">
                {{
                  request.user
                    ? `${request.user.first_name} ${request.user.last_name}`
                    : request.email
                }}
              </p>
              <p class="request-email">{{ request.email }}</p>
            </div>
            <p class="request-date">
              {{ formatDate(request.created_at || request.submittedAt) }}
            </p>
          </div>

          <div class="rejection-reason" v-if="request.rejectionReason">
            <strong>Raison:</strong> {{ request.rejectionReason }}
          </div>

          <div class="request-actions">
            <button class="btn btn-danger" @click="deleteRequest(request.id)">
              🗑️ Supprimer
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Reject Modal -->
    <div
      v-if="showRejectForm"
      class="modal-overlay"
      @click="showRejectForm = false"
    >
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h2>Raison du Rejet</h2>
          <button class="modal-close" @click="showRejectForm = false">×</button>
        </div>
        <div class="modal-body">
          <textarea
            v-model="rejectionReason"
            placeholder="Entrez la raison du rejet (optionnel)"
            class="form-textarea"
          ></textarea>
        </div>
        <div class="modal-footer">
          <button class="btn btn-light" @click="showRejectForm = false">
            Annuler
          </button>
          <button class="btn btn-danger" @click="confirmReject">
            Confirmer le Rejet
          </button>
        </div>
      </div>
    </div>

    <!-- Create Account Modal -->
    <div
      v-if="showCreateAccountModal"
      class="modal-overlay"
      @click="closeCreateAccountModal"
    >
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h2>Créer un Compte Utilisateur</h2>
          <button class="modal-close" @click="closeCreateAccountModal">
            ×
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Prénom</label>
            <input
              v-model="newAccount.firstName"
              type="text"
              class="form-input"
              placeholder="Prénom"
            />
          </div>
          <div class="form-group">
            <label>Nom</label>
            <input
              v-model="newAccount.lastName"
              type="text"
              class="form-input"
              placeholder="Nom"
            />
          </div>
          <div class="form-group">
            <label>Email</label>
            <input
              v-model="newAccount.email"
              type="email"
              class="form-input"
              placeholder="Email"
              disabled
            />
          </div>
          <div class="form-group">
            <label>Mot de passe</label>
            <div style="display: flex; gap: 10px">
              <input
                v-model="newAccount.password"
                type="text"
                class="form-input"
                placeholder="Saisissez ou générez un mot de passe"
              />
              <button
                class="btn-generate"
                @click="generatePassword"
                title="Générer un mot de passe aléatoire"
              >
                🔄 Générer
              </button>
              <button
                class="btn-copy"
                @click="copyToClipboard(newAccount.password)"
                :disabled="!newAccount.password"
                title="Copier le mot de passe"
              >
                📋 Copier
              </button>
            </div>
            <small style="color: #999; margin-top: 5px"
              >Saisissez manuellement un mot de passe ou cliquez sur "Générer"
              pour en créer un automatiquement</small
            >
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-light" @click="closeCreateAccountModal">
            Annuler
          </button>
          <button class="btn btn-approve" @click="confirmCreateAccount">
            ✅ Créer Compte & Envoyer Email
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import clientRequestService from "@/services/clientRequestService";
import emailService from "@/services/emailService";
import authService from "@/services/authService";

export default {
  name: "ClientManagement",
  data() {
    return {
      activeTab: "pending",
      tabs: ["pending", "approved", "rejected", "emails"],
      stats: {
        total: 0,
        pending: 0,
        approved: 0,
        rejected: 0,
      },
      allRequests: [],
      displayedRequests: [],
      showRejectForm: false,
      rejectionReason: "",
      currentRequestId: null,
      showCreateAccountModal: false,
      allEmails: [],
      visiblePasswords: {},
      newAccount: {
        email: "",
        firstName: "",
        lastName: "",
        password: "",
      },
    };
  },
  async mounted() {
    await this.loadData();
    this.refreshEmails();
  },
  watch: {
    activeTab() {
      this.updateDisplayedRequests();
      // Charger les emails quand on passe à l'onglet emails
      if (this.activeTab === "emails") {
        this.refreshEmails();
      }
    },
  },
  methods: {
    async loadData() {
      try {
        this.allRequests = await clientRequestService.getAllRequests();
        this.stats = await clientRequestService.getStats();
        this.updateDisplayedRequests();
      } catch (error) {
        console.error("Erreur lors du chargement des demandes:", error);
        this.allRequests = [];
        this.stats = { total: 0, pending: 0, approved: 0, rejected: 0 };
      }
    },

    updateDisplayedRequests() {
      if (!this.allRequests || this.allRequests.length === 0) {
        this.displayedRequests = [];
        return;
      }

      if (this.activeTab === "pending") {
        this.displayedRequests = this.allRequests.filter(
          (r) => !r.is_approved && !r.is_rejected
        );
      } else if (this.activeTab === "approved") {
        this.displayedRequests = this.allRequests.filter((r) => r.is_approved);
      } else if (this.activeTab === "rejected") {
        this.displayedRequests = this.allRequests.filter((r) => r.is_rejected);
      }
    },

    openCreateAccountModal(id) {
      const request = this.allRequests.find((r) => r.id === id);
      if (request) {
        this.currentRequestId = id;
        this.newAccount.email = request.email;
        const userName = request.user
          ? `${request.user.first_name || ""} ${
              request.user.last_name || ""
            }`.trim()
          : request.email.split("@")[0];
        this.newAccount.firstName = userName.split(" ")[0] || "";
        this.newAccount.lastName = userName.split(" ").slice(1).join(" ") || "";
        this.newAccount.password = ""; // L'admin doit générer ou saisir manuellement
        this.showCreateAccountModal = true;
      }
    },

    generatePassword() {
      this.newAccount.password = emailService.generatePassword();
    },

    closeCreateAccountModal() {
      this.showCreateAccountModal = false;
      this.newAccount = {
        email: "",
        firstName: "",
        lastName: "",
        password: "",
      };
    },

    async confirmCreateAccount() {
      if (!this.newAccount.firstName || !this.newAccount.lastName) {
        alert("Veuillez remplir le prénom et le nom!");
        return;
      }

      // Vérifier que le mot de passe a été saisi
      if (!this.newAccount.password || !this.newAccount.password.trim()) {
        alert("Veuillez saisir ou générer un mot de passe!");
        return;
      }

      // Clean password (remove extra spaces)
      const cleanPassword = String(this.newAccount.password).trim();

      // Validation côté client avant envoi
      if (cleanPassword.length < 8) {
        alert("Le mot de passe doit contenir au moins 8 caractères!");
        return;
      }

      // Create user account in authService
      const newUser = {
        email: this.newAccount.email.trim().toLowerCase(),
        firstName: this.newAccount.firstName.trim(),
        lastName: this.newAccount.lastName.trim(),
        password: cleanPassword,
        passwordConfirmation: cleanPassword, // Le backend requiert password_confirmation
        role: "user",
        photo: "https://via.placeholder.com/40",
      };

      console.log("Creating user with data:", {
        email: newUser.email,
        firstName: newUser.firstName,
        lastName: newUser.lastName,
        passwordLength: newUser.password.length,
        passwordConfirmationLength: newUser.passwordConfirmation.length,
        role: newUser.role,
        photo: newUser.photo,
      });

      try {
        // Étape 1: Créer le compte utilisateur
        // Ne pas persister le token pour garder le token de l'admin
        const registerResult = await authService.register(newUser, false);
        console.log("User registration result:", registerResult);

        if (!registerResult.success || !registerResult.user) {
          throw new Error("Échec de la création du compte utilisateur");
        }

        const userId = registerResult.user.id;
        console.log("User created with ID:", userId);

        // Étape 2: Approuver la demande et associer le user_id avec le mot de passe
        try {
          await clientRequestService.approveRequest(
            this.currentRequestId,
            userId,
            cleanPassword
          );
          console.log("Request approved successfully");
        } catch (approveError) {
          console.error("Erreur lors de l'approbation:", approveError);
          // Si l'approbation échoue, on ne doit pas envoyer d'emails
          throw new Error(
            "Compte créé mais erreur lors de l'approbation: " +
              (approveError.response?.data?.message ||
                approveError.message ||
                "Erreur inconnue")
          );
        }

        // Étape 3: Envoyer les emails seulement si tout s'est bien passé
        try {
          // Send approval notification email
          emailService.sendApprovalEmail(
            this.newAccount.email,
            this.newAccount.firstName
          );

          // Send account credentials email
          emailService.sendAccountCreationEmail(
            this.newAccount.email,
            cleanPassword,
            this.newAccount.firstName
          );
          console.log("Emails sent successfully");

          // Rafraîchir la liste des emails envoyés
          this.refreshEmails();
        } catch (emailError) {
          console.error("Erreur lors de l'envoi des emails:", emailError);
          // Les emails sont simulés, donc on continue même en cas d'erreur
        }

        alert(
          `✅ Compte créé avec succès pour ${this.newAccount.firstName} ${this.newAccount.lastName}!\n📧 Les identifiants ont été envoyés par email.`
        );

        this.closeCreateAccountModal();
        await this.loadData();
      } catch (error) {
        console.error("Erreur lors de la création du compte:", error);
        console.error("Détails de l'erreur:", {
          message: error.message,
          response: error.response?.data,
          status: error.response?.status,
        });

        // Extraire le message d'erreur avec tous les détails
        let errorMessage = "Erreur lors de la création du compte";

        if (error.response?.data) {
          const errorData = error.response.data;

          // Si c'est un message direct
          if (errorData.message) {
            errorMessage = errorData.message;
          }

          // Si c'est une erreur de validation avec errors
          if (errorData.errors) {
            const errorDetails = [];
            for (const [key, value] of Object.entries(errorData.errors)) {
              const errorMsg = Array.isArray(value) ? value.join(", ") : value;
              errorDetails.push(`• ${key}: ${errorMsg}`);
            }
            if (errorDetails.length > 0) {
              errorMessage =
                "Erreurs de validation:\n" + errorDetails.join("\n");
            }
          }
        } else if (error.message) {
          errorMessage = error.message;
        }

        alert(`❌ ${errorMessage}`);
      }
    },

    copyToClipboard(text) {
      // Ensure text is trimmed and normalized
      const cleanText = String(text)
        .trim()
        .replace(/\s+/g, "")
        .replace(/\r\n/g, "")
        .replace(/\n/g, "");

      console.log("Copying text:", cleanText, "Length:", cleanText.length);

      // Try using Clipboard API first
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard
          .writeText(cleanText)
          .then(() => {
            console.log("Password copied via Clipboard API:", cleanText);
            alert("✅ Mot de passe copié!");
          })
          .catch(() => {
            // Fallback if Clipboard API fails
            this.copyToClipboardFallback(cleanText);
          });
      } else {
        // Fallback for older browsers or restricted environments
        this.copyToClipboardFallback(cleanText);
      }
    },

    copyToClipboardFallback(text) {
      const textarea = document.createElement("textarea");
      textarea.value = text;
      textarea.style.position = "fixed";
      textarea.style.left = "-9999px";
      textarea.style.top = "-9999px";
      document.body.appendChild(textarea);

      try {
        textarea.select();
        document.execCommand("copy");
        console.log("Password copied via fallback:", text);
        alert("✅ Mot de passe copié!");
      } catch (err) {
        console.error("Fallback copy failed:", err);
        alert(
          "❌ Erreur lors de la copie. Veuillez copier manuellement: " + text
        );
      } finally {
        document.body.removeChild(textarea);
      }
    },

    showRejectModal(id) {
      this.currentRequestId = id;
      this.rejectionReason = "";
      this.showRejectForm = true;
    },

    async confirmReject() {
      try {
        await clientRequestService.rejectRequest(this.currentRequestId);
        this.showRejectForm = false;
        await this.loadData();
        alert("Demande rejetée avec succès!");
      } catch (error) {
        const message =
          error?.response?.data?.message || "Erreur lors du rejet";
        alert(message);
      }
    },

    async deleteRequest(id) {
      if (confirm("Êtes-vous sûr de vouloir supprimer cette demande?")) {
        try {
          await clientRequestService.deleteRequest(id);
          await this.loadData();
          alert("Demande supprimée!");
        } catch (error) {
          alert("Erreur lors de la suppression");
        }
      }
    },

    formatDate(dateString) {
      const date = new Date(dateString);
      return date.toLocaleDateString("fr-FR", {
        year: "numeric",
        month: "long",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      });
    },

    refreshEmails() {
      this.allEmails = emailService.getAllSentEmails();
    },

    extractPasswordFromEmail(email) {
      // Extract password from email content HTML
      const match = email.content.match(
        /Mot de passe temporaire:<\/strong> <code[^>]*>([^<]+)<\/code>/
      );
      return match ? match[1] : "N/A";
    },

    togglePasswordVisibility(emailId) {
      this.visiblePasswords[emailId] = !this.visiblePasswords[emailId];
    },

    copyPasswordFromEmail(email) {
      const password = this.extractPasswordFromEmail(email);
      navigator.clipboard.writeText(password);
      alert("✅ Mot de passe copié!");
    },
  },
};
</script>

<style scoped>
.client-management {
  padding: 2rem;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.stat-card {
  background: white;
  padding: 1.5rem;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  display: flex;
  justify-content: space-between;
  align-items: center;
  transition: all 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.stat-card.pending {
  border-left: 4px solid #ffa500;
}

.stat-card.approved {
  border-left: 4px solid #01ff19;
}

.stat-card.rejected {
  border-left: 4px solid #ff6b6b;
}

.stat-card.total {
  border-left: 4px solid #0066ff;
}

.stat-content {
  flex: 1;
}

.stat-label {
  display: block;
  font-size: 12px;
  color: #999;
  font-weight: 600;
  text-transform: uppercase;
  margin-bottom: 0.5rem;
}

.stat-value {
  font-size: 2rem;
  font-weight: 700;
  color: #333;
  margin: 0;
}

.stat-icon {
  font-size: 2.5rem;
  opacity: 0.2;
}

/* Tabs */
.tabs {
  display: flex;
  gap: 1rem;
  margin-bottom: 2rem;
  border-bottom: 2px solid #eee;
}

.tab {
  padding: 0.75rem 1.5rem;
  background: none;
  border: none;
  border-bottom: 3px solid transparent;
  cursor: pointer;
  font-size: 14px;
  font-weight: 500;
  color: #999;
  transition: all 0.3s ease;
}

.tab.active {
  color: #0066ff;
  border-bottom-color: #0066ff;
}

.tab:hover {
  color: #333;
}

/* Card */
.card {
  background: white;
  padding: 2rem;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid #eee;
}

.card-header h3 {
  margin: 0;
  font-size: 18px;
  color: #333;
}

.badge {
  background: #ffa500;
  color: white;
  padding: 0.4rem 0.8rem;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.badge.green {
  background: #01ff19;
  color: black;
}

.badge.red {
  background: #ff6b6b;
  color: white;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 3rem 2rem;
  color: #999;
}

.empty-state p {
  font-size: 16px;
  margin: 0;
}

/* Requests List */
.requests-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.request-card {
  padding: 1.5rem;
  border: 1px solid #eee;
  border-radius: 6px;
  transition: all 0.3s ease;
}

.request-card:hover {
  border-color: #0066ff;
  box-shadow: 0 2px 8px rgba(0, 102, 255, 0.1);
}

.request-card.approved {
  background: rgba(1, 255, 25, 0.02);
  border-color: #01ff19;
}

.request-card.rejected {
  background: rgba(255, 107, 107, 0.02);
  border-color: #ff6b6b;
}

.request-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 1rem;
}

.request-info {
  flex: 1;
}

.request-name {
  font-size: 16px;
  font-weight: 600;
  color: #333;
  margin: 0 0 0.5rem 0;
}

.request-email {
  font-size: 14px;
  color: #0066ff;
  margin: 0;
}

.request-date {
  font-size: 12px;
  color: #999;
  margin: 0;
}

.request-dates {
  text-align: right;
}

.rejection-reason {
  padding: 1rem;
  background: #fff3cd;
  border-left: 3px solid #ffc107;
  border-radius: 4px;
  font-size: 13px;
  color: #856404;
  margin: 1rem 0;
}

/* Actions */
.request-actions {
  display: flex;
  gap: 0.75rem;
  justify-content: flex-end;
}

.btn {
  padding: 0.5rem 1rem;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-approve {
  background: #01ff19;
  color: black;
}

.btn-approve:hover {
  background: #00dd15;
  transform: translateY(-2px);
}

.btn-reject {
  background: #f0f0f0;
  color: #666;
}

.btn-reject:hover {
  background: #ff6b6b;
  color: white;
}

.btn-danger {
  background: #ff6b6b;
  color: white;
}

.btn-danger:hover {
  background: #cc5555;
  transform: translateY(-2px);
}

.btn-light {
  background: #f0f0f0;
  color: #333;
}

.btn-light:hover {
  background: #e0e0e0;
}

/* Modal */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  background: white;
  border-radius: 8px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
  max-width: 500px;
  width: 90%;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid #eee;
}

.modal-header h2 {
  margin: 0;
  font-size: 18px;
  color: #333;
}

.modal-close {
  background: none;
  border: none;
  font-size: 28px;
  color: #999;
  cursor: pointer;
  padding: 0;
  width: 30px;
  height: 30px;
}

.modal-close:hover {
  color: #333;
}

.modal-body {
  padding: 1.5rem;
}

.form-textarea {
  width: 100%;
  min-height: 120px;
  padding: 0.75rem;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-family: inherit;
  font-size: 14px;
  resize: vertical;
}

.form-textarea:focus {
  outline: none;
  border-color: #0066ff;
  box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
}

.form-group {
  margin-bottom: 1.5rem;
}

.form-group label {
  display: block;
  font-size: 14px;
  font-weight: 600;
  color: #333;
  margin-bottom: 0.5rem;
}

.form-input {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-family: inherit;
  font-size: 14px;
}

.form-input:focus {
  outline: none;
  border-color: #0066ff;
  box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
}

.form-input:disabled {
  background: #f5f5f5;
  color: #999;
}

.btn-copy {
  padding: 0.75rem 1rem;
  background: #0066ff;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-weight: 600;
  white-space: nowrap;
  transition: all 0.3s ease;
}

.btn-copy:hover:not(:disabled) {
  background: #0052cc;
  transform: translateY(-2px);
}

.btn-copy:disabled {
  background: #ccc;
  cursor: not-allowed;
  opacity: 0.6;
}

.btn-generate {
  padding: 0.75rem 1rem;
  background: #01ff19;
  color: black;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-weight: 600;
  white-space: nowrap;
  transition: all 0.3s ease;
}

.btn-generate:hover {
  background: #00dd15;
  transform: translateY(-2px);
}

.form-textarea:focus {
  outline: none;
  border-color: #0066ff;
  box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
}

.modal-footer {
  padding: 1.5rem;
  border-top: 1px solid #eee;
  display: flex;
  gap: 1rem;
  justify-content: flex-end;
}

@media (max-width: 768px) {
  .client-management {
    padding: 1rem;
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }

  .card {
    padding: 1rem;
  }

  /* Emails List */
  .emails-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
  }

  .email-card {
    padding: 1.5rem;
    border: 1px solid #eee;
    border-radius: 8px;
    transition: all 0.3s ease;
  }

  .email-card.account_creation {
    background: rgba(0, 102, 255, 0.02);
    border-color: #0066ff;
  }

  .email-card.approval_notification {
    background: rgba(1, 255, 25, 0.02);
    border-color: #01ff19;
  }

  .email-card.rejection_notification {
    background: rgba(255, 107, 107, 0.02);
    border-color: #ff6b6b;
  }

  .email-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
  }

  .email-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #eee;
  }

  .email-info {
    flex: 1;
  }

  .email-to {
    font-size: 14px;
    color: #0066ff;
    font-weight: 600;
    margin: 0 0 0.5rem 0;
  }

  .email-subject {
    font-size: 15px;
    color: #333;
    font-weight: 600;
    margin: 0;
  }

  .email-date {
    font-size: 12px;
    color: #999;
    margin: 0;
    white-space: nowrap;
    margin-left: 1rem;
  }

  .email-body {
    margin-bottom: 1rem;
  }

  .credentials-display {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
  }

  .credential-item {
    background: white;
    padding: 1rem;
    border-radius: 6px;
    border: 1px solid #eee;
  }

  .credential-item label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #666;
    text-transform: uppercase;
    margin-bottom: 0.75rem;
  }

  .credential-value {
    padding: 0.75rem;
    background: #f5f5f5;
    border-radius: 4px;
    font-family: monospace;
    font-size: 14px;
    color: #333;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.3s ease;
  }

  .credential-value:hover {
    background: #e8e8e8;
    border-color: #0066ff;
  }

  .copy-hint {
    font-size: 12px;
    opacity: 0.5;
  }

  .password-display {
    display: flex;
    gap: 0.75rem;
    align-items: flex-start;
  }

  .password-input {
    flex: 1;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-family: monospace;
    font-size: 14px;
    background: #f5f5f5;
  }

  .btn-show-password,
  .btn-copy-password {
    padding: 0.75rem 1rem;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 600;
    font-size: 13px;
    transition: all 0.3s ease;
    white-space: nowrap;
  }

  .btn-show-password {
    background: #f0f0f0;
    color: #333;
  }

  .btn-show-password:hover {
    background: #ddd;
  }

  .btn-copy-password {
    background: #0066ff;
    color: white;
  }

  .btn-copy-password:hover {
    background: #0052cc;
    transform: translateY(-2px);
  }

  .visible-password {
    margin-top: 0.75rem;
    padding: 0.75rem;
    background: #fff3cd;
    border-left: 4px solid #ffc107;
    border-radius: 4px;
    font-family: monospace;
    font-size: 14px;
    color: #856404;
    font-weight: 600;
  }

  .email-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 1rem;
    border-top: 1px solid #eee;
  }

  .email-type-badge {
    display: inline-block;
    padding: 0.4rem 0.8rem;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
  }

  .email-type-badge.account_creation {
    background: rgba(0, 102, 255, 0.2);
    color: #0066ff;
  }

  .email-type-badge.approval_notification {
    background: rgba(1, 255, 25, 0.2);
    color: #01ff19;
  }

  .email-type-badge.rejection_notification {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
  }

  .btn-text {
    background: none;
    border: none;
    color: #0066ff;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s ease;
  }

  .btn-text:hover {
    color: #0052cc;
    text-decoration: underline;
  }

  .request-header {
    flex-direction: column;
  }

  .request-dates {
    text-align: left;
    margin-top: 0.5rem;
  }

  .request-actions {
    flex-direction: column;
  }

  .btn {
    width: 100%;
  }

  .tabs {
    flex-wrap: wrap;
  }
}
</style>
