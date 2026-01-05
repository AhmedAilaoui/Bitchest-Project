<template>
  <div class="user-management">
    <!-- Header -->
    <div class="header-top">
      <button class="btn-back" @click="goBack">← Back</button>
      <button class="btn-refresh" @click="refreshData">🔄 Refresh</button>
      <button class="btn-add-user" @click="openCreateUserModal">➕ Créer un utilisateur</button>
    </div>

    <!-- Main Container -->
    <div class="main-container">
      <!-- Users List -->
      <div class="users-list">
        <div class="search-section">
          <input
            v-model="searchQuery"
            type="text"
            class="search-input"
            placeholder="Search by name or email..."
          />
        </div>

        <div class="users-container">
          <div
            v-for="user in filteredUsers"
            :key="user.id"
            class="user-card"
            @click="selectUser(user)"
            :class="{ active: selectedUser?.id === user.id }"
          >
            <div class="user-avatar">
              {{ (user.first_name || "U").charAt(0).toUpperCase() }}
            </div>
            <div class="user-info">
              <h3>{{ user.first_name }} {{ user.last_name }}</h3>
              <p class="email">{{ user.email }}</p>
              <p class="status">
                <span
                  class="status-badge"
                  :class="(user.role || 'user').toLowerCase()"
                >
                  {{ user.role === "admin" ? "Admin" : "Utilisateur" }}
                </span>
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- User Details Panel -->
      <div v-if="selectedUser" class="details-panel">
        <div class="details-header">
          <div class="detail-avatar">
            {{ (selectedUser.first_name || "U").charAt(0).toUpperCase() }}
          </div>
          <div class="detail-info">
            <h2>{{ selectedUser.first_name }} {{ selectedUser.last_name }}</h2>
            <p>{{ selectedUser.email }}</p>
          </div>
          <button class="btn-close" @click="selectedUser = null">×</button>
        </div>

        <div class="stats-row">
          <div class="stat-box">
            <span class="stat-icon">📊</span>
            <div>
              <p class="stat-label">Total Transactions</p>
              <p class="stat-value">
                {{ getUserTransactionCount(selectedUser.id) }}
              </p>
            </div>
          </div>
          <div class="stat-box">
            <span class="stat-icon">💵</span>
            <div>
              <p class="stat-label">Total Buy</p>
              <p class="stat-value">{{ getUserBuyVolume(selectedUser.id) }}</p>
            </div>
          </div>
          <div class="stat-box">
            <span class="stat-icon">📈</span>
            <div>
              <p class="stat-label">Total Sell</p>
              <p class="stat-value">{{ getUserSellVolume(selectedUser.id) }}</p>
            </div>
          </div>
          <div class="stat-box">
            <span class="stat-icon">❌</span>
            <div>
              <p class="stat-label">Cancelled</p>
              <p class="stat-value">0</p>
            </div>
          </div>
        </div>

        <!-- Client Information -->
        <div class="details-section">
          <h3>Client Information</h3>
          <div class="info-grid">
            <div class="info-item">
              <label>Nom complet</label>
              <p>{{ selectedUser.first_name }} {{ selectedUser.last_name }}</p>
            </div>
            <div class="info-item">
              <label>Email</label>
              <p>{{ selectedUser.email }}</p>
            </div>
            <div class="info-item">
              <label>Rôle</label>
              <p>
                <span
                  class="status-badge"
                  :class="(selectedUser.role || 'user').toLowerCase()"
                >
                  {{ selectedUser.role === "admin" ? "Admin" : "Utilisateur" }}
                </span>
              </p>
            </div>
            <div class="info-item">
              <label>Date d'inscription</label>
              <p>{{ formatDate(selectedUser.created_at) }}</p>
            </div>
            <div v-if="selectedUser.wallet" class="info-item">
              <label>Solde portefeuille</label>
              <p>
                {{ selectedUser.wallet.balance }}
                {{ selectedUser.wallet.currency }}
              </p>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
          <button class="btn btn-primary" @click="openEditModal">
            ✏️ Edit
          </button>
          <button class="btn btn-danger" @click="deleteUserConfirm">
            🗑️ Delete
          </button>
        </div>

        <!-- Recent Transactions -->
        <div class="details-section">
          <div class="section-header">
            <h3>Recent Transactions</h3>
            <button
              class="btn-text"
              @click="showAllTransactions = !showAllTransactions"
            >
              {{ showAllTransactions ? "Show Less" : "Show All" }} →
            </button>
          </div>
          <div
            v-if="displayedUserTransactions.length > 0"
            class="transactions-list"
          >
            <div
              v-for="tx in displayedUserTransactions"
              :key="tx.id"
              class="transaction-item"
            >
              <div class="tx-icon" :class="tx.type.toLowerCase()">
                {{ tx.icon }}
              </div>
              <div class="tx-info">
                <p class="tx-type">{{ tx.type }}</p>
                <p class="tx-details">{{ tx.cryptoName }}</p>
              </div>
              <div class="tx-amount">
                <p class="amount">{{ tx.quantity }}</p>
                <p class="price">{{ tx.amount }}</p>
              </div>
              <p class="tx-date">{{ formatDate(tx.date) }}</p>
            </div>
          </div>
          <div v-else class="no-transactions">
            <p>Aucune transaction disponible pour cet utilisateur.</p>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div v-else class="empty-state">
        <p>Select a user to view details</p>
      </div>
    </div>

    <!-- Create User Modal -->
    <div v-if="showCreateUserModal" class="modal-overlay" @click="closeCreateUserModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h2>Créer un nouvel utilisateur</h2>
          <button class="modal-close" @click="closeCreateUserModal">×</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Prénom <span class="required">*</span></label>
            <input
              v-model="newUserForm.firstName"
              type="text"
              class="form-input"
              placeholder="Prénom"
              required
            />
          </div>
          <div class="form-group">
            <label>Nom <span class="required">*</span></label>
            <input
              v-model="newUserForm.lastName"
              type="text"
              class="form-input"
              placeholder="Nom"
              required
            />
          </div>
          <div class="form-group">
            <label>Email <span class="required">*</span></label>
            <input
              v-model="newUserForm.email"
              type="email"
              class="form-input"
              placeholder="email@example.com"
              required
            />
          </div>
          <div class="form-group">
            <label>Mot de passe <span class="required">*</span></label>
            <input
              v-model="newUserForm.password"
              type="password"
              class="form-input"
              placeholder="Minimum 8 caractères"
              required
            />
            <small class="form-hint">Le mot de passe sera envoyé par email à l'utilisateur</small>
          </div>
          <div class="form-group">
            <label>Confirmation du mot de passe <span class="required">*</span></label>
            <input
              v-model="newUserForm.passwordConfirmation"
              type="password"
              class="form-input"
              placeholder="Répétez le mot de passe"
              required
            />
          </div>
          <div class="form-group">
            <label>Rôle <span class="required">*</span></label>
            <select v-model="newUserForm.role" class="form-input">
              <option value="user">Utilisateur</option>
              <option value="admin">Administrateur</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeCreateUserModal">
            Annuler
          </button>
          <button class="btn btn-primary" @click="createUser" :disabled="isCreatingUser">
            {{ isCreatingUser ? 'Création...' : '✅ Créer & Envoyer Email' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Edit Modal -->
    <div v-if="showEditModal" class="modal-overlay" @click="closeEditModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h2>Edit User</h2>
          <button class="modal-close" @click="closeEditModal">×</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Prénom</label>
            <input
              v-model="editForm.firstName"
              type="text"
              class="form-input"
              required
            />
          </div>
          <div class="form-group">
            <label>Nom</label>
            <input
              v-model="editForm.lastName"
              type="text"
              class="form-input"
              required
            />
          </div>
          <div class="form-group">
            <label>Email</label>
            <input
              v-model="editForm.email"
              type="email"
              class="form-input"
              required
            />
          </div>
          <div class="form-group">
            <label>Rôle</label>
            <select v-model="editForm.role" class="form-input">
              <option value="user">Utilisateur</option>
              <option value="admin">Administrateur</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeEditModal">
            Cancel
          </button>
          <button class="btn btn-primary" @click="saveUserChanges">
            Save Changes
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import dataService from "@/services/dataService";

export default {
  name: "UserManagement",
  data() {
    return {
      users: [],
      searchQuery: "",
      selectedUser: null,
      showAllTransactions: false,
      userTransactions: [],
      userStats: null,
      showEditModal: false,
      showCreateUserModal: false,
      isCreatingUser: false,
      loading: false,
      error: null,
      editForm: {
        firstName: "",
        lastName: "",
        email: "",
        role: "user",
      },
      newUserForm: {
        firstName: "",
        lastName: "",
        email: "",
        password: "",
        passwordConfirmation: "",
        role: "user",
      },
    };
  },
  computed: {
    filteredUsers() {
      if (!this.users || this.users.length === 0) return [];
      return this.users.filter((user) => {
        const fullName = `${user.first_name || ""} ${
          user.last_name || ""
        }`.toLowerCase();
        return (
          fullName.includes(this.searchQuery.toLowerCase()) ||
          (user.email || "")
            .toLowerCase()
            .includes(this.searchQuery.toLowerCase())
        );
      });
    },
    displayedUserTransactions() {
      if (!this.selectedUser) return [];
      const userTx = this.userTransactions.filter(
        (tx) => tx.userId === this.selectedUser.id
      );
      return this.showAllTransactions ? userTx : userTx.slice(0, 4);
    },
  },
  async mounted() {
    await this.loadUsers();
  },
  watch: {
    selectedUser() {
      if (this.selectedUser) {
        this.loadUserTransactions();
      }
    },
  },
  methods: {
    async loadUsers() {
      this.loading = true;
      this.error = null;
      try {
        this.users = await dataService.getAllUsers();
      } catch (error) {
        this.error = "Erreur lors du chargement des utilisateurs";
        console.error(error);
      } finally {
        this.loading = false;
      }
    },
    async selectUser(user) {
      // Rafraîchir les données de l'utilisateur depuis l'API pour garantir la compatibilité backend (wallet, rôle, dates)
      try {
        const freshUser = await dataService.getUserById(user.id);
        this.selectedUser = freshUser || user;
      } catch (error) {
        console.error(
          "Erreur lors du chargement du détail utilisateur:",
          error
        );
        this.selectedUser = user;
      }
    },
    goBack() {
      this.selectedUser = null;
    },
    async refreshData() {
      await this.loadUsers();
      if (this.selectedUser) {
        await this.loadUserTransactions();
      }
    },
    async loadUserTransactions() {
      if (!this.selectedUser) return;

      try {
        const data = await dataService.getAdminUserTransactions(
          this.selectedUser.id
        );
        this.userTransactions = data.transactions || [];
        this.userStats = data.stats || null;
      } catch (error) {
        console.error("Erreur lors du chargement des transactions:", error);
        this.userTransactions = [];
        this.userStats = null;
      }
    },
    getUserTransactionCount(userId) {
      if (this.userStats) {
        return this.userStats.total_transactions || 0;
      }
      return this.userTransactions.filter((tx) => tx.userId === userId).length;
    },
    getUserBuyVolume(userId) {
      if (this.userStats) {
        return `${this.userStats.total_buy.toFixed(2)} €`;
      }
      const buy = this.userTransactions.filter(
        (tx) => tx.userId === userId && tx.type === "Buy"
      ).length;
      return buy > 0 ? `${(buy * 100.51).toFixed(2)} €` : "0 €";
    },
    getUserSellVolume(userId) {
      if (this.userStats) {
        return `${this.userStats.total_sell.toFixed(2)} €`;
      }
      const sell = this.userTransactions.filter(
        (tx) => tx.userId === userId && tx.type === "Sell"
      ).length;
      return sell > 0 ? `${(sell * 43.75).toFixed(2)} €` : "0 €";
    },
    editUser() {
      alert("Edit functionality coming soon");
    },
    openEditModal() {
      if (!this.selectedUser) return;
      this.editForm = {
        firstName: this.selectedUser.first_name || "",
        lastName: this.selectedUser.last_name || "",
        email: this.selectedUser.email || "",
        role: this.selectedUser.role || "user",
      };
      this.showEditModal = true;
    },
    closeEditModal() {
      this.showEditModal = false;
      this.editForm = {
        firstName: "",
        lastName: "",
        email: "",
        role: "user",
      };
    },
    async saveUserChanges() {
      if (!this.selectedUser) return;

      try {
        const updatedUser = await dataService.updateUser(this.selectedUser.id, {
          firstName: this.editForm.firstName,
          lastName: this.editForm.lastName,
          email: this.editForm.email,
          role: this.editForm.role,
        });

        // Mettre à jour la liste des utilisateurs
        const index = this.users.findIndex(
          (u) => u.id === this.selectedUser.id
        );
        if (index !== -1) {
          // Mettre à jour avec les bonnes clés (first_name, last_name)
          this.users[index] = {
            ...this.users[index],
            first_name: updatedUser.first_name || updatedUser.firstName || this.editForm.firstName,
            last_name: updatedUser.last_name || updatedUser.lastName || this.editForm.lastName,
            email: updatedUser.email || this.editForm.email,
            role: updatedUser.role || this.editForm.role,
          };
        }
        
        // Mettre à jour l'utilisateur sélectionné
        this.selectedUser = {
          ...this.selectedUser,
          first_name: updatedUser.first_name || updatedUser.firstName || this.editForm.firstName,
          last_name: updatedUser.last_name || updatedUser.lastName || this.editForm.lastName,
          email: updatedUser.email || this.editForm.email,
          role: updatedUser.role || this.editForm.role,
        };
        
        this.closeEditModal();
        alert("✅ Utilisateur mis à jour avec succès!");
      } catch (error) {
        console.error("Erreur lors de la mise à jour:", error);
        const message =
          error?.response?.data?.message ||
          error?.response?.data?.errors
            ? Object.values(error.response.data.errors)[0][0]
            : null ||
          error?.message ||
          "Erreur lors de la mise à jour";
        alert(message);
      }
    },
    async deleteUserConfirm() {
      if (!this.selectedUser) return;

      if (
        confirm(
          `Êtes-vous sûr de vouloir supprimer ${this.selectedUser.first_name} ${this.selectedUser.last_name} ?`
        )
      ) {
        try {
          await dataService.deleteUser(this.selectedUser.id);
          this.users = this.users.filter((u) => u.id !== this.selectedUser.id);
          this.selectedUser = null;
          alert("Utilisateur supprimé avec succès!");
        } catch (error) {
          const message =
            error?.response?.data?.message || "Erreur lors de la suppression";
          alert(message);
        }
      }
    },
    formatDate(date) {
      if (!date) return "N/A";
      const d = new Date(date);
      return new Intl.DateTimeFormat("fr-FR", {
        year: "numeric",
        month: "long",
        day: "numeric",
      }).format(d);
    },
    openCreateUserModal() {
      this.newUserForm = {
        firstName: "",
        lastName: "",
        email: "",
        password: "",
        passwordConfirmation: "",
        role: "user",
      };
      this.showCreateUserModal = true;
    },
    closeCreateUserModal() {
      this.showCreateUserModal = false;
      this.newUserForm = {
        firstName: "",
        lastName: "",
        email: "",
        password: "",
        passwordConfirmation: "",
        role: "user",
      };
      this.isCreatingUser = false;
    },
    async createUser() {
      // Validation
      if (!this.newUserForm.firstName || !this.newUserForm.lastName) {
        alert("Veuillez remplir le prénom et le nom!");
        return;
      }

      if (!this.newUserForm.email || !this.newUserForm.email.includes("@")) {
        alert("Veuillez entrer un email valide!");
        return;
      }

      // Clean password (remove extra spaces)
      const cleanPassword = String(this.newUserForm.password).trim();

      // Validation du mot de passe
      if (cleanPassword.length < 8) {
        alert("Le mot de passe doit contenir au moins 8 caractères!");
        return;
      }

      if (cleanPassword !== this.newUserForm.passwordConfirmation.trim()) {
        alert("Les mots de passe ne correspondent pas!");
        return;
      }

      this.isCreatingUser = true;

      try {
        // Créer l'utilisateur via dataService (le backend enverra automatiquement l'email)
        const newUser = {
          firstName: this.newUserForm.firstName.trim(),
          lastName: this.newUserForm.lastName.trim(),
          email: this.newUserForm.email.trim().toLowerCase(),
          password: cleanPassword,
          passwordConfirmation: cleanPassword,
          role: this.newUserForm.role,
        };

        console.log("Creating user with data:", {
          email: newUser.email,
          firstName: newUser.firstName,
          lastName: newUser.lastName,
          passwordLength: newUser.password.length,
          role: newUser.role,
        });

        const createdUser = await dataService.addUser(newUser);
        console.log("User created successfully:", createdUser);

        alert(
          `✅ Utilisateur créé avec succès pour ${newUser.firstName} ${newUser.lastName}!\n📧 Les identifiants ont été envoyés par email.`
        );

        // Rafraîchir la liste des utilisateurs
        await this.loadUsers();
        
        // Sélectionner le nouvel utilisateur créé
        if (createdUser && createdUser.id) {
          await this.selectUser(createdUser);
        }

        this.closeCreateUserModal();
      } catch (error) {
        console.error("Erreur lors de la création de l'utilisateur:", error);
        const message =
          error?.response?.data?.message ||
          error?.response?.data?.errors
            ? Object.values(error.response.data.errors)[0][0]
            : null ||
          error?.message ||
          "Erreur lors de la création de l'utilisateur";
        alert(message);
      } finally {
        this.isCreatingUser = false;
      }
    },
  },
};
</script>

<style scoped>
* {
  box-sizing: border-box;
}

.user-management {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background: #f8f9fa;
}

.header-top {
  display: flex;
  gap: 10px;
  padding: 20px;
  background: white;
  border-bottom: 1px solid #e0e0e0;
}

.btn-back,
.btn-refresh,
.btn-add-user {
  padding: 8px 16px;
  border: 1px solid #e0e0e0;
  background: white;
  border-radius: 6px;
  cursor: pointer;
  font-size: 14px;
  transition: all 0.3s ease;
}

.btn-back:hover,
.btn-refresh:hover {
  background: #f0f0f0;
}

.btn-add-user {
  background: #0066ff;
  color: white;
  border-color: #0066ff;
  margin-left: auto;
}

.btn-add-user:hover {
  background: #0052cc;
  border-color: #0052cc;
}

.btn-add-user:disabled {
  background: #ccc;
  border-color: #ccc;
  cursor: not-allowed;
}

.main-container {
  display: flex;
  flex: 1;
  overflow: hidden;
  gap: 20px;
  padding: 20px;
}

.users-list {
  width: 300px;
  background: white;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.search-section {
  padding: 15px;
  border-bottom: 1px solid #e0e0e0;
}

.search-input {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #e0e0e0;
  border-radius: 6px;
  font-size: 13px;
  font-family: inherit;
  transition: all 0.3s ease;
}

.search-input:focus {
  outline: none;
  border-color: #0066ff;
  box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
}

.users-container {
  flex: 1;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
}

.user-card {
  padding: 15px;
  border-bottom: 1px solid #f0f0f0;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  gap: 12px;
  align-items: flex-start;
}

.user-card:hover {
  background: #f8f9fa;
}

.user-card.active {
  background: #e3f2fd;
  border-left: 4px solid #0066ff;
}

.user-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: linear-gradient(135deg, #0066ff, #00ccff);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  flex-shrink: 0;
  font-size: 18px;
}

.user-info {
  flex: 1;
  min-width: 0;
}

.user-info h3 {
  margin: 0 0 4px 0;
  font-size: 14px;
  color: #333;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-info .email {
  margin: 0;
  font-size: 12px;
  color: #999;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-info .status {
  margin: 4px 0 0 0;
}

.status-badge {
  display: inline-block;
  padding: 3px 8px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: 600;
  text-transform: uppercase;
}

.status-badge.actif {
  background: rgba(1, 255, 25, 0.2);
  color: #01ff19;
}

.status-badge.inactif {
  background: rgba(200, 200, 200, 0.2);
  color: #999;
}

.status-badge.suspendu {
  background: rgba(255, 89, 100, 0.2);
  color: #ff5964;
}

.details-panel {
  flex: 1;
  background: white;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  display: flex;
  flex-direction: column;
  overflow-y: auto;
  padding: 20px;
}

.empty-state {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #999;
  background: white;
  border-radius: 8px;
}

.details-header {
  display: flex;
  align-items: center;
  gap: 15px;
  margin-bottom: 20px;
  padding-bottom: 20px;
  border-bottom: 1px solid #e0e0e0;
}

.detail-avatar {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  background: linear-gradient(135deg, #0066ff, #00ccff);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  font-size: 24px;
}

.detail-info {
  flex: 1;
}

.detail-info h2 {
  margin: 0 0 4px 0;
  font-size: 20px;
  color: #333;
}

.detail-info p {
  margin: 0;
  color: #999;
  font-size: 14px;
}

.btn-close {
  background: none;
  border: none;
  font-size: 28px;
  cursor: pointer;
  color: #999;
  padding: 0;
  width: 30px;
  height: 30px;
}

.btn-close:hover {
  color: #333;
}

.stats-row {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
  margin-bottom: 20px;
}

.stat-box {
  background: #f8f9fa;
  padding: 15px;
  border-radius: 8px;
  display: flex;
  gap: 12px;
  align-items: flex-start;
}

.stat-icon {
  font-size: 24px;
}

.stat-label {
  margin: 0;
  font-size: 11px;
  color: #999;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-value {
  margin: 4px 0 0 0;
  font-size: 18px;
  font-weight: bold;
  color: #333;
}

.details-section {
  margin-bottom: 20px;
  padding-bottom: 20px;
  border-bottom: 1px solid #e0e0e0;
}

.details-section h3 {
  margin: 0 0 15px 0;
  font-size: 14px;
  color: #333;
  font-weight: 600;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
}

.section-header h3 {
  margin: 0;
}

.btn-text {
  background: none;
  border: none;
  color: #0066ff;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
}

.btn-text:hover {
  color: #0052cc;
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 15px;
}

.info-item {
  background: #f8f9fa;
  padding: 12px;
  border-radius: 6px;
}

.info-item label {
  display: block;
  font-size: 11px;
  color: #999;
  text-transform: uppercase;
  margin-bottom: 4px;
  font-weight: 600;
}

.info-item p {
  margin: 0;
  font-size: 13px;
  color: #333;
}

.action-buttons {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
}

.btn {
  flex: 1;
  padding: 10px 16px;
  border: none;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  text-transform: uppercase;
}

.btn-primary {
  background: #0066ff;
  color: white;
}

.btn-primary:hover {
  background: #0052cc;
}

.btn-danger {
  background: #ff5964;
  color: white;
}

.btn-danger:hover {
  background: #ff3d4a;
}

.transactions-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.no-transactions {
  text-align: center;
  color: #999;
  padding: 20px;
}

.transaction-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  background: #f8f9fa;
  border-radius: 6px;
  border-left: 3px solid #0066ff;
}

.tx-icon {
  font-size: 20px;
  flex-shrink: 0;
}

.tx-info {
  flex: 1;
  min-width: 0;
}

.tx-type {
  margin: 0;
  font-size: 12px;
  font-weight: 600;
  color: #333;
}

.tx-details {
  margin: 2px 0 0 0;
  font-size: 11px;
  color: #999;
}

.tx-amount {
  text-align: right;
}

.amount {
  margin: 0;
  font-size: 12px;
  font-weight: 600;
  color: #333;
}

.price {
  margin: 2px 0 0 0;
  font-size: 11px;
  color: #999;
}

.tx-date {
  margin: 0;
  font-size: 11px;
  color: #999;
  min-width: 60px;
  text-align: right;
}

.users-container::-webkit-scrollbar {
  width: 6px;
}

.users-container::-webkit-scrollbar-thumb {
  background: #ddd;
  border-radius: 3px;
}

.users-container::-webkit-scrollbar-thumb:hover {
  background: #999;
}

.details-panel::-webkit-scrollbar {
  width: 6px;
}

.details-panel::-webkit-scrollbar-thumb {
  background: #ddd;
  border-radius: 3px;
}

.details-panel::-webkit-scrollbar-thumb:hover {
  background: #999;
}

/* Responsive Design */
@media (max-width: 1024px) {
  .main-container {
    gap: 10px;
    padding: 15px;
  }

  .users-list {
    width: 280px;
    min-width: 280px;
  }

  .stats-row {
    grid-template-columns: repeat(2, 1fr);
  }

  .info-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .header-top {
    padding: 15px;
    flex-wrap: wrap;
  }

  .main-container {
    flex-direction: column;
    padding: 15px;
    gap: 15px;
  }

  .users-list {
    width: 100%;
    max-height: 300px;
    min-width: auto;
  }

  .details-panel {
    max-height: none;
    overflow-y: visible;
  }

  .stats-row {
    grid-template-columns: 1fr;
    gap: 10px;
  }

  .info-grid {
    grid-template-columns: 1fr;
  }

  .action-buttons {
    flex-direction: column;
  }

  .btn {
    width: 100%;
  }

  .modal-content {
    max-width: 95%;
    margin: 10px;
  }
}

@media (max-width: 480px) {
  .user-card {
    padding: 12px;
  }

  .user-avatar {
    width: 36px;
    height: 36px;
    font-size: 16px;
  }

  .details-header {
    flex-wrap: wrap;
  }

  .detail-avatar {
    width: 50px;
    height: 50px;
    font-size: 20px;
  }
}

/* Modal Styles */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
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
  max-height: 90vh;
  overflow-y: auto;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px;
  border-bottom: 1px solid #e0e0e0;
}

.modal-header h2 {
  margin: 0;
  font-size: 20px;
  color: #333;
}

.modal-close {
  background: none;
  border: none;
  font-size: 28px;
  cursor: pointer;
  color: #999;
  padding: 0;
  width: 30px;
  height: 30px;
}

.modal-close:hover {
  color: #333;
}

.modal-body {
  padding: 20px;
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  font-size: 12px;
  color: #666;
  text-transform: uppercase;
  margin-bottom: 8px;
  font-weight: 600;
}

.form-input {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #e0e0e0;
  border-radius: 6px;
  font-size: 14px;
  font-family: inherit;
  transition: all 0.3s ease;
}

.form-input:focus {
  outline: none;
  border-color: #0066ff;
  box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
}

.form-input:disabled {
  background-color: #f5f5f5;
  cursor: not-allowed;
  opacity: 0.7;
}

.required {
  color: #ff5964;
  font-weight: bold;
}

.form-hint {
  display: block;
  color: #666;
  font-size: 12px;
  margin-top: 5px;
  font-style: italic;
}

.modal-footer {
  display: flex;
  gap: 10px;
  padding: 20px;
  border-top: 1px solid #e0e0e0;
  justify-content: flex-end;
}

.btn-secondary {
  background: #f0f0f0;
  color: #333;
  border: 1px solid #e0e0e0;
}

.btn-secondary:hover {
  background: #e0e0e0;
}
</style>
