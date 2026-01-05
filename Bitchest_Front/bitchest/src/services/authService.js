import api from "./apiClient";

class AuthService {
  constructor() {
    this.currentUser = this.loadFromLocalStorage();
  }

  async login(email, password) {
    try {
      // Normaliser l'email
      const normalizedEmail = String(email || '').trim().toLowerCase();
      const normalizedPassword = String(password || '');
      
      // Validation basique côté client
      if (!normalizedEmail || !normalizedEmail.includes('@')) {
        throw new Error("Veuillez entrer un email valide");
      }
      if (!normalizedPassword) {
        throw new Error("Veuillez entrer un mot de passe");
      }
      
      console.log('🔐 Tentative de connexion avec:', { email: normalizedEmail, passwordLength: normalizedPassword.length });
      
      const res = await api.post("/login", {
        email: normalizedEmail,
        password: normalizedPassword,
      });
      
      // Le backend retourne { success: true, user: {...}, token: "..." }
      // ou directement { user: {...}, token: "..." }
      const responseData = res.data;
      const user = responseData.user || responseData.data?.user;
      const token = responseData.token || responseData.data?.token;
      
      if (user && token) {
        this.persist(user, token);
        return { success: true, user };
      }
      throw new Error("Réponse invalide du serveur");
    } catch (error) {
      // Extraire le message d'erreur de manière plus robuste
      let message = "Erreur de connexion";
      
      if (error.response?.data) {
        const errorData = error.response.data;
        
        // Si c'est un message direct
        if (errorData.message) {
          message = errorData.message;
        }
        // Si c'est une erreur de validation avec errors.email
        else if (errorData.errors?.email) {
          const emailErrors = errorData.errors.email;
          message = Array.isArray(emailErrors) ? emailErrors[0] : emailErrors;
        }
        // Si c'est une erreur de validation avec errors.password
        else if (errorData.errors?.password) {
          const passwordErrors = errorData.errors.password;
          message = Array.isArray(passwordErrors) ? passwordErrors[0] : passwordErrors;
        }
        // Si c'est un objet errors avec plusieurs champs
        else if (errorData.errors) {
          const firstError = Object.values(errorData.errors)[0];
          message = Array.isArray(firstError) ? firstError[0] : firstError;
        }
      } else if (error.message) {
        message = error.message;
      }
      
      throw new Error(message);
    }
  }

  async register(userPayload, persistToken = true) {
    try {
      const res = await api.post("/register", {
        first_name: userPayload.firstName,
        last_name: userPayload.lastName,
        email: userPayload.email,
        password: userPayload.password,
        password_confirmation: userPayload.passwordConfirmation || userPayload.password,
        photo: userPayload.photo || null,
      });
      
      const responseData = res.data;
      const user = responseData.user || responseData.data?.user;
      const token = responseData.token || responseData.data?.token;
      
      if (user && token) {
        // Ne persister le token que si c'est demandé (pour les inscriptions normales)
        // Si c'est un admin qui crée un compte, on ne persiste pas pour garder le token admin
        if (persistToken) {
          this.persist(user, token);
        }
        return { success: true, user };
      }
      throw new Error("Réponse invalide du serveur");
    } catch (error) {
      // Extraire le message d'erreur de manière plus robuste
      let message = "Erreur lors de l'inscription";
      
      if (error.response?.data) {
        const errorData = error.response.data;
        
        // Si c'est un message direct
        if (errorData.message) {
          message = errorData.message;
        }
        // Si c'est une erreur de validation avec errors
        if (errorData.errors) {
          // Construire un message détaillé avec tous les erreurs
          const errorMessages = [];
          for (const [key, value] of Object.entries(errorData.errors)) {
            const errorMsg = Array.isArray(value) ? value.join(', ') : value;
            errorMessages.push(`${key}: ${errorMsg}`);
          }
          message = errorMessages.length > 0 
            ? `Erreurs de validation:\n${errorMessages.join('\n')}`
            : message;
        }
      } else if (error.message) {
        message = error.message;
      }
      
      // Ajouter les détails de l'erreur pour le debug
      console.error('Erreur complète:', {
        message: error.message,
        response: error.response?.data,
        status: error.response?.status,
        dataSent: {
          first_name: userPayload.firstName,
          last_name: userPayload.lastName,
          email: userPayload.email,
          password_length: userPayload.password?.length,
          password_confirmation_length: userPayload.passwordConfirmation?.length,
        }
      });
      
      throw new Error(message);
    }
  }

  async logout() {
    try {
      await api.post("/logout");
    } catch (e) {
      // ignore logout errors
    }
    this.clear();
  }

  async updateProfile(profileData) {
    try {
      const res = await api.put("/user/profile", {
        first_name: profileData.firstName,
        last_name: profileData.lastName,
        photo: profileData.photo,
        phone: profileData.phone,
      });
      
      const user = res.data.user || res.data.data?.user;
      if (user) {
        this.persist(user, this.getToken());
        return { success: true, user };
      }
      throw new Error("Réponse invalide du serveur");
    } catch (error) {
      const message = error.response?.data?.message || error.message || "Erreur lors de la mise à jour";
      throw new Error(message);
    }
  }

  async changePassword(currentPassword, newPassword, newPasswordConfirmation) {
    try {
      const res = await api.put("/user/password", {
        current_password: currentPassword,
        new_password: newPassword,
        new_password_confirmation: newPasswordConfirmation || newPassword,
      });
      return { success: true, message: res.data.message || "Mot de passe changé avec succès" };
    } catch (error) {
      const message = error.response?.data?.message || error.message || "Erreur lors du changement de mot de passe";
      throw new Error(message);
    }
  }

  async getProfile() {
    try {
      const res = await api.get("/user/profile");
      const user = res.data.user || res.data.data?.user;
      if (user) {
        this.persist(user, this.getToken());
        return user;
      }
      return null;
    } catch (error) {
      console.error("Error fetching profile:", error);
      return null;
    }
  }

  persist(user, token) {
    localStorage.setItem("bitchest_user", JSON.stringify(user));
    localStorage.setItem("bitchest_token", token);
    this.currentUser = user;
  }

  clear() {
    localStorage.removeItem("bitchest_user");
    localStorage.removeItem("bitchest_token");
    this.currentUser = null;
  }

  isAuthenticated() {
    return !!this.getToken();
  }

  isAdmin() {
    return this.currentUser?.role === "admin";
  }

  getToken() {
    return localStorage.getItem("bitchest_token");
  }

  getCurrentUser() {
    return this.currentUser;
  }

  loadFromLocalStorage() {
    try {
      const user = localStorage.getItem("bitchest_user");
      return user ? JSON.parse(user) : null;
    } catch (error) {
      console.error("Error loading user from localStorage:", error);
      return null;
    }
  }
}

export default new AuthService();
